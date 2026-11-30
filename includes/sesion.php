<?php
/* SESIÓN DEL USUARIO
   - idUsuarioSesion()  → id del usuario logueado, o null
   - requerirLogin()    → si no hay sesión, manda al login
   - iniciarSesion($id) → guarda al usuario en la sesión (tras login o registro)
   - cerrarSesion()     → borra la sesión
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,     // el JS no puede leer la cookie de sesión
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,
    ]);
}

function idUsuarioSesion(): ?int
{
    return isset($_SESSION['id_usuario']) ? (int) $_SESSION['id_usuario'] : null;
}

function requerirLogin(): int
{
    $id = idUsuarioSesion();
    if ($id === null) {
        header('Location: login.php');
        exit;
    }
    return $id;
}

function iniciarSesion(int $idUsuario): void
{
    session_regenerate_id(true);       // id de sesión nuevo al entrar (evita fijación de sesión)
    $_SESSION['id_usuario'] = $idUsuario;
}

function cerrarSesion(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
