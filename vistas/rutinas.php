<?php
require_once __DIR__ . '/../includes/datos.php';

$titulo = 'Rutinas';
$estilos = ['rutinas', 'subir'];   // subir.css: aviso y botón de añadir
$scripts = ['rutinas'];
$paginaActiva = 'rutinas';

$aviso = tomarAviso();

/* Pinta una lista de ranking (amigos o general) */
function pintarRanking(array $ranking)
{
    echo '<ol>';
    foreach ($ranking as $i => $fila) {
        $esTu = !empty($fila['tu']);
        echo '<li' . ($esTu ? ' class="tu"' : '') . '>';
        echo '<span class="posicion">' . ($i + 1) . '</span>';
        echo '<span class="avatar" aria-hidden="true"></span>';
        echo '<span class="nombre">' . e($fila['usuario']) . '</span>';
        echo '</li>';
    }
    echo '</ol>';
}

require __DIR__ . '/../includes/head.php';
?>

    <main class="tarjeta">
        <?php require __DIR__ . '/../includes/boton-inicio.php'; ?>

        <h1 class="titulo-pagina">Rutinas diarias:</h1>

<?php if ($aviso): ?>
        <p class="aviso aviso-<?= e($aviso['tipo']) ?>" role="status"><?= e($aviso['texto']) ?></p>
<?php endif; ?>

        <div class="recetas-acciones">
            <a href="nueva-rutina.php" class="boton-morado">+ AÑADIR RUTINA</a>
        </div>

        <div class="rutinas-layout">
            <!-- TUS RUTINAS -->
            <section class="col-rutinas">
                <h2 class="titulo-seccion">Tus rutinas</h2>

<?php if (!$rutinas): ?>
                <p class="form-ayuda">Todavía no tienes rutinas. ¡Añade la primera!</p>
<?php endif; ?>

                <ul class="lista-rutinas">
<?php foreach ($rutinas as $rutina): ?>
                    <li class="rutina" data-dia="<?= e($rutina['dia']) ?>" data-nombre="<?= e($rutina['nombre']) ?>" title="<?= e($rutina['nombre']) ?>">
                        <span class="dia">DÍA <?= e($rutina['dia']) ?>:</span>
                        <?php pintarIconosEjercicio($rutina['ejercicios']); ?>
                        <button type="button" class="boton-morado boton-iniciar">INICIAR</button>
                        <button type="button" class="boton-blanco boton-editar">EDITAR</button>
                    </li>
<?php endforeach; ?>
                </ul>
            </section>

            <!-- RANKING -->
            <section class="col-ranking">
                <h2 class="titulo-seccion">Ranking:</h2>

                <div class="ranking">
                    <h3>ENTRE AMIGOS</h3>
                    <?php pintarRanking($rankingAmigos); ?>

                    <hr>

                    <h3>GENERAL</h3>
                    <?php pintarRanking($rankingGeneral); ?>
                </div>
            </section>
        </div>
    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
