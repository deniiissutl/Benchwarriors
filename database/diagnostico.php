<?php
/* DIAGNÓSTICO DE LA BASE DE DATOS
   Comprueba paso a paso lo mismo que hace la app al conectarse y al hacer login,
   y dice en qué paso falla. Solo se ejecuta desde la terminal:

       ~/llxamp/php/bin/php database/diagnostico.php
*/

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

function ok($texto)    { echo "  [OK]    $texto\n"; }
function fallo($texto) { echo "  [FALLO] $texto\n"; exit(1); }
function info($texto)  { echo "          $texto\n"; }

$raiz = dirname(__DIR__);
$config = require $raiz . '/includes/config.php';

echo "\n1. Configuración que usa la app\n";
$local = $raiz . '/includes/config.local.php';
if (is_file($local)) {
    info("¡Hay includes/config.local.php! Cambia estos valores: " . implode(', ', array_keys(require $local)));
} else {
    info("No hay includes/config.local.php (se usa solo includes/config.php)");
}
info("host={$config['host']}  puerto={$config['puerto']}  usuario={$config['usuario']}  bd={$config['bd']}  contraseña=" . str_repeat('*', strlen($config['contrasena'])) . " (" . strlen($config['contrasena']) . " caracteres)");

echo "\n2. ¿Responde algo en {$config['host']}:{$config['puerto']}?\n";
$socket = @fsockopen($config['host'], (int) $config['puerto'], $errno, $errstr, 3);
if (!$socket) {
    fallo("Nada escucha en ese puerto ($errstr). Arranca MariaDB: ~/llxamp/scripts/llxamp-start-mysql");
}
fclose($socket);
ok("Hay un servidor escuchando");

echo "\n3. Login en MariaDB como '{$config['usuario']}'\n";
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $bd = new mysqli($config['host'], $config['usuario'], $config['contrasena'], null, (int) $config['puerto']);
} catch (mysqli_sql_exception $ex) {
    info("Error {$ex->getCode()}: {$ex->getMessage()}");
    fallo("MariaDB no acepta ese usuario/contraseña. Ejecuta database/00_usuario_app.sql como administrador.");
}
$fila = $bd->query('SELECT VERSION(), @@port, CURRENT_USER()')->fetch_row();
ok("Conectado a MariaDB {$fila[0]} (puerto {$fila[1]}) como {$fila[2]}");

echo "\n4. Base de datos '{$config['bd']}'\n";
try {
    $bd->select_db($config['bd']);
} catch (mysqli_sql_exception $ex) {
    info("Error {$ex->getCode()}: {$ex->getMessage()}");
    fallo("No existe o no hay permisos. Ejecuta database/01_esquema.sql, 02_datos_prueba.sql y 00_usuario_app.sql.");
}
$tablas = array_column($bd->query('SHOW TABLES')->fetch_all(), 0);
$faltan = array_diff(['usuarios', 'amistades', 'ejercicios', 'rutinas', 'rutina_ejercicios', 'entrenamientos', 'series', 'recetas', 'comidas', 'rutas'], $tablas);
if ($faltan) {
    fallo("Faltan tablas: " . implode(', ', $faltan) . ". Ejecuta database/01_esquema.sql y 02_datos_prueba.sql.");
}
ok("Están las 10 tablas");

echo "\n5. Usuario de prueba deniiiss.utl / bench1234\n";
$n = $bd->query('SELECT COUNT(*) FROM usuarios')->fetch_row()[0];
info("Hay $n usuarios en la tabla");
$fila = $bd->query("SELECT password_hash FROM usuarios WHERE nombre_usuario = 'deniiiss.utl'")->fetch_row();
if (!$fila) {
    fallo("No existe deniiiss.utl. Ejecuta database/02_datos_prueba.sql.");
}
if (!password_verify('bench1234', $fila[0])) {
    info("Hash guardado: " . substr($fila[0], 0, 7) . "... (" . strlen($fila[0]) . " caracteres, debería tener 60)");
    fallo("El hash no corresponde a bench1234. Vuelve a ejecutar 01_esquema.sql y 02_datos_prueba.sql con '< archivo' (no copiando y pegando en la terminal).");
}
ok("El login con deniiiss.utl / bench1234 debería funcionar");

echo "\nTodo correcto.\n\n";
