<?php
/* RECETAS DE USUARIO: revisión automática e imagen
   Una receta pasa dos filtros antes de salir en el feed:
     1. Revisión automática (este archivo): datos completos, con sentido
        y sin spam. Si falla, ni se guarda.
     2. Revisión de un admin (vistas/revision.php): entra como 'pendiente'
        y no se publica hasta que la aprueban.
*/

const RECETA_OBJETIVOS    = ['volumen' => 'Volumen', 'definicion' => 'Definición', 'mantener' => 'Mantener'];
const RECETA_DIFICULTADES = ['Fácil', 'Media', 'Difícil'];
const RECETA_MAX_PENDIENTES = 3;          // recetas en revisión a la vez por usuario
const RECETA_PUNTOS_APROBADA = 50;        // puntos de ranking al aprobar una receta

/* Palabras que no pueden aparecer (se comparan como palabra completa, sin tildes) */
const RECETA_PALABRAS_PROHIBIDAS = [
    'mierda', 'puta', 'puto', 'gilipollas', 'cabron', 'subnormal', 'imbecil',
    'polla', 'coño', 'joder', 'follar', 'zorra', 'maricon', 'retrasado',
];

const IMAGEN_MAX_BYTES = 2 * 1024 * 1024;  // igual que upload_max_filesize
const IMAGEN_ANCHO_FINAL = 1200;           // se reduce a este ancho como mucho
const CARPETA_IMAGENES = __DIR__ . '/../uploads/recetas';

/* Limpia un texto de una línea: sin saltos ni "|" (son los separadores
   con los que se guardan ingredientes y pasos) y sin espacios repetidos. */
function limpiarLinea($texto): string
{
    $texto = is_string($texto) ? $texto : '';
    $texto = str_replace(['|', "\r", "\n", "\t"], ' ', $texto);
    return trim(preg_replace('/\s+/u', ' ', $texto));
}

function largo(string $texto): int
{
    return mb_strlen($texto, 'UTF-8');
}

/* Devuelve el motivo si un texto parece spam o basura, o '' si está bien */
function textoSospechoso(string $texto): string
{
    if ($texto === '') {
        return '';
    }
    if (preg_match('~(https?://|www\.|\b[\w-]+\.(com|es|net|org|io|ly|me)\b)~iu', $texto)) {
        return 'no se permiten enlaces';
    }
    if (preg_match('/(.)\1{4,}/u', $texto)) {
        return 'tiene caracteres repetidos';
    }
    if (!preg_match('/\p{L}{2,}/u', $texto)) {
        return 'tiene que tener palabras';
    }
    $letras = preg_replace('/[^\p{L}]/u', '', $texto);
    if (largo($letras) >= 12 && largo(preg_replace('/[^\p{Lu}]/u', '', $letras)) / largo($letras) > 0.7) {
        return 'no escribas todo en mayúsculas';
    }
    $sinTildes = strtr(mb_strtolower($texto, 'UTF-8'), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u']);
    foreach (RECETA_PALABRAS_PROHIBIDAS as $palabra) {
        if (preg_match('/(?<!\p{L})' . preg_quote($palabra, '/') . 's?(?!\p{L})/u', $sinTildes)) {
            return 'contiene lenguaje no permitido';
        }
    }
    return '';
}

/* Número entero dentro de un rango, o null */
function enteroEntre($valor, int $min, int $max): ?int
{
    $n = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
    return $n === false ? null : $n;
}

/* Recoge las filas de dos listas paralelas (nombre[] + cantidad[]),
   saltando las que están vacías del todo. */
function filasFormulario($columnaA, $columnaB): array
{
    $a = is_array($columnaA) ? array_values($columnaA) : [];
    $b = is_array($columnaB) ? array_values($columnaB) : [];
    $filas = [];
    for ($i = 0, $n = max(count($a), count($b)); $i < $n; $i++) {
        $x = limpiarLinea($a[$i] ?? '');
        $y = limpiarLinea($b[$i] ?? '');
        if ($x !== '' || $y !== '') {
            $filas[] = [$x, $y];
        }
    }
    return $filas;
}

/* ---------- 1. Revisión automática ----------
   Devuelve [$datos, $errores]. $datos tiene la receta lista para guardar
   y también sirve para volver a rellenar el formulario si hay errores. */
function revisarReceta(array $post): array
{
    $errores = [];

    $d = [
        'titulo'        => limpiarLinea($post['titulo'] ?? ''),
        'descripcion'   => trim(preg_replace('/[ \t]+/u', ' ', str_replace("\r", '', (string) ($post['descripcion'] ?? '')))),
        'objetivo'      => (string) ($post['objetivo'] ?? ''),
        'dificultad'    => (string) ($post['dificultad'] ?? ''),
        'tiempo'        => $post['tiempo'] ?? '',
        'raciones'      => $post['raciones'] ?? '',
        'kcal'          => $post['kcal'] ?? '',
        'proteinas'     => $post['proteinas'] ?? '',
        'carbohidratos' => $post['carbohidratos'] ?? '',
        'grasas'        => $post['grasas'] ?? '',
        'ingredientes'  => filasFormulario($post['ing_nombre'] ?? [], $post['ing_cantidad'] ?? []),
        'pasos'         => filasFormulario($post['paso_titulo'] ?? [], $post['paso_texto'] ?? []),
    ];

    /* Título y descripción */
    if (largo($d['titulo']) < 5 || largo($d['titulo']) > 100) {
        $errores['titulo'] = 'El título debe tener entre 5 y 100 caracteres';
    } elseif ($motivo = textoSospechoso($d['titulo'])) {
        $errores['titulo'] = "Título: $motivo";
    }

    if (largo($d['descripcion']) < 30 || largo($d['descripcion']) > 600) {
        $errores['descripcion'] = 'La descripción debe tener entre 30 y 600 caracteres';
    } elseif ($motivo = textoSospechoso($d['descripcion'])) {
        $errores['descripcion'] = "Descripción: $motivo";
    }

    /* Listas cerradas */
    if (!isset(RECETA_OBJETIVOS[$d['objetivo']])) {
        $errores['objetivo'] = 'Elige un objetivo';
    }
    if (!in_array($d['dificultad'], RECETA_DIFICULTADES, true)) {
        $errores['dificultad'] = 'Elige una dificultad';
    }

    /* Números */
    $numeros = [
        'tiempo'        => [1, 600,  'El tiempo debe estar entre 1 y 600 minutos'],
        'raciones'      => [1, 20,   'Las raciones deben estar entre 1 y 20'],
        'kcal'          => [50, 2500, 'Las calorías por ración deben estar entre 50 y 2500'],
        'proteinas'     => [0, 250,  'Las proteínas deben estar entre 0 y 250 g'],
        'carbohidratos' => [0, 400,  'Los carbohidratos deben estar entre 0 y 400 g'],
        'grasas'        => [0, 200,  'Las grasas deben estar entre 0 y 200 g'],
    ];
    foreach ($numeros as $campo => [$min, $max, $mensaje]) {
        $n = enteroEntre($d[$campo], $min, $max);
        if ($n === null) {
            $errores[$campo] = $mensaje;
        } else {
            $d[$campo] = $n;
        }
    }

    /* Las calorías tienen que cuadrar con los macros: P×4 + C×4 + G×9 */
    if (!array_intersect_key($errores, array_flip(['kcal', 'proteinas', 'carbohidratos', 'grasas']))) {
        $calculadas = $d['proteinas'] * 4 + $d['carbohidratos'] * 4 + $d['grasas'] * 9;
        if (abs($d['kcal'] - $calculadas) > max(40, $d['kcal'] * 0.2)) {
            $errores['kcal'] = "Las calorías no cuadran con los macros: con esos gramos salen unas $calculadas kcal (proteínas×4 + carbohidratos×4 + grasas×9)";
        }
    }

    /* Ingredientes */
    if (count($d['ingredientes']) < 2 || count($d['ingredientes']) > 30) {
        $errores['ingredientes'] = 'Pon entre 2 y 30 ingredientes';
    } else {
        foreach ($d['ingredientes'] as $i => [$nombre, $cantidad]) {
            $n = $i + 1;
            if (largo($nombre) < 2 || largo($nombre) > 60) {
                $errores['ingredientes'] = "Ingrediente $n: el nombre debe tener entre 2 y 60 caracteres";
            } elseif ($cantidad === '' || largo($cantidad) > 30) {
                $errores['ingredientes'] = "Ingrediente $n: indica la cantidad (máximo 30 caracteres)";
            } elseif ($motivo = textoSospechoso("$nombre $cantidad")) {
                $errores['ingredientes'] = "Ingrediente $n: $motivo";
            }
            if (isset($errores['ingredientes'])) {
                break;
            }
        }
    }

    /* Pasos */
    if (count($d['pasos']) < 1 || count($d['pasos']) > 20) {
        $errores['pasos'] = 'Pon entre 1 y 20 pasos';
    } else {
        foreach ($d['pasos'] as $i => [$tituloPaso, $textoPaso]) {
            $n = $i + 1;
            if (largo($tituloPaso) < 3 || largo($tituloPaso) > 60) {
                $errores['pasos'] = "Paso $n: el título debe tener entre 3 y 60 caracteres";
            } elseif (largo($textoPaso) < 10 || largo($textoPaso) > 500) {
                $errores['pasos'] = "Paso $n: la explicación debe tener entre 10 y 500 caracteres";
            } elseif ($motivo = textoSospechoso("$tituloPaso. $textoPaso")) {
                $errores['pasos'] = "Paso $n: $motivo";
            }
            if (isset($errores['pasos'])) {
                break;
            }
        }
    }

    return [$d, $errores];
}

/* Convierte las filas a texto para la BD: una línea por fila, "A | B" */
function filasATexto(array $filas): string
{
    return implode("\n", array_map(fn($f) => $f[0] . ' | ' . $f[1], $filas));
}

/* ---------- Imagen ----------
   comprobarImagen() solo valida (se llama antes de guardar nada).
   guardarImagen() la vuelve a dibujar con GD como JPEG: así se quitan los
   metadatos y cualquier cosa rara que viniera escondida en el archivo. */
function comprobarImagen(?array $archivo): string
{
    if (!$archivo || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return '';                                   // la imagen es opcional
    }
    if (in_array($archivo['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $archivo['size'] > IMAGEN_MAX_BYTES) {
        return 'La imagen no puede pasar de 2 MB';
    }
    if ($archivo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($archivo['tmp_name'])) {
        return 'No se ha podido subir la imagen, inténtalo de nuevo';
    }

    $info = @getimagesize($archivo['tmp_name']);
    $tipo = (new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
        || !in_array($tipo, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        return 'La imagen tiene que ser JPG, PNG o WEBP';
    }
    [$ancho, $alto] = $info;
    if ($ancho < 400 || $alto < 250) {
        return 'La imagen es muy pequeña: mínimo 400 × 250 píxeles';
    }
    if ($ancho * $alto > 16_000_000) {
        return 'La imagen tiene demasiados píxeles (máximo 16 megapíxeles)';
    }
    return '';
}

/* Devuelve la ruta para guardar en la BD, o null si no se subió imagen */
function guardarImagen(?array $archivo): ?string
{
    if (!$archivo || $archivo['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $origen = match (getimagesize($archivo['tmp_name'])[2]) {
        IMAGETYPE_JPEG => imagecreatefromjpeg($archivo['tmp_name']),
        IMAGETYPE_PNG  => imagecreatefrompng($archivo['tmp_name']),
        IMAGETYPE_WEBP => imagecreatefromwebp($archivo['tmp_name']),
    };

    $ancho = imagesx($origen);
    $alto = imagesy($origen);
    $nuevoAncho = min($ancho, IMAGEN_ANCHO_FINAL);
    $nuevoAlto = (int) round($alto * $nuevoAncho / $ancho);

    /* Fondo blanco por si el PNG tiene transparencias */
    $destino = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
    imagefill($destino, 0, 0, imagecolorallocate($destino, 255, 255, 255));
    imagecopyresampled($destino, $origen, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);

    if (!is_dir(CARPETA_IMAGENES)) {
        mkdir(CARPETA_IMAGENES, 0775, true);
    }
    $nombre = bin2hex(random_bytes(16)) . '.jpg';      // nombre aleatorio, nunca el del usuario
    imagejpeg($destino, CARPETA_IMAGENES . '/' . $nombre, 82);

    imagedestroy($origen);
    imagedestroy($destino);

    return '../uploads/recetas/' . $nombre;
}
