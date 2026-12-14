<?php
/* Revisión de recetas y rutas (solo admins).
   Las que suben los usuarios llegan aquí como 'pendiente'.
   - Aprobar  → sale en el feed y el autor gana puntos de ranking.
   - Rechazar → hay que poner el motivo; el autor lo ve en "Tus envíos".
   revision.php?tipo=recetas (por defecto) o revision.php?tipo=rutas */
require_once __DIR__ . '/../includes/datos.php';
require_once __DIR__ . '/../includes/recetas.php';
require_once __DIR__ . '/../includes/rutas.php';

if ($usuarioActual['rol'] !== 'admin') {
    http_response_code(403);
    exit('Solo los administradores pueden revisar recetas y rutas.');
}

/* Todo lo que cambia entre recetas y rutas. La tabla y la columna salen
   de aquí, nunca de lo que manda el navegador. */
$tipos = [
    'recetas' => ['tabla' => 'recetas', 'id' => 'id_receta', 'puntos' => RECETA_PUNTOS_APROBADA,
                  'una' => 'receta', 'feed' => 'recetas.php', 'titulo' => 'Recetas fit:'],
    'rutas'   => ['tabla' => 'rutas', 'id' => 'id_ruta', 'puntos' => RUTA_PUNTOS_APROBADA,
                  'una' => 'ruta', 'feed' => 'rutas.php', 'titulo' => 'Rutas por tu zona:'],
];
$tipo = ($_POST['tipo'] ?? $_GET['tipo'] ?? '') === 'rutas' ? 'rutas' : 'recetas';
$t = $tipos[$tipo];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = enteroEntre($_POST['id'] ?? '', 1, PHP_INT_MAX);
    $accion = $_POST['accion'] ?? '';
    $motivo = limpiarLinea($_POST['motivo'] ?? '');

    if (!csrfValido()) {
        avisar('La sesión ha caducado, vuelve a intentarlo.', 'error');
    } elseif (!$id || !in_array($accion, ['aprobar', 'rechazar'], true)) {
        avisar('Petición no válida.', 'error');
    } elseif ($accion === 'rechazar' && (largo($motivo) < 5 || largo($motivo) > 255)) {
        avisar('Escribe el motivo del rechazo (entre 5 y 255 caracteres): el autor lo verá.', 'error');
    } else {
        $envio = consultarUna("SELECT id_autor, titulo FROM {$t['tabla']} WHERE {$t['id']} = ? AND estado = 'pendiente'", [$id]);

        if (!$envio) {
            avisar("Esa {$t['una']} ya no está pendiente (puede que otro admin ya la haya revisado).", 'error');
        } elseif ($accion === 'aprobar') {
            /* "AND estado = pendiente": si dos admins pulsan a la vez, solo cuenta uno */
            $cambiadas = ejecutar(
                "UPDATE {$t['tabla']} SET estado = 'aprobada', motivo_rechazo = NULL, id_revisor = ?, fecha_revision = NOW()
                  WHERE {$t['id']} = ? AND estado = 'pendiente'",
                [$idUsuario, $id]
            );
            if ($cambiadas) {
                ejecutar('UPDATE usuarios SET puntos = puntos + ? WHERE id_usuario = ?', [$t['puntos'], $envio['id_autor']]);
            }
            avisar('Aprobada: «' . $envio['titulo'] . '» ya está en el feed.');
        } else {
            ejecutar(
                "UPDATE {$t['tabla']} SET estado = 'rechazada', motivo_rechazo = ?, id_revisor = ?, fecha_revision = NOW()
                  WHERE {$t['id']} = ? AND estado = 'pendiente'",
                [$motivo, $idUsuario, $id]
            );
            avisar('Rechazada: «' . $envio['titulo'] . '».');
        }
    }

    header('Location: revision.php?tipo=' . $tipo);
    exit;
}

/* Pendientes de este tipo, con el historial de cada autor */
$pendientes = consultar(
    "SELECT x.*, x.{$t['id']} AS id, u.nombre_usuario,
            (SELECT COUNT(*) FROM {$t['tabla']} x2 WHERE x2.id_autor = x.id_autor AND x2.estado = 'aprobada')  AS aprobadas_autor,
            (SELECT COUNT(*) FROM {$t['tabla']} x2 WHERE x2.id_autor = x.id_autor AND x2.estado = 'rechazada') AS rechazadas_autor
       FROM {$t['tabla']} x
       JOIN usuarios u ON u.id_usuario = x.id_autor
      WHERE x.estado = 'pendiente'
      ORDER BY x.fecha_publicacion ASC"
);

$ultimasRevisadas = consultar(
    "SELECT x.{$t['id']} AS id, x.titulo, x.estado, x.motivo_rechazo, x.fecha_revision, u.nombre_usuario"
    . ($tipo === 'rutas' ? ', x.url_maps' : '') . "
       FROM {$t['tabla']} x
       JOIN usuarios u ON u.id_usuario = x.id_autor
      WHERE x.estado <> 'pendiente' AND x.fecha_revision IS NOT NULL
      ORDER BY x.fecha_revision DESC
      LIMIT 8"
);

/* Para las pestañas */
$totalPendientes = [
    'recetas' => consultarValor("SELECT COUNT(*) FROM recetas WHERE estado = 'pendiente'"),
    'rutas'   => consultarValor("SELECT COUNT(*) FROM rutas WHERE estado = 'pendiente'"),
];

$aviso = tomarAviso();

$titulo = 'Revisar ' . $tipo;
$estilos = ['receta', 'subir'];
$paginaActiva = $tipo;

require __DIR__ . '/../includes/head.php';
?>

    <main class="tarjeta">
        <div class="receta-barra">
            <p class="titulo-pagina"><?= e($t['titulo']) ?></p>
            <a href="<?= e($t['feed']) ?>" class="volver">Volver a <?= e($tipo) ?></a>
            <?php require __DIR__ . '/../includes/boton-inicio.php'; ?>
        </div>

        <h1 class="titulo-seccion">Revisar <?= e($tipo) ?> (<?= count($pendientes) ?>)</h1>

        <nav class="recetas-acciones pestanas" aria-label="Qué revisar">
<?php foreach (['recetas' => 'RECETAS', 'rutas' => 'RUTAS'] as $clave => $texto): ?>
            <a href="revision.php?tipo=<?= $clave ?>" class="<?= $clave === $tipo ? 'boton-morado' : 'boton-blanco' ?>"<?= $clave === $tipo ? ' aria-current="page"' : '' ?>>
                <?= $texto ?> (<?= (int) $totalPendientes[$clave] ?>)
            </a>
<?php endforeach; ?>
        </nav>

<?php if ($aviso): ?>
        <p class="aviso aviso-<?= e($aviso['tipo']) ?>" role="status"><?= e($aviso['texto']) ?></p>
<?php endif; ?>

<?php if (!$pendientes): ?>
        <p class="form-ayuda">No hay <?= e($tipo) ?> pendientes. ¡Todo al día!</p>
<?php endif; ?>

<?php foreach ($pendientes as $r): ?>
        <article class="revision">
<?php if ($tipo === 'recetas'): ?>
            <img src="<?= e($r['imagen'] ?: '../assets/img/recetas/receta_usuario.png') ?>" alt="" class="revision-img" width="374" height="204">
<?php else: ?>
            <img src="<?= e($r['imagen'] ?: '../assets/img/rutas/ruta_mapa.png') ?>" alt="" class="revision-img" width="374" height="206">
<?php endif; ?>

            <div class="revision-info">
                <h2><?= e($r['titulo']) ?></h2>
                <p class="revision-meta">
                    @<?= e($r['nombre_usuario']) ?> · enviada el <?= e(date('d/m/Y H:i', strtotime($r['fecha_publicacion']))) ?>
                    · historial: <?= (int) $r['aprobadas_autor'] ?> aprobadas, <?= (int) $r['rechazadas_autor'] ?> rechazadas
                    <?= $r['imagen'] ? '' : '· <em>sin foto</em>' ?>
                </p>
                <p><?= e($r['descripcion']) ?></p>

<?php if ($tipo === 'recetas'):
    $calculadas = $r['proteinas_g'] * 4 + $r['carbohidratos_g'] * 4 + $r['grasas_g'] * 9;
?>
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
<?php else: ?>
                <ul class="revision-datos">
                    <li><?= e($r['localidad']) ?></li>
                    <li><?= e(str_replace('.', ',', (float) $r['distancia_km'])) ?> km</li>
                </ul>

                <p><a href="<?= e($r['url_maps']) ?>" target="_blank" rel="noopener noreferrer" class="revision-enlace">Comprobar la ruta en Google Maps</a></p>
<?php endif; ?>

                <div class="revision-acciones">
                    <form method="POST">
                        <?= campoCsrf() ?>
                        <input type="hidden" name="tipo" value="<?= e($tipo) ?>">
                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <button type="submit" name="accion" value="aprobar" class="boton-morado">APROBAR</button>
                    </form>

                    <form method="POST" class="form-rechazo">
                        <?= campoCsrf() ?>
                        <input type="hidden" name="tipo" value="<?= e($tipo) ?>">
                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <label for="motivo-<?= (int) $r['id'] ?>" class="visualmente-oculto">Motivo del rechazo</label>
                        <input type="text" id="motivo-<?= (int) $r['id'] ?>" name="motivo" minlength="5" maxlength="255" required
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
<?php foreach ($ultimasRevisadas as $r):
    $enlace = $tipo === 'recetas' ? 'receta.php?id=' . (int) $r['id'] : $r['url_maps'];
?>
                <li>
                    <span class="estado estado-<?= e($r['estado']) ?>"><?= $r['estado'] === 'aprobada' ? 'Aprobada' : 'Rechazada' ?></span>
                    <?php if ($r['estado'] === 'aprobada'): ?><a href="<?= e($enlace) ?>"<?= $tipo === 'rutas' ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= e($r['titulo']) ?></a><?php else: ?><?= e($r['titulo']) ?><?php endif; ?>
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
