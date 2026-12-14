<?php
/* DATOS DE LAS VISTAS
   Todo sale de la base de datos (ver database/). Cada bloque deja una
   variable con la misma forma que tenían los datos de ejemplo, así que
   las vistas no ha hecho falta tocarlas.
*/
require_once __DIR__ . '/sesion.php';
require_once __DIR__ . '/conexion.php';

/* ---------- Usuario con sesión iniciada ----------
   Sin sesión no se puede ver ninguna vista: se manda al login. */
$idUsuario = requerirLogin();

$usuarioActual = consultarUna(
    'SELECT u.nombre_usuario AS usuario,
            u.bio            AS descripcion,
            u.racha_actual   AS racha,
            u.rol,
            (SELECT COUNT(*) FROM amistades a
              WHERE a.estado = \'aceptada\' AND ? IN (a.id_usuario, a.id_amigo))   AS amigos,
            (SELECT COUNT(*) FROM entrenamientos e WHERE e.id_usuario = u.id_usuario) AS entrenamientos,
            (SELECT COUNT(*) FROM recetas r WHERE r.id_autor = u.id_usuario AND r.estado = \'aprobada\')
          + (SELECT COUNT(*) FROM rutas  r WHERE r.id_autor = u.id_usuario AND r.estado = \'aprobada\') AS publicaciones
       FROM usuarios u
      WHERE u.id_usuario = ?',
    [$idUsuario, $idUsuario]
);

/* La sesión apunta a un usuario que ya no existe (p. ej. se ha recargado la BD) */
if (!$usuarioActual) {
    cerrarSesion();
    header('Location: login.php');
    exit;
}

/* Separa un texto con una línea por elemento ("Nombre | detalle")
   en [['Nombre', 'detalle'], ...] */
function partirLineas(?string $texto): array
{
    $resultado = [];
    foreach (preg_split('/\R/', (string) $texto) as $linea) {
        if (trim($linea) === '') {
            continue;
        }
        $partes = array_map('trim', explode('|', $linea, 2));
        $resultado[] = [$partes[0], $partes[1] ?? ''];
    }
    return $resultado;
}

/* Iconos de los ejercicios de una rutina, en orden */
function iconosRutina(int $idRutina): array
{
    $filas = consultar(
        'SELECT e.icono
           FROM rutina_ejercicios re
           JOIN ejercicios e ON e.id_ejercicio = re.id_ejercicio
          WHERE re.id_rutina = ?
          ORDER BY re.orden',
        [$idRutina]
    );
    return array_column($filas, 'icono');
}

/* Elige un elemento distinto cada día del año */
function delDia(array $lista)
{
    return $lista ? $lista[(int) date('z') % count($lista)] : null;
}

/* ---------- Inicio ---------- */
/* Consejos de Benchie: cada día sale uno distinto
   y con JS se puede pedir otro. (No están en la BD.) */
$consejos = [
    '¡No te olvides de beber agua todos los días!',
    'Duerme entre 7 y 9 horas: el músculo crece mientras descansas.',
    'Calienta 5-10 minutos antes de entrenar para evitar lesiones.',
    'Incluye proteína en cada comida para recuperarte mejor.',
    'Mejor constante que perfecto: tres días a la semana ya marcan la diferencia.',
    'Estira al terminar, aunque sean solo cinco minutos.',
    'Apunta tus pesos: lo que se mide, se mejora.',
];
$consejoDiario = delDia($consejos);

$ultimasComidas = array_column(consultar(
    'SELECT nombre FROM comidas WHERE id_usuario = ? ORDER BY fecha DESC LIMIT 2',
    [$idUsuario]
), 'nombre');

$ultimosEntrenamientos = [];
foreach (consultar(
    'SELECT r.id_rutina, r.orden
       FROM entrenamientos e
       JOIN rutinas r ON r.id_rutina = e.id_rutina
      WHERE e.id_usuario = ?
      ORDER BY e.fecha DESC
      LIMIT 2',
    [$idUsuario]
) as $fila) {
    $ultimosEntrenamientos[] = ['dia' => $fila['orden'], 'ejercicios' => iconosRutina($fila['id_rutina'])];
}

/* ---------- Recetas ----------
   La clave del array es el id_receta (receta.php?id=...).
   Las recetas oficiales (id_autor NULL) van rotando como recomendación
   diaria ('diaria' => true); las demás son las de los usuarios.
   Solo salen las aprobadas, más las del propio usuario que estén en
   revisión o rechazadas ('estado'), para que pueda ver cómo van.
   Las últimas aprobadas salen las primeras. */
$recetas = [];
$filasRecetas = consultar(
    'SELECT r.*, u.nombre_usuario
       FROM recetas r
       LEFT JOIN usuarios u ON u.id_usuario = r.id_autor
      WHERE r.estado = \'aprobada\' OR r.id_autor = ?
      ORDER BY COALESCE(r.fecha_revision, r.fecha_publicacion) DESC, r.id_receta DESC',
    [$idUsuario]
);
$oficiales = array_filter($filasRecetas, fn($r) => $r['id_autor'] === null);
usort($oficiales, fn($a, $b) => $a['id_receta'] <=> $b['id_receta']);
$idDiaria = delDia($oficiales)['id_receta'] ?? null;

foreach ($filasRecetas as $r) {
    $esDiaria = $r['id_receta'] === $idDiaria;
    if ($r['id_autor'] === null && !$esDiaria) {
        continue; // las oficiales que no tocan hoy no se muestran
    }
    $recetas[$r['id_receta']] = [
        'estado'         => $r['estado'],
        'motivo_rechazo' => $r['motivo_rechazo'],
        'diaria'         => $esDiaria,
        'usuario'      => $r['nombre_usuario'],
        'titulo'       => $r['titulo'],
        'descripcion'  => $r['descripcion'],
        'imagen'       => $r['imagen'] ?: '../assets/img/recetas/receta_usuario.png',
        'tiempo'       => $r['tiempo_min'] ? $r['tiempo_min'] . ' min' : '—',
        'raciones'     => $r['raciones'],
        'dificultad'   => $r['dificultad'],
        'ingredientes' => partirLineas($r['ingredientes']),
        'pasos'        => partirLineas($r['pasos']),
    ];
}

/* ---------- Rutas de running ----------
   Igual que las recetas: las oficiales (id_autor NULL) van rotando como
   recomendación diaria; de las de usuario solo salen las aprobadas, más
   los envíos propios en revisión o rechazados ($misEnviosRutas). */
$filasRutas = consultar(
    'SELECT r.titulo, r.descripcion, r.localidad, r.distancia_km, r.url_maps AS maps, r.id_autor,
            r.estado, r.motivo_rechazo, u.nombre_usuario AS usuario,
            COALESCE(r.imagen, \'../assets/img/rutas/ruta_mapa.png\') AS imagen
       FROM rutas r
       LEFT JOIN usuarios u ON u.id_usuario = r.id_autor
      WHERE r.estado = \'aprobada\' OR r.id_autor = ?
      ORDER BY COALESCE(r.fecha_revision, r.fecha_publicacion) DESC, r.id_ruta DESC',
    [$idUsuario]
);
$rutaDiaria = delDia(array_values(array_filter($filasRutas, fn($r) => $r['id_autor'] === null && $r['estado'] === 'aprobada')))
    ?? ['descripcion' => 'Todavía no hay rutas recomendadas.', 'imagen' => '../assets/img/rutas/ruta_mapa.png', 'maps' => '#'];
$rutasUsuario = array_values(array_filter($filasRutas, fn($r) => $r['id_autor'] !== null && $r['estado'] === 'aprobada'));
$misEnviosRutas = array_values(array_filter($filasRutas, fn($r) => $r['estado'] !== 'aprobada'));

/* ---------- Rutinas ---------- */
$rutinas = [];
foreach (consultar('SELECT id_rutina, nombre, orden FROM rutinas WHERE id_usuario = ? ORDER BY orden', [$idUsuario]) as $fila) {
    $rutinas[] = ['dia' => $fila['orden'], 'nombre' => $fila['nombre'], 'ejercicios' => iconosRutina($fila['id_rutina'])];
}

/* Ranking por puntos: 'tu' => true marca la fila del usuario actual */
function filasRanking(array $filas, int $idUsuario): array
{
    return array_map(fn($f) => (int) $f['id_usuario'] === $idUsuario
        ? ['usuario' => 'tú', 'tu' => true]
        : ['usuario' => '@' . $f['nombre_usuario']], $filas);
}

$rankingAmigos = filasRanking(consultar(
    'SELECT id_usuario, nombre_usuario FROM usuarios
      WHERE id_usuario = ?
         OR id_usuario IN (SELECT id_amigo   FROM amistades WHERE estado = \'aceptada\' AND id_usuario = ?)
         OR id_usuario IN (SELECT id_usuario FROM amistades WHERE estado = \'aceptada\' AND id_amigo   = ?)
      ORDER BY puntos DESC',
    [$idUsuario, $idUsuario, $idUsuario]
), $idUsuario);

$rankingGeneral = filasRanking(consultar(
    'SELECT id_usuario, nombre_usuario FROM usuarios WHERE rol = \'user\' ORDER BY puntos DESC LIMIT 10'
), $idUsuario);
