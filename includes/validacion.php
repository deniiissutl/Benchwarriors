<?php
/* REVISIÓN AUTOMÁTICA: funciones comunes de los formularios de subir
   (recetas, rutas y rutinas): limpiar textos, detectar spam o insultos,
   números dentro de un rango, filas dinámicas e imágenes.
*/

/* Palabras que no pueden aparecer (se comparan como palabra completa, sin tildes) */
const PALABRAS_PROHIBIDAS = [
    'mierda', 'puta', 'puto', 'gilipollas', 'cabron', 'subnormal', 'imbecil',
    'polla', 'coño', 'joder', 'follar', 'zorra', 'maricon', 'retrasado',
];

const IMAGEN_MAX_BYTES = 2 * 1024 * 1024;  // igual que upload_max_filesize
const IMAGEN_ANCHO_FINAL = 1200;           // se reduce a este ancho como mucho

/* Limpia un texto de una línea: sin saltos ni "|" (son los separadores
   con los que se guardan ingredientes y pasos) y sin espacios repetidos. */
function limpiarLinea($texto): string
{
    $texto = is_string($texto) ? $texto : '';
    $texto = str_replace(['|', "\r", "\n", "\t"], ' ', $texto);
    return trim(preg_replace('/\s+/u', ' ', $texto));
}

/* Limpia un texto de varias líneas (descripciones) */
function limpiarTexto($texto): string
{
    $texto = is_string($texto) ? $texto : '';
    return trim(preg_replace('/[ \t]+/u', ' ', str_replace("\r", '', $texto)));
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
    foreach (PALABRAS_PROHIBIDAS as $palabra) {
        if (preg_match('/(?<!\p{L})' . preg_quote($palabra, '/') . 's?(?!\p{L})/u', $sinTildes)) {
            return 'contiene lenguaje no permitido';
        }
    }
    return '';
}

/* Comprueba la longitud y el contenido de un texto.
   Devuelve el mensaje de error o '' si está bien. */
function revisarTexto(string $texto, string $nombre, int $min, int $max): string
{
    if (largo($texto) < $min || largo($texto) > $max) {
        return "$nombre debe tener entre $min y $max caracteres";
    }
    $motivo = textoSospechoso($texto);
    return $motivo ? "$nombre: $motivo" : '';
}

/* Número entero dentro de un rango, o null */
function enteroEntre($valor, int $min, int $max): ?int
{
    $n = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
    return $n === false ? null : $n;
}

/* Recoge las filas de varias listas paralelas (nombre[] + cantidad[] + …),
   saltando las que están vacías del todo. */
function filasFormulario(...$columnas): array
{
    $columnas = array_map(fn($c) => is_array($c) ? array_values($c) : [], $columnas);
    $total = max(array_map('count', $columnas));
    $filas = [];
    for ($i = 0; $i < $total; $i++) {
        $fila = array_map(fn($c) => limpiarLinea($c[$i] ?? ''), $columnas);
        if (implode('', $fila) !== '') {
            $filas[] = $fila;
        }
    }
    return $filas;
}

/* Convierte las filas a texto para la BD: una línea por fila, "A | B" */
function filasATexto(array $filas): string
{
    return implode("\n", array_map(fn($f) => $f[0] . ' | ' . $f[1], $filas));
}

/* Pinta el mensaje de error de un campo, si lo hay */
function errorCampo(array $errores, string $campo): void
{
    if (isset($errores[$campo])) {
        echo '<p class="campo-error visible" id="error-' . e($campo) . '">' . e($errores[$campo]) . '</p>';
    }
}

/* Si el envío supera post_max_size, PHP deja $_POST vacío */
function envioDemasiadoGrande(): bool
{
    return empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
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

/* Guarda la imagen en uploads/$carpeta (recetas, rutas…).
   Devuelve la ruta para guardar en la BD, o null si no se subió imagen. */
function guardarImagen(?array $archivo, string $carpeta): ?string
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

    $directorio = __DIR__ . '/../uploads/' . $carpeta;
    if (!is_dir($directorio)) {
        mkdir($directorio, 0775, true);
    }
    $nombre = bin2hex(random_bytes(16)) . '.jpg';      // nombre aleatorio, nunca el del usuario
    imagejpeg($destino, $directorio . '/' . $nombre, 82);

    imagedestroy($origen);
    imagedestroy($destino);

    return '../uploads/' . $carpeta . '/' . $nombre;
}
