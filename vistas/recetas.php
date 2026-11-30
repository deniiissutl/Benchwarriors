<?php
require_once __DIR__ . '/../includes/datos.php';

$titulo = 'Recetas';
$estilos = ['nueva-receta'];
$paginaActiva = 'recetas';

/* Separamos la recomendación diaria, las recetas de usuario (aprobadas)
   y los envíos propios que aún no están publicados */
$recetaDiaria = null;
$recetasUsuario = [];
$misEnvios = [];
foreach ($recetas as $id => $receta) {
    $receta += ['id' => $id];
    if ($receta['estado'] !== 'aprobada') {
        $misEnvios[] = $receta;
    } elseif (!empty($receta['diaria'])) {
        $recetaDiaria = $receta;
    } else {
        $recetasUsuario[] = $receta;
    }
}

$esAdmin = $usuarioActual['rol'] === 'admin';
$pendientesRevision = $esAdmin ? consultarValor('SELECT COUNT(*) FROM recetas WHERE estado = \'pendiente\'') : 0;
$aviso = tomarAviso();

require __DIR__ . '/../includes/head.php';
?>

    <main class="tarjeta">
        <?php require __DIR__ . '/../includes/boton-inicio.php'; ?>

        <h1 class="titulo-pagina">Recetas fit:</h1>

<?php if ($aviso): ?>
        <p class="aviso aviso-<?= e($aviso['tipo']) ?>" role="status"><?= e($aviso['texto']) ?></p>
<?php endif; ?>

        <div class="recetas-acciones">
            <a href="nueva-receta.php" class="boton-morado">+ SUBIR RECETA</a>
<?php if ($esAdmin): ?>
            <a href="revision.php" class="boton-blanco">REVISAR RECETAS<?= $pendientesRevision ? " ($pendientesRevision)" : '' ?></a>
<?php endif; ?>
        </div>

<?php if ($misEnvios): ?>
        <!-- ENVÍOS PROPIOS PENDIENTES O RECHAZADOS -->
        <section class="seccion mis-envios">
            <h2 class="titulo-seccion">Tus envíos</h2>
            <ul>
<?php foreach ($misEnvios as $receta): ?>
                <li>
                    <span class="estado estado-<?= e($receta['estado']) ?>"><?= $receta['estado'] === 'pendiente' ? 'En revisión' : 'Rechazada' ?></span>
                    <a href="receta.php?id=<?= urlencode($receta['id']) ?>"><?= e($receta['titulo']) ?></a>
<?php if ($receta['estado'] === 'rechazada' && $receta['motivo_rechazo']): ?>
                    <span class="motivo">Motivo: <?= e($receta['motivo_rechazo']) ?></span>
<?php endif; ?>
                </li>
<?php endforeach; ?>
            </ul>
        </section>
<?php endif; ?>

<?php if ($recetaDiaria): ?>
        <!-- RECOMENDACIÓN DIARIA -->
        <section class="seccion">
            <h2 class="titulo-seccion">Recomendación diaria</h2>

            <article class="publicacion">
                <img src="<?= e($recetaDiaria['imagen']) ?>" alt="<?= e($recetaDiaria['titulo']) ?>" class="publicacion-img" width="374" height="204">

                <div class="publicacion-info">
                    <p class="publicacion-texto"><?= e($recetaDiaria['descripcion']) ?></p>

                    <div class="publicacion-acciones">
                        <a href="receta.php?id=<?= urlencode($recetaDiaria['id']) ?>" class="boton-oscuro">Ver más</a>
                    </div>
                </div>
            </article>
        </section>
<?php endif; ?>

        <!-- RECETAS DE USUARIO (las últimas aprobadas primero) -->
        <section class="seccion">
            <h2 class="titulo-seccion">Recetas de usuario:</h2>

<?php if (!$recetasUsuario): ?>
            <p class="form-ayuda">Todavía no hay recetas de usuarios. ¡Sube la primera!</p>
<?php endif; ?>

<?php foreach ($recetasUsuario as $receta): ?>
            <article class="publicacion">
                <img src="<?= e($receta['imagen']) ?>" alt="<?= e($receta['titulo']) ?>" class="publicacion-img" width="374" height="204">

                <div class="publicacion-info">
                    <p class="publicacion-texto"><?= e($receta['descripcion']) ?></p>

                    <div class="publicacion-acciones">
                        <a href="receta.php?id=<?= urlencode($receta['id']) ?>" class="boton-oscuro">Ver más</a>

                        <div class="autor">
                            <img src="../assets/img/iconos/avatar_usuario.png" alt="" class="autor-avatar" width="50" height="50">
                            <span class="autor-nombre">@<?= e($receta['usuario']) ?></span>
                        </div>
                    </div>
                </div>
            </article>
<?php endforeach; ?>
        </section>
    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
