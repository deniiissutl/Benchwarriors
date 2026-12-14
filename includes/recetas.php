<?php
/* RECETAS DE USUARIO: revisión automática
   (las funciones comunes y la imagen están en validacion.php)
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

require_once __DIR__ . '/validacion.php';

/* ---------- 1. Revisión automática ----------
   Devuelve [$datos, $errores]. $datos tiene la receta lista para guardar
   y también sirve para volver a rellenar el formulario si hay errores. */
function revisarReceta(array $post): array
{
    $errores = [];

    $d = [
        'titulo'        => limpiarLinea($post['titulo'] ?? ''),
        'descripcion'   => limpiarTexto($post['descripcion'] ?? ''),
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
