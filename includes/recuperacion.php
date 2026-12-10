<?php
/* RECUPERAR LA CONTRASEÑA ("¿Has olvidado tu contraseña?")

   1. El usuario escribe su correo → se crea un token aleatorio de un solo uso
      que caduca a los RECUPERACION_MINUTOS y se le manda un enlace con él.
   2. Al abrir el enlace se comprueba el token y elige una contraseña nueva.

   Seguridad:
   - En la BD solo se guarda el SHA-256 del token: si alguien lee la tabla,
     no puede usar los enlaces.
   - Siempre se responde lo mismo exista o no el correo (no se revela quién
     tiene cuenta).
   - Como mucho RECUPERACION_MAX_HORA enlaces por usuario y hora.
   - Al cambiar la contraseña se anulan todos los enlaces de ese usuario.

   Funciones:
   - crearRecuperacion($idUsuario)  → token en claro, o null si ha pedido demasiados
   - buscarRecuperacion($token)     → fila con id_recuperacion, id_usuario, email,
                                      nombre y password_hash; o null si no vale
   - completarRecuperacion($fila, $contrasena) → guarda la contraseña nueva
   - enlaceRecuperacion($token)     → URL absoluta a resetpass.php?token=...
   - enviarCorreoRecuperacion($email, $nombre, $enlace) → true si mail() lo acepta
   - enlaceEnPantalla()             → si se puede enseñar el enlace en la página
*/

require_once __DIR__ . '/conexion.php';

const RECUPERACION_MINUTOS  = 30;
const RECUPERACION_MAX_HORA = 3;

function hashToken(string $token): string
{
    return hash('sha256', $token);
}

function crearRecuperacion(int $idUsuario): ?string
{
    $recientes = consultarValor(
        'SELECT COUNT(*) FROM recuperaciones_contrasena
          WHERE id_usuario = ? AND fecha > NOW() - INTERVAL 1 HOUR',
        [$idUsuario]
    );
    if ($recientes >= RECUPERACION_MAX_HORA) {
        return null;
    }

    /* Solo vale el último enlace que se ha pedido */
    ejecutar('UPDATE recuperaciones_contrasena SET usada = TRUE WHERE id_usuario = ? AND usada = FALSE', [$idUsuario]);

    $token = bin2hex(random_bytes(32));
    ejecutar(
        'INSERT INTO recuperaciones_contrasena (id_usuario, token_hash, expira)
         VALUES (?, ?, NOW() + INTERVAL ' . RECUPERACION_MINUTOS . ' MINUTE)',
        [$idUsuario, hashToken($token)]
    );
    return $token;
}

function buscarRecuperacion(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }
    /* Las fechas se comparan con NOW() de la BD (misma zona horaria que al crearlo) */
    return consultarUna(
        'SELECT r.id_recuperacion, r.id_usuario, u.email, u.nombre, u.password_hash
           FROM recuperaciones_contrasena r
           JOIN usuarios u ON u.id_usuario = r.id_usuario
          WHERE r.token_hash = ? AND r.usada = FALSE AND r.expira > NOW()',
        [hashToken($token)]
    );
}

function completarRecuperacion(array $fila, string $contrasena): bool
{
    bd()->begin_transaction();
    try {
        /* Marcar el token como usado solo si nadie lo ha usado justo a la vez */
        $marcadas = ejecutar(
            'UPDATE recuperaciones_contrasena SET usada = TRUE
              WHERE id_recuperacion = ? AND usada = FALSE AND expira > NOW()',
            [$fila['id_recuperacion']]
        );
        if ($marcadas !== 1) {
            bd()->rollback();
            return false;
        }
        ejecutar('UPDATE usuarios SET password_hash = ? WHERE id_usuario = ?',
            [password_hash($contrasena, PASSWORD_DEFAULT), $fila['id_usuario']]);
        ejecutar('UPDATE recuperaciones_contrasena SET usada = TRUE WHERE id_usuario = ?', [$fila['id_usuario']]);
        bd()->commit();
        return true;
    } catch (Throwable $ex) {
        bd()->rollback();
        throw $ex;
    }
}

function enlaceRecuperacion(string $token): string
{
    $config = require __DIR__ . '/config.php';
    $ruta = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/vistas/resetpass.php'), '/') . '/resetpass.php';

    if (!empty($config['url_base'])) {
        $base = rtrim($config['url_base'], '/');
    } else {
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $base = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    }
    return $base . $ruta . '?token=' . $token;
}

function enviarCorreoRecuperacion(string $email, string $nombre, string $enlace): bool
{
    $config = require __DIR__ . '/config.php';

    $asunto = '=?UTF-8?B?' . base64_encode('Bench Warriors · Recupera tu contraseña') . '?=';
    $cuerpo = "Hola, $nombre:\n\n"
        . "Hemos recibido una petición para cambiar la contraseña de tu cuenta de Bench Warriors.\n"
        . "Para elegir una nueva, abre este enlace (caduca en " . RECUPERACION_MINUTOS . " minutos y solo se puede usar una vez):\n\n"
        . "$enlace\n\n"
        . "Si no lo has pedido tú, ignora este correo: tu contraseña no cambia.\n\n"
        . "— Benchie y el equipo de Bench Warriors\n";
    $cabeceras = implode("\r\n", [
        'From: Bench Warriors <' . $config['correo_remitente'] . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ]);

    /* En local normalmente no hay servidor de correo: mail() falla y no pasa nada */
    return @mail($email, $asunto, $cuerpo, $cabeceras);
}

function enlaceEnPantalla(): bool
{
    $config = require __DIR__ . '/config.php';
    if ($config['enlace_en_pantalla'] !== null) {
        return (bool) $config['enlace_en_pantalla'];
    }
    return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
}
