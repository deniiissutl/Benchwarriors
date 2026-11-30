<?php
/* SESIÓN DEL USUARIO
   - idUsuarioSesion()  → id del usuario logueado, o null
   - requerirLogin()    → si no hay sesión, manda al login
   - iniciarSesion($id) → guarda al usuario en la sesión (tras login o registro)
   - cerrarSesion()     → borra la sesión
   - campoCsrf() / csrfValido() → protege los formularios que cambian datos
   - avisar($texto) / tomarAviso() → mensaje para mostrar tras una redirección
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

/* ---------- CSRF ----------
   Cada sesión tiene un token secreto. Los formularios lo envían en un campo
   oculto y el servidor lo compara: así otra web no puede mandar el formulario
   en nombre del usuario. */
function tokenCsrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function campoCsrf(): string
{
    return '<input type="hidden" name="csrf" value="' . tokenCsrf() . '">';
}

function csrfValido(): bool
{
    return is_string($_POST['csrf'] ?? null) && hash_equals(tokenCsrf(), $_POST['csrf']);
}

/* ---------- Avisos de un solo uso ---------- */
function avisar(string $texto, string $tipo = 'ok'): void
{
    $_SESSION['aviso'] = ['texto' => $texto, 'tipo' => $tipo];
}

function tomarAviso(): ?array
{
    $aviso = $_SESSION['aviso'] ?? null;
    unset($_SESSION['aviso']);
    return $aviso;
}
