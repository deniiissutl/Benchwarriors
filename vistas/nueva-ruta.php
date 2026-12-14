<?php
/* Subir una ruta. Pasa la revisión automática (includes/rutas.php)
   y queda pendiente hasta que un admin la aprueba en revision.php. */
require_once __DIR__ . '/../includes/datos.php';
require_once __DIR__ . '/../includes/rutas.php';

$esAdmin = $usuarioActual['rol'] === 'admin';
$errores = [];

$d = ['titulo' => '', 'descripcion' => '', 'localidad' => '', 'distancia' => '', 'url_maps' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (envioDemasiadoGrande()) {
        $errores['general'] = 'El envío es demasiado grande. La imagen no puede pasar de 2 MB.';
    } elseif (!csrfValido()) {
        $errores['general'] = 'La sesión ha caducado. Vuelve a enviar la ruta.';
    } else {
        [$d, $errores] = revisarRuta($_POST);

        $imagen = $_FILES['imagen'] ?? null;
        if ($motivo = comprobarImagen($imagen)) {
            $errores['imagen'] = $motivo;
        }

        if (!$errores) {
            $pendientes = consultarValor(
                'SELECT COUNT(*) FROM rutas WHERE id_autor = ? AND estado = \'pendiente\'',
                [$idUsuario]
            );
            $repetida = consultarValor(
                'SELECT COUNT(*) FROM rutas WHERE id_autor = ? AND titulo = ? AND estado <> \'rechazada\'',
                [$idUsuario, $d['titulo']]
            );
            if (!$esAdmin && $pendientes >= RUTA_MAX_PENDIENTES) {
                $errores['general'] = 'Ya tienes ' . RUTA_MAX_PENDIENTES . ' rutas en revisión. Espera a que las revisen antes de subir más.';
            } elseif ($repetida) {
                $errores['titulo'] = 'Ya has subido una ruta con ese título';
            }
        }

        if (!$errores) {
            /* Las de un admin se publican directamente */
            ejecutar(
                'INSERT INTO rutas (id_autor, titulo, descripcion, localidad, distancia_km, url_maps, imagen,
                                    estado, id_revisor, fecha_revision)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ' . ($esAdmin ? 'NOW()' : 'NULL') . ')',
                [
                    $idUsuario, $d['titulo'], $d['descripcion'], $d['localidad'], $d['distancia'], $d['url_maps'],
                    guardarImagen($imagen, 'rutas'),
                    $esAdmin ? 'aprobada' : 'pendiente', $esAdmin ? $idUsuario : null,
                ]
            );

            avisar($esAdmin
                ? 'Ruta publicada.'
                : '¡Ruta enviada! La verás en el feed en cuanto la apruebe un moderador.');
            header('Location: rutas.php');
            exit;
        }
    }
}

$titulo = 'Subir ruta';
$estilos = ['receta', 'subir'];   // receta.css: barra superior con "Volver"
$scripts = ['subir'];
$paginaActiva = 'rutas';

require __DIR__ . '/../includes/head.php';
?>

    <main class="tarjeta">
        <div class="receta-barra">
            <p class="titulo-pagina">Rutas por tu zona:</p>
            <a href="rutas.php" class="volver">Volver a rutas</a>
            <?php require __DIR__ . '/../includes/boton-inicio.php'; ?>
        </div>

        <h1 class="titulo-seccion">Subir una ruta</h1>
        <p class="form-ayuda">
<?php if ($esAdmin): ?>
            Como eres admin, tu ruta se publica directamente.
<?php else: ?>
            Antes de salir en el feed, un moderador revisa cada ruta. Para que la aprueben: que sea segura para correr o caminar,
            que la descripción cuente cómo es y que el enlace de Google Maps lleve a la ruta.
<?php endif; ?>
        </p>

<?php if (!empty($errores)): ?>
        <div class="form-errores" role="alert">
            <p><strong>Revisa la ruta:</strong></p>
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

        <form method="POST" enctype="multipart/form-data" class="form-subir" novalidate>
            <?= campoCsrf() ?>
            <input type="hidden" name="MAX_FILE_SIZE" value="<?= IMAGEN_MAX_BYTES ?>">

            <fieldset class="form-bloque">
                <legend>La ruta</legend>

                <div class="campo">
                    <label for="titulo">Título</label>
                    <input type="text" id="titulo" name="titulo" value="<?= e($d['titulo']) ?>" minlength="5" maxlength="100" required
                           placeholder="Ej.: Vuelta al río por la vía verde">
                    <?php errorCampo($errores, 'titulo'); ?>
                </div>

                <div class="campo">
                    <label for="descripcion">Descripción</label>
                    <textarea id="descripcion" name="descripcion" minlength="30" maxlength="600" required
                              placeholder="¿Cómo es? Cuestas, tipo de camino, sombra, si es buena para empezar…"><?= e($d['descripcion']) ?></textarea>
                    <p class="contador-caracteres" data-para="descripcion"></p>
                    <?php errorCampo($errores, 'descripcion'); ?>
                </div>

                <div class="campos-fila">
                    <div class="campo">
                        <label for="localidad">Localidad</label>
                        <input type="text" id="localidad" name="localidad" value="<?= e($d['localidad']) ?>" minlength="2" maxlength="100" required
                               placeholder="Ej.: Requena">
                        <?php errorCampo($errores, 'localidad'); ?>
                    </div>

                    <div class="campo">
                        <label for="distancia">Distancia (km)</label>
                        <input type="text" id="distancia" name="distancia" value="<?= e($d['distancia']) ?>" required inputmode="decimal"
                               placeholder="Ej.: 8,5">
                        <?php errorCampo($errores, 'distancia'); ?>
                    </div>
                </div>

                <div class="campo campo-separado">
                    <label for="url_maps">Enlace de Google Maps</label>
                    <input type="text" id="url_maps" name="url_maps" value="<?= e($d['url_maps']) ?>" maxlength="500" required inputmode="url"
                           placeholder="https://maps.app.goo.gl/…">
                    <p class="opcional">En Google Maps, abre la ruta y pulsa «Compartir» → «Copiar enlace».</p>
                    <?php errorCampo($errores, 'url_maps'); ?>
                </div>

                <div class="campo">
                    <label for="imagen">Foto o captura del mapa <span class="opcional">(opcional · JPG, PNG o WEBP · máx. 2 MB)</span></label>
                    <div class="subir-imagen">
                        <img src="../assets/img/rutas/ruta_mapa.png" alt="" class="subir-imagen-preview" width="374" height="206">
                        <input type="file" id="imagen" name="imagen" accept="image/jpeg,image/png,image/webp">
                    </div>
                    <?php errorCampo($errores, 'imagen'); ?>
                </div>
            </fieldset>

            <div class="form-acciones">
                <a href="rutas.php" class="boton-blanco">CANCELAR</a>
                <button type="submit" class="boton-morado"><?= $esAdmin ? 'PUBLICAR RUTA' : 'ENVIAR A REVISIÓN' ?></button>
            </div>
        </form>
    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
