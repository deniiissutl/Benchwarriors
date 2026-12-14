<?php
require_once __DIR__ . '/../includes/datos.php';

$titulo = 'Rutas';
$estilos = ['subir'];
$paginaActiva = 'rutas';

$esAdmin = $usuarioActual['rol'] === 'admin';
$pendientesRevision = $esAdmin ? consultarValor('SELECT COUNT(*) FROM rutas WHERE estado = \'pendiente\'') : 0;
$aviso = tomarAviso();

require __DIR__ . '/../includes/head.php';
?>

    <main class="tarjeta">
        <?php require __DIR__ . '/../includes/boton-inicio.php'; ?>

        <h1 class="titulo-pagina">Rutas por tu zona:</h1>

<?php if ($aviso): ?>
        <p class="aviso aviso-<?= e($aviso['tipo']) ?>" role="status"><?= e($aviso['texto']) ?></p>
<?php endif; ?>

        <div class="recetas-acciones">
            <a href="nueva-ruta.php" class="boton-morado">+ SUBIR RUTA</a>
<?php if ($esAdmin): ?>
            <a href="revision.php?tipo=rutas" class="boton-blanco">REVISAR RUTAS<?= $pendientesRevision ? " ($pendientesRevision)" : '' ?></a>
<?php endif; ?>
        </div>

<?php if ($misEnviosRutas): ?>
        <!-- ENVÍOS PROPIOS PENDIENTES O RECHAZADOS -->
        <section class="seccion mis-envios">
            <h2 class="titulo-seccion">Tus envíos</h2>
            <ul>
<?php foreach ($misEnviosRutas as $ruta): ?>
                <li>
                    <span class="estado estado-<?= e($ruta['estado']) ?>"><?= $ruta['estado'] === 'pendiente' ? 'En revisión' : 'Rechazada' ?></span>
                    <a href="<?= e($ruta['maps']) ?>" target="_blank" rel="noopener noreferrer"><?= e($ruta['titulo']) ?></a>
                    <span class="opcional"><?= e($ruta['localidad']) ?> · <?= e(str_replace('.', ',', (float) $ruta['distancia_km'])) ?> km</span>
<?php if ($ruta['estado'] === 'rechazada' && $ruta['motivo_rechazo']): ?>
                    <span class="motivo">Motivo: <?= e($ruta['motivo_rechazo']) ?></span>
<?php endif; ?>
                </li>
<?php endforeach; ?>
            </ul>
        </section>
<?php endif; ?>

        <!-- RECOMENDACIÓN DIARIA -->
        <section class="seccion">
            <h2 class="titulo-seccion">Recomendación diaria</h2>

            <article class="publicacion">
                <img src="<?= e($rutaDiaria['imagen']) ?>" alt="Mapa de la ruta recomendada del día" class="publicacion-img" width="374" height="206">

                <div class="publicacion-info">
                    <p class="publicacion-texto"><?= e($rutaDiaria['descripcion']) ?></p>

                    <div class="publicacion-acciones">
                        <a href="<?= e($rutaDiaria['maps']) ?>" class="boton-oscuro" target="_blank" rel="noopener noreferrer">Google Maps</a>
                        <img src="../assets/img/iconos/google_maps.png" alt="" class="icono-maps" width="41" height="41">
                    </div>
                </div>
            </article>
        </section>

        <!-- RUTAS DE USUARIO (las últimas aprobadas primero) -->
        <section class="seccion">
            <h2 class="titulo-seccion">Rutas de usuario:</h2>

<?php if (!$rutasUsuario): ?>
            <p class="form-ayuda">Todavía no hay rutas de usuarios. ¡Sube la primera!</p>
<?php endif; ?>

<?php foreach ($rutasUsuario as $ruta): ?>
            <article class="publicacion">
                <img src="<?= e($ruta['imagen']) ?>" alt="Mapa de la ruta de @<?= e($ruta['usuario']) ?>" class="publicacion-img" width="374" height="206">

                <div class="publicacion-info">
                    <p class="publicacion-texto"><?= e($ruta['descripcion']) ?></p>

                    <div class="publicacion-acciones">
                        <a href="<?= e($ruta['maps']) ?>" class="boton-oscuro" target="_blank" rel="noopener noreferrer">Google Maps</a>
                        <img src="../assets/img/iconos/google_maps.png" alt="" class="icono-maps" width="41" height="41">

                        <div class="autor">
                            <img src="../assets/img/iconos/avatar_usuario.png" alt="" class="autor-avatar" width="50" height="50">
                            <span class="autor-nombre">@<?= e($ruta['usuario']) ?></span>
                        </div>
                    </div>
                </div>
            </article>
<?php endforeach; ?>
        </section>
    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
