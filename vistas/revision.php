<?php
/* Revisión de recetas (solo admins).
   Las recetas que suben los usuarios llegan aquí como 'pendiente'.
   - Aprobar  → sale en el feed y el autor gana puntos de ranking.
   - Rechazar → hay que poner el motivo; el autor lo ve en recetas.php. */
require_once __DIR__ . '/../includes/datos.php';
require_once __DIR__ . '/../includes/recetas.php';

if ($usuarioActual['rol'] !== 'admin') {
    http_response_code(403);
    exit('Solo los administradores pueden revisar recetas.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idReceta = enteroEntre($_POST['id_receta'] ?? '', 1, PHP_INT_MAX);
    $accion = $_POST['accion'] ?? '';
    $motivo = limpiarLinea($_POST['motivo'] ?? '');

    if (!csrfValido()) {
        avisar('La sesión ha caducado, vuelve a intentarlo.', 'error');
    } elseif (!$idReceta || !in_array($accion, ['aprobar', 'rechazar'], true)) {
        avisar('Petición no válida.', 'error');
    } elseif ($accion === 'rechazar' && (largo($motivo) < 5 || largo($motivo) > 255)) {
        avisar('Escribe el motivo del rechazo (entre 5 y 255 caracteres): el autor lo verá.', 'error');
    } else {
        $receta = consultarUna('SELECT id_autor, titulo FROM recetas WHERE id_receta = ? AND estado = \'pendiente\'', [$idReceta]);

        if (!$receta) {
            avisar('Esa receta ya no está pendiente (puede que otro admin ya la haya revisado).', 'error');
        } elseif ($accion === 'aprobar') {
            /* "AND estado = pendiente": si dos admins pulsan a la vez, solo cuenta uno */
            $cambiadas = ejecutar(
                'UPDATE recetas SET estado = \'aprobada\', motivo_rechazo = NULL, id_revisor = ?, fecha_revision = NOW()
                  WHERE id_receta = ? AND estado = \'pendiente\'',
                [$idUsuario, $idReceta]
            );
            if ($cambiadas) {
                ejecutar('UPDATE usuarios SET puntos = puntos + ? WHERE id_usuario = ?', [RECETA_PUNTOS_APROBADA, $receta['id_autor']]);
            }
            avisar('Aprobada: «' . $receta['titulo'] . '» ya está en el feed.');
        } else {
            ejecutar(
                'UPDATE recetas SET estado = \'rechazada\', motivo_rechazo = ?, id_revisor = ?, fecha_revision = NOW()
                  WHERE id_receta = ? AND estado = \'pendiente\'',
                [$motivo, $idUsuario, $idReceta]
            );
            avisar('Rechazada: «' . $receta['titulo'] . '».');
        }
    }

    header('Location: revision.php');
    exit;
}

$pendientes = consultar(
    'SELECT r.*, u.nombre_usuario,
            (SELECT COUNT(*) FROM recetas r2 WHERE r2.id_autor = r.id_autor AND r2.estado = \'aprobada\')  AS aprobadas_autor,
            (SELECT COUNT(*) FROM recetas r2 WHERE r2.id_autor = r.id_autor AND r2.estado = \'rechazada\') AS rechazadas_autor
       FROM recetas r
       JOIN usuarios u ON u.id_usuario = r.id_autor
      WHERE r.estado = \'pendiente\'
      ORDER BY r.fecha_publicacion ASC'
);

$ultimasRevisadas = consultar(
    'SELECT r.id_receta, r.titulo, r.estado, r.motivo_rechazo, r.fecha_revision, u.nombre_usuario
       FROM recetas r
       JOIN usuarios u ON u.id_usuario = r.id_autor
      WHERE r.estado <> \'pendiente\' AND r.fecha_revision IS NOT NULL
      ORDER BY r.fecha_revision DESC
      LIMIT 8'
);

$aviso = tomarAviso();

$titulo = 'Revisar recetas';
$estilos = ['receta', 'nueva-receta'];
$paginaActiva = 'recetas';

require __DIR__ . '/../includes/head.php';
?>

    <main class="tarjeta">
        <div class="receta-barra">
            <p class="titulo-pagina">Recetas fit:</p>
            <a href="recetas.php" class="volver">Volver a recetas</a>
            <?php require __DIR__ . '/../includes/boton-inicio.php'; ?>
        </div>

        <h1 class="titulo-seccion">Revisar recetas (<?= count($pendientes) ?>)</h1>

<?php if ($aviso): ?>
        <p class="aviso aviso-<?= e($aviso['tipo']) ?>" role="status"><?= e($aviso['texto']) ?></p>
<?php endif; ?>

<?php if (!$pendientes): ?>
        <p class="form-ayuda">No hay recetas pendientes. ¡Todo al día!</p>
<?php endif; ?>

<?php foreach ($pendientes as $r):
    $calculadas = $r['proteinas_g'] * 4 + $r['carbohidratos_g'] * 4 + $r['grasas_g'] * 9;
?>
        <article class="revision">
            <img src="<?= e($r['imagen'] ?: '../assets/img/recetas/receta_usuario.png') ?>" alt="" class="revision-img" width="374" height="204">

            <div class="revision-info">
                <h2><?= e($r['titulo']) ?></h2>
                <p class="revision-meta">
                    @<?= e($r['nombre_usuario']) ?> · enviada el <?= e(date('d/m/Y H:i', strtotime($r['fecha_publicacion']))) ?>
                    · historial: <?= (int) $r['aprobadas_autor'] ?> aprobadas, <?= (int) $r['rechazadas_autor'] ?> rechazadas
                    <?= $r['imagen'] ? '' : '· <em>sin foto</em>' ?>
                </p>
                <p><?= e($r['descripcion']) ?></p>

                <ul class="revision-datos">
                    <li><?= e(RECETA_OBJETIVOS[$r['objetivo']] ?? $r['objetivo']) ?></li>
                    <li><?= e($r['dificultad']) ?></li>
                    <li><?= (int) $r['tiempo_min'] ?> min</li>
                    <li><?= (int) $r['raciones'] ?> raciones</li>
                    <li><?= (int) $r['kcal'] ?> kcal · P <?= (int) $r['proteinas_g'] ?> g · C <?= (int) $r['carbohidratos_g'] ?> g · G <?= (int) $r['grasas_g'] ?> g
                        <span class="opcional">(macros ≈ <?= $calculadas ?> kcal)</span></li>
                </ul>

                <details class="revision-detalle">
                    <summary>Ver ingredientes y pasos</summary>
                    <h3>Ingredientes</h3>
                    <ul>
<?php foreach (partirLineas($r['ingredientes']) as [$ingrediente, $cantidad]): ?>
                        <li><?= e($ingrediente) ?> — <?= e($cantidad) ?></li>
<?php endforeach; ?>
                    </ul>
                    <h3>Pasos</h3>
                    <ol>
<?php foreach (partirLineas($r['pasos']) as [$tituloPaso, $textoPaso]): ?>
                        <li><strong><?= e($tituloPaso) ?>:</strong> <?= e($textoPaso) ?></li>
<?php endforeach; ?>
                    </ol>
                </details>

                <div class="revision-acciones">
                    <form method="POST">
                        <?= campoCsrf() ?>
                        <input type="hidden" name="id_receta" value="<?= (int) $r['id_receta'] ?>">
                        <button type="submit" name="accion" value="aprobar" class="boton-morado">APROBAR</button>
                    </form>

                    <form method="POST" class="form-rechazo">
                        <?= campoCsrf() ?>
                        <input type="hidden" name="id_receta" value="<?= (int) $r['id_receta'] ?>">
                        <label for="motivo-<?= (int) $r['id_receta'] ?>" class="visualmente-oculto">Motivo del rechazo</label>
                        <input type="text" id="motivo-<?= (int) $r['id_receta'] ?>" name="motivo" minlength="5" maxlength="255" required
                               placeholder="Motivo del rechazo (lo verá el autor)">
                        <button type="submit" name="accion" value="rechazar" class="boton-blanco">RECHAZAR</button>
                    </form>
                </div>
            </div>
        </article>
<?php endforeach; ?>

<?php if ($ultimasRevisadas): ?>
        <section class="seccion revision-historial">
            <h2 class="titulo-seccion">Últimas revisadas</h2>
            <ul>
<?php foreach ($ultimasRevisadas as $r): ?>
                <li>
                    <span class="estado estado-<?= e($r['estado']) ?>"><?= $r['estado'] === 'aprobada' ? 'Aprobada' : 'Rechazada' ?></span>
                    <?php if ($r['estado'] === 'aprobada'): ?><a href="receta.php?id=<?= (int) $r['id_receta'] ?>"><?= e($r['titulo']) ?></a><?php else: ?><?= e($r['titulo']) ?><?php endif; ?>
                    <span class="opcional">@<?= e($r['nombre_usuario']) ?> · <?= e(date('d/m H:i', strtotime($r['fecha_revision']))) ?></span>
<?php if ($r['motivo_rechazo']): ?>
                    <span class="opcional">— <?= e($r['motivo_rechazo']) ?></span>
<?php endif; ?>
                </li>
<?php endforeach; ?>
            </ul>
        </section>
<?php endif; ?>
    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
