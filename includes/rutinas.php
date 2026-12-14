<?php
/* RUTINAS: revisión automática al añadir una rutina
   Las rutinas son personales (solo las ve su dueño), así que no pasan
   por un admin: si la revisión automática va bien, se guardan ya.
*/

const RUTINA_MAX = 10;                    // rutinas por usuario
const RUTINA_MAX_EJERCICIOS = 12;

require_once __DIR__ . '/validacion.php';

/* Ejercicios para el desplegable, agrupados por músculo */
function ejerciciosPorGrupo(): array
{
    $grupos = [];
    foreach (consultar('SELECT id_ejercicio, nombre, grupo_muscular FROM ejercicios ORDER BY grupo_muscular, nombre') as $fila) {
        $grupos[$fila['grupo_muscular']][$fila['id_ejercicio']] = $fila['nombre'];
    }
    return $grupos;
}

/* Devuelve [$datos, $errores]. $idsValidos son los id_ejercicio que existen. */
function revisarRutina(array $post, array $idsValidos): array
{
    $errores = [];

    $d = [
        'nombre'     => limpiarLinea($post['nombre'] ?? ''),
        'ejercicios' => filasFormulario(
            $post['ej_id'] ?? [], $post['ej_series'] ?? [], $post['ej_reps'] ?? [], $post['ej_descanso'] ?? []
        ),
    ];

    if ($error = revisarTexto($d['nombre'], 'El nombre', 3, 60)) {
        $errores['nombre'] = $error;
    }

    if (count($d['ejercicios']) < 1 || count($d['ejercicios']) > RUTINA_MAX_EJERCICIOS) {
        $errores['ejercicios'] = 'Pon entre 1 y ' . RUTINA_MAX_EJERCICIOS . ' ejercicios';
        return [$d, $errores];
    }

    foreach ($d['ejercicios'] as $i => [$id, $series, $reps, $descanso]) {
        $n = $i + 1;
        $id = enteroEntre($id, 1, PHP_INT_MAX);
        $series = enteroEntre($series, 1, 10);
        $reps = enteroEntre($reps, 1, 300);
        $descanso = $descanso === '' ? null : enteroEntre($descanso, 0, 600);

        if (!$id || !in_array($id, $idsValidos, true)) {
            $errores['ejercicios'] = "Ejercicio $n: elige un ejercicio de la lista";
        } elseif ($series === null) {
            $errores['ejercicios'] = "Ejercicio $n: las series deben estar entre 1 y 10";
        } elseif ($reps === null) {
            $errores['ejercicios'] = "Ejercicio $n: las repeticiones (o segundos) deben estar entre 1 y 300";
        } elseif ($descanso === null && $d['ejercicios'][$i][3] !== '') {
            $errores['ejercicios'] = "Ejercicio $n: el descanso debe estar entre 0 y 600 segundos";
        }

        if (isset($errores['ejercicios'])) {
            break;
        }
        $d['ejercicios'][$i] = [$id, $series, $reps, $descanso];
    }

    return [$d, $errores];
}
