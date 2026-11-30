<?php
/* CONEXIÓN A LA BASE DE DATOS (mysqli)
   Uso:
       require_once __DIR__ . '/../includes/conexion.php';
       $filas = consultar('SELECT * FROM recetas WHERE id_autor = ?', [$idUsuario]);
       $fila  = consultarUna('SELECT * FROM usuarios WHERE id_usuario = ?', [$id]);
       ejecutar('UPDATE usuarios SET bio = ? WHERE id_usuario = ?', [$bio, $id]);

   Los valores van SIEMPRE como parámetros (?) y nunca pegados en el SQL,
   así no hay inyección SQL.
*/

/* Devuelve la conexión (se crea la primera vez y luego se reutiliza). */
function bd(): mysqli
{
    static $conexion = null;

    if ($conexion === null) {
        $config = require __DIR__ . '/config.php';

        /* Que mysqli lance excepciones en vez de devolver false en silencio */
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        try {
            $conexion = new mysqli(
                $config['host'],
                $config['usuario'],
                $config['contrasena'],
                $config['bd'],
                (int) $config['puerto']
            );
            $conexion->set_charset('utf8mb4');
        } catch (mysqli_sql_exception $ex) {
            http_response_code(500);
            error_log('Bench Warriors - error de conexión: ' . $ex->getMessage());

            /* Pista según el error, para saber qué falta en cada ordenador */
            $pistas = [
                1045 => 'El usuario de MariaDB no existe o la contraseña no coincide: ejecuta database/00_usuario_app.sql (o revisa includes/config.local.php).',
                1049 => 'La base de datos "' . $config['bd'] . '" no existe: ejecuta database/01_esquema.sql y database/02_datos_prueba.sql.',
                1044 => 'El usuario no tiene permisos sobre esa base de datos: ejecuta database/00_usuario_app.sql y revisa el nombre de la BD en includes/config.local.php.',
                2002 => 'No responde MariaDB en ' . $config['host'] . ':' . $config['puerto'] . ': ¿está arrancado? (~/llxamp/scripts/llxamp-start-mysql)',
            ];
            exit('No se ha podido conectar con la base de datos. '
                . ($pistas[$ex->getCode()] ?? 'Error ' . $ex->getCode() . ': ' . $ex->getMessage()));
        }
    }

    return $conexion;
}

/* Prepara y ejecuta una sentencia con sus parámetros. */
function sentencia(string $sql, array $parametros = []): mysqli_stmt
{
    $stmt = bd()->prepare($sql);
    $stmt->execute($parametros ?: null);
    return $stmt;
}

/* SELECT → array de filas (cada fila es un array asociativo). */
function consultar(string $sql, array $parametros = []): array
{
    return sentencia($sql, $parametros)->get_result()->fetch_all(MYSQLI_ASSOC);
}

/* SELECT → una sola fila, o null si no hay. */
function consultarUna(string $sql, array $parametros = []): ?array
{
    return sentencia($sql, $parametros)->get_result()->fetch_assoc();
}

/* SELECT COUNT(*)… → el primer valor de la primera fila. */
function consultarValor(string $sql, array $parametros = [])
{
    $fila = sentencia($sql, $parametros)->get_result()->fetch_row();
    return $fila[0] ?? null;
}

/* INSERT / UPDATE / DELETE → número de filas afectadas.
   Tras un INSERT, el id nuevo está en bd()->insert_id */
function ejecutar(string $sql, array $parametros = []): int
{
    return sentencia($sql, $parametros)->affected_rows;
}
