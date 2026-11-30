<?php
/* Subir una receta. Pasa la revisión automática (includes/recetas.php)
   y queda pendiente hasta que un admin la aprueba en revision.php. */
require_once __DIR__ . '/../includes/datos.php';
require_once __DIR__ . '/../includes/recetas.php';

$esAdmin = $usuarioActual['rol'] === 'admin';
$errores = [];

/* Valores iniciales del formulario: 3 ingredientes y 2 pasos vacíos */
$d = [
    'titulo' => '', 'descripcion' => '', 'objetivo' => '', 'dificultad' => 'Fácil',
    'tiempo' => '', 'raciones' => 2, 'kcal' => '', 'proteinas' => '', 'carbohidratos' => '', 'grasas' => '',
    'ingredientes' => [['', ''], ['', ''], ['', '']],
    'pasos' => [['', ''], ['', '']],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        /* Si el envío supera post_max_size, PHP vacía $_POST */
        $errores['general'] = 'El envío es demasiado grande. La imagen no puede pasar de 2 MB.';
    } elseif (!csrfValido()) {
        $errores['general'] = 'La sesión ha caducado. Vuelve a enviar la receta.';
    } else {
        [$d, $errores] = revisarReceta($_POST);

        $imagen = $_FILES['imagen'] ?? null;
        if ($motivo = comprobarImagen($imagen)) {
            $errores['imagen'] = $motivo;
        }

        if (!$errores) {
            $pendientes = consultarValor(
                'SELECT COUNT(*) FROM recetas WHERE id_autor = ? AND estado = \'pendiente\'',
                [$idUsuario]
            );
            $repetida = consultarValor(
                'SELECT COUNT(*) FROM recetas WHERE id_autor = ? AND titulo = ? AND estado <> \'rechazada\'',
                [$idUsuario, $d['titulo']]
            );
            if (!$esAdmin && $pendientes >= RECETA_MAX_PENDIENTES) {
                $errores['general'] = 'Ya tienes ' . RECETA_MAX_PENDIENTES . ' recetas en revisión. Espera a que las revisen antes de subir más.';
            } elseif ($repetida) {
                $errores['titulo'] = 'Ya has subido una receta con ese título';
            }
        }

        if (!$errores) {
            /* Las de un admin se publican directamente */
            $estado = $esAdmin ? 'aprobada' : 'pendiente';
            ejecutar(
                'INSERT INTO recetas (id_autor, titulo, descripcion, ingredientes, pasos, objetivo, tiempo_min, raciones,
                                      dificultad, kcal, proteinas_g, carbohidratos_g, grasas_g, imagen,
                                      estado, id_revisor, fecha_revision)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ' . ($esAdmin ? 'NOW()' : 'NULL') . ')',
                [
                    $idUsuario, $d['titulo'], $d['descripcion'], filasATexto($d['ingredientes']), filasATexto($d['pasos']),
                    $d['objetivo'], $d['tiempo'], $d['raciones'], $d['dificultad'],
                    $d['kcal'], $d['proteinas'], $d['carbohidratos'], $d['grasas'], guardarImagen($imagen),
                    $estado, $esAdmin ? $idUsuario : null,
                ]
            );

            avisar($esAdmin
                ? 'Receta publicada.'
                : '¡Receta enviada! La verás en el feed en cuanto la apruebe un moderador.');
            header('Location: recetas.php');
            exit;
        }
    }

    /* Si hubo errores, que no desaparezcan las filas vacías del formulario */
    $d['ingredientes'] = $d['ingredientes'] ?: [['', ''], ['', '']];
    $d['pasos'] = $d['pasos'] ?: [['', '']];
}

$titulo = 'Subir receta';
$estilos = ['receta', 'nueva-receta'];   // receta.css: barra superior con "Volver"
$scripts = ['nueva-receta'];
$paginaActiva = 'recetas';

/* Pinta el mensaje de error de un campo, si lo hay */
function errorCampo(array $errores, string $campo): void
{
    if (isset($errores[$campo])) {
        echo '<p class="campo-error visible" id="error-' . e($campo) . '">' . e($errores[$campo]) . '</p>';
    }
}

require __DIR__ . '/../includes/head.php';
?>

    <main class="tarjeta">
        <div class="receta-barra">
            <p class="titulo-pagina">Recetas fit:</p>
            <a href="recetas.php" class="volver">Volver a recetas</a>
            <?php require __DIR__ . '/../includes/boton-inicio.php'; ?>
        </div>

        <h1 class="titulo-seccion">Subir una receta</h1>
        <p class="form-ayuda">
<?php if ($esAdmin): ?>
            Como eres admin, tu receta se publica directamente.
<?php else: ?>
            Antes de salir en el feed, un moderador revisa cada receta. Para que la aprueben: que sea fit, con cantidades reales,
            pasos claros y que las calorías cuadren con los macros.
<?php endif; ?>
        </p>

<?php if (!empty($errores)): ?>
        <div class="form-errores" role="alert">
            <p><strong>Revisa la receta:</strong></p>
            <ul>
<?php foreach ($errores as $mensaje): ?>
                <li><?= e($mensaje) ?></li>
<?php endforeach; ?>
            </ul>
<?php if (!empty($_FILES['imagen']['name']) && !isset($errores['imagen'])): ?>
            <p>Por seguridad, tienes que volver a elegir la imagen.</p>
<?php endif; ?>
        </div>
<?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="form-receta" novalidate>
            <?= campoCsrf() ?>
            <input type="hidden" name="MAX_FILE_SIZE" value="<?= IMAGEN_MAX_BYTES ?>">

            <!-- DATOS BÁSICOS -->
            <fieldset class="form-bloque">
                <legend>La receta</legend>

                <div class="campo">
                    <label for="titulo">Título</label>
                    <input type="text" id="titulo" name="titulo" value="<?= e($d['titulo']) ?>" minlength="5" maxlength="100" required
                           placeholder="Ej.: Pollo al curry con arroz basmati">
                    <?php errorCampo($errores, 'titulo'); ?>
                </div>

                <div class="campo">
                    <label for="descripcion">Descripción</label>
                    <textarea id="descripcion" name="descripcion" minlength="30" maxlength="600" required
                              placeholder="Cuenta en un par de frases qué es y por qué está buena."><?= e($d['descripcion']) ?></textarea>
                    <p class="contador-caracteres" data-para="descripcion"></p>
                    <?php errorCampo($errores, 'descripcion'); ?>
                </div>

                <div class="campo">
                    <label for="imagen">Foto <span class="opcional">(opcional · JPG, PNG o WEBP · máx. 2 MB)</span></label>
                    <div class="subir-imagen">
                        <img src="../assets/img/recetas/receta_usuario.png" alt="" class="subir-imagen-preview" width="374" height="204">
                        <input type="file" id="imagen" name="imagen" accept="image/jpeg,image/png,image/webp">
                    </div>
                    <?php errorCampo($errores, 'imagen'); ?>
                </div>

                <div class="campos-fila">
                    <div class="campo">
                        <label for="objetivo">Objetivo</label>
                        <select id="objetivo" name="objetivo" required>
                            <option value="">Elige…</option>
<?php foreach (RECETA_OBJETIVOS as $valor => $texto): ?>
                            <option value="<?= e($valor) ?>"<?= $d['objetivo'] === $valor ? ' selected' : '' ?>><?= e($texto) ?></option>
<?php endforeach; ?>
                        </select>
                        <?php errorCampo($errores, 'objetivo'); ?>
                    </div>

                    <div class="campo">
                        <label for="dificultad">Dificultad</label>
                        <select id="dificultad" name="dificultad" required>
<?php foreach (RECETA_DIFICULTADES as $valor): ?>
                            <option value="<?= e($valor) ?>"<?= $d['dificultad'] === $valor ? ' selected' : '' ?>><?= e($valor) ?></option>
<?php endforeach; ?>
                        </select>
                        <?php errorCampo($errores, 'dificultad'); ?>
                    </div>

                    <div class="campo">
                        <label for="tiempo">Tiempo (min)</label>
                        <input type="number" id="tiempo" name="tiempo" value="<?= e($d['tiempo']) ?>" min="1" max="600" required inputmode="numeric">
                        <?php errorCampo($errores, 'tiempo'); ?>
                    </div>

                    <div class="campo">
                        <label for="raciones">Raciones</label>
                        <input type="number" id="raciones" name="raciones" value="<?= e($d['raciones']) ?>" min="1" max="20" required inputmode="numeric">
                        <?php errorCampo($errores, 'raciones'); ?>
                    </div>
                </div>
            </fieldset>

            <!-- VALORES NUTRICIONALES -->
            <fieldset class="form-bloque">
                <legend>Valores por ración</legend>

                <div class="campos-fila">
                    <div class="campo">
                        <label for="kcal">Calorías (kcal)</label>
                        <input type="number" id="kcal" name="kcal" value="<?= e($d['kcal']) ?>" min="50" max="2500" required inputmode="numeric">
                    </div>
                    <div class="campo">
                        <label for="proteinas">Proteínas (g)</label>
                        <input type="number" id="proteinas" name="proteinas" value="<?= e($d['proteinas']) ?>" min="0" max="250" required inputmode="numeric">
                    </div>
                    <div class="campo">
                        <label for="carbohidratos">Carbohidratos (g)</label>
                        <input type="number" id="carbohidratos" name="carbohidratos" value="<?= e($d['carbohidratos']) ?>" min="0" max="400" required inputmode="numeric">
                    </div>
                    <div class="campo">
                        <label for="grasas">Grasas (g)</label>
                        <input type="number" id="grasas" name="grasas" value="<?= e($d['grasas']) ?>" min="0" max="200" required inputmode="numeric">
                    </div>
                </div>
                <p class="macros-calculo" aria-live="polite"></p>
                <?php foreach (['kcal', 'proteinas', 'carbohidratos', 'grasas'] as $campo) errorCampo($errores, $campo); ?>
            </fieldset>

            <!-- INGREDIENTES -->
            <fieldset class="form-bloque">
                <legend>Ingredientes <span class="opcional">(para todas las raciones)</span></legend>

                <ol class="filas-dinamicas" data-tipo="ingrediente">
<?php foreach ($d['ingredientes'] as [$nombre, $cantidad]): ?>
                    <li class="fila-dinamica">
                        <input type="text" name="ing_nombre[]" value="<?= e($nombre) ?>" maxlength="60" placeholder="Ingrediente" aria-label="Ingrediente">
                        <input type="text" name="ing_cantidad[]" value="<?= e($cantidad) ?>" maxlength="30" placeholder="Cantidad (ej.: 200 g)" aria-label="Cantidad" class="campo-corto">
                        <button type="button" class="quitar-fila" aria-label="Quitar ingrediente" title="Quitar">×</button>
                    </li>
<?php endforeach; ?>
                </ol>
                <button type="button" class="boton-blanco anadir-fila" data-para="ingrediente">+ AÑADIR INGREDIENTE</button>
                <?php errorCampo($errores, 'ingredientes'); ?>
            </fieldset>

            <!-- PASOS -->
            <fieldset class="form-bloque">
                <legend>Preparación</legend>

                <ol class="filas-dinamicas filas-pasos" data-tipo="paso">
<?php foreach ($d['pasos'] as [$tituloPaso, $textoPaso]): ?>
                    <li class="fila-dinamica">
                        <div class="paso-campos">
                            <input type="text" name="paso_titulo[]" value="<?= e($tituloPaso) ?>" maxlength="60" placeholder="Título del paso (ej.: Cuece el arroz)" aria-label="Título del paso">
                            <textarea name="paso_texto[]" maxlength="500" placeholder="Explica qué hay que hacer" aria-label="Explicación del paso"><?= e($textoPaso) ?></textarea>
                        </div>
                        <button type="button" class="quitar-fila" aria-label="Quitar paso" title="Quitar">×</button>
                    </li>
<?php endforeach; ?>
                </ol>
                <button type="button" class="boton-blanco anadir-fila" data-para="paso">+ AÑADIR PASO</button>
                <?php errorCampo($errores, 'pasos'); ?>
            </fieldset>

            <div class="form-acciones">
                <a href="recetas.php" class="boton-blanco">CANCELAR</a>
                <button type="submit" class="boton-morado"><?= $esAdmin ? 'PUBLICAR RECETA' : 'ENVIAR A REVISIÓN' ?></button>
            </div>
        </form>
    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
