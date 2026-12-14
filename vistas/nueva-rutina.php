<?php
/* Añadir una rutina. Pasa la revisión automática (includes/rutinas.php)
   y se guarda ya, sin admin: las rutinas solo las ve su dueño. */
require_once __DIR__ . '/../includes/datos.php';
require_once __DIR__ . '/../includes/rutinas.php';

$grupos = ejerciciosPorGrupo();
$idsValidos = [];
foreach ($grupos as $ejercicios) {
    $idsValidos = array_merge($idsValidos, array_keys($ejercicios));
}

$errores = [];
$numRutinas = (int) consultarValor('SELECT COUNT(*) FROM rutinas WHERE id_usuario = ?', [$idUsuario]);

/* Valores iniciales: 3 ejercicios vacíos con 3 series de 10 y 60 s de descanso */
$d = ['nombre' => '', 'ejercicios' => [['', 3, 10, 60], ['', 3, 10, 60], ['', 3, 10, 60]]];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValido()) {
        $errores['general'] = 'La sesión ha caducado. Vuelve a guardar la rutina.';
    } else {
        [$d, $errores] = revisarRutina($_POST, $idsValidos);

        if (!$errores) {
            $repetida = consultarValor('SELECT COUNT(*) FROM rutinas WHERE id_usuario = ? AND nombre = ?', [$idUsuario, $d['nombre']]);
            if ($numRutinas >= RUTINA_MAX) {
                $errores['general'] = 'Ya tienes ' . RUTINA_MAX . ' rutinas, que es el máximo.';
            } elseif ($repetida) {
                $errores['nombre'] = 'Ya tienes una rutina con ese nombre';
            }
        }

        if (!$errores) {
            /* La rutina y sus ejercicios se guardan juntos: o todo o nada */
            bd()->begin_transaction();
            $orden = (int) consultarValor('SELECT COALESCE(MAX(orden), 0) + 1 FROM rutinas WHERE id_usuario = ?', [$idUsuario]);
            ejecutar('INSERT INTO rutinas (id_usuario, nombre, orden) VALUES (?, ?, ?)', [$idUsuario, $d['nombre'], $orden]);
            $idRutina = bd()->insert_id;

            foreach ($d['ejercicios'] as $i => [$idEjercicio, $series, $reps, $descanso]) {
                ejecutar(
                    'INSERT INTO rutina_ejercicios (id_rutina, id_ejercicio, orden, series, repeticiones, descanso_seg)
                     VALUES (?, ?, ?, ?, ?, ?)',
                    [$idRutina, $idEjercicio, $i + 1, $series, $reps, $descanso]
                );
            }
            bd()->commit();

            avisar('Rutina «' . $d['nombre'] . '» añadida como día ' . $orden . '.');
            header('Location: rutinas.php');
            exit;
        }
    }

    /* Si hubo errores, que no desaparezcan las filas del formulario */
    $d['ejercicios'] = $d['ejercicios'] ?: [['', 3, 10, 60]];
}

$titulo = 'Añadir rutina';
$estilos = ['receta', 'subir'];   // receta.css: barra superior con "Volver"
$scripts = ['subir'];
$paginaActiva = 'rutinas';

require __DIR__ . '/../includes/head.php';
?>

    <main class="tarjeta">
        <div class="receta-barra">
            <p class="titulo-pagina">Rutinas diarias:</p>
            <a href="rutinas.php" class="volver">Volver a rutinas</a>
            <?php require __DIR__ . '/../includes/boton-inicio.php'; ?>
        </div>

        <h1 class="titulo-seccion">Añadir una rutina</h1>
        <p class="form-ayuda">
            La rutina se añade al final de tu lista como un día nuevo. Solo la ves tú.
            Tienes <?= $numRutinas ?> de <?= RUTINA_MAX ?> rutinas.
        </p>

<?php if (!empty($errores)): ?>
        <div class="form-errores" role="alert">
            <p><strong>Revisa la rutina:</strong></p>
            <ul>
<?php foreach ($errores as $mensaje): ?>
                <li><?= e($mensaje) ?></li>
<?php endforeach; ?>
            </ul>
        </div>
<?php endif; ?>

        <form method="POST" class="form-subir" novalidate>
            <?= campoCsrf() ?>

            <fieldset class="form-bloque">
                <legend>La rutina</legend>

                <div class="campo">
                    <label for="nombre">Nombre</label>
                    <input type="text" id="nombre" name="nombre" value="<?= e($d['nombre']) ?>" minlength="3" maxlength="60" required
                           placeholder="Ej.: Pecho y tríceps">
                    <?php errorCampo($errores, 'nombre'); ?>
                </div>
            </fieldset>

            <fieldset class="form-bloque">
                <legend>Ejercicios</legend>

                <div class="fila-ejercicio fila-ejercicio-titulos" aria-hidden="true">
                    <span>Ejercicio</span>
                    <span>Series</span>
                    <span>Reps / seg</span>
                    <span>Descanso (s)</span>
                </div>

                <ol class="filas-dinamicas" data-tipo="ejercicio" data-max="<?= RUTINA_MAX_EJERCICIOS ?>">
<?php foreach ($d['ejercicios'] as [$idElegido, $series, $reps, $descanso]): ?>
                    <li class="fila-dinamica fila-ejercicio">
                        <select name="ej_id[]" aria-label="Ejercicio">
                            <option value="">Elige…</option>
<?php foreach ($grupos as $grupo => $ejercicios): ?>
                            <optgroup label="<?= e($grupo) ?>">
<?php foreach ($ejercicios as $id => $nombre): ?>
                                <option value="<?= (int) $id ?>"<?= (string) $idElegido === (string) $id ? ' selected' : '' ?>><?= e($nombre) ?></option>
<?php endforeach; ?>
                            </optgroup>
<?php endforeach; ?>
                        </select>
                        <input type="number" name="ej_series[]" value="<?= e($series) ?>" min="1" max="10" data-defecto="3" aria-label="Series" inputmode="numeric">
                        <input type="number" name="ej_reps[]" value="<?= e($reps) ?>" min="1" max="300" data-defecto="10" aria-label="Repeticiones o segundos" inputmode="numeric">
                        <input type="number" name="ej_descanso[]" value="<?= e($descanso) ?>" min="0" max="600" data-defecto="60" aria-label="Descanso en segundos" inputmode="numeric">
                        <button type="button" class="quitar-fila" aria-label="Quitar ejercicio" title="Quitar">×</button>
                    </li>
<?php endforeach; ?>
                </ol>
                <button type="button" class="boton-blanco anadir-fila" data-para="ejercicio">+ AÑADIR EJERCICIO</button>
                <p class="opcional">En los ejercicios de tiempo (plancha, sentadilla isométrica…) pon los segundos en vez de repeticiones.</p>
                <?php errorCampo($errores, 'ejercicios'); ?>
            </fieldset>

            <div class="form-acciones">
                <a href="rutinas.php" class="boton-blanco">CANCELAR</a>
                <button type="submit" class="boton-morado">GUARDAR RUTINA</button>
            </div>
        </form>
    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
