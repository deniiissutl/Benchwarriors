<?php
/* ¿HAS OLVIDADO TU CONTRASEÑA?
   - Sin token: pide el correo y manda un enlace de recuperación.
   - Con ?token=...: si el enlace vale, deja elegir una contraseña nueva.
   La lógica está en includes/recuperacion.php */

require_once __DIR__ . '/../includes/sesion.php';
require_once __DIR__ . '/../includes/recuperacion.php';
require_once __DIR__ . '/../includes/funciones.php';

/* Segundos mínimos entre dos peticiones desde la misma sesión */
const ESPERA_ENTRE_PETICIONES = 30;

$token = (string) ($_POST['token'] ?? $_GET['token'] ?? '');
$paso = $token !== '' ? 'nueva' : 'solicitar';   // solicitar | enviado | nueva | invalido

$email = '';
$errores = [];
$enlaceDev = null;
$recuperacion = null;

/* Si falla la BD (p. ej. falta la tabla), se explica en vez de dar un error 500 en blanco */
function errorBdRecuperacion(mysqli_sql_exception $ex): string
{
    error_log('Bench Warriors - recuperar contraseña: ' . $ex->getMessage());
    if ($ex->getCode() === 1146) {   // la tabla no existe
        return 'Falta la tabla recuperaciones_contrasena en la base de datos: ejecuta database/03_recuperar_contrasena.sql';
    }
    return 'Ahora mismo no se puede recuperar la contraseña. Inténtalo en un rato.';
}

if ($paso === 'nueva') {
    try {
        $recuperacion = buscarRecuperacion($token);
    } catch (mysqli_sql_exception $ex) {
        $errores[] = errorBdRecuperacion($ex);
    }
    if (!$recuperacion) {
        $paso = 'invalido';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $paso !== 'invalido') {
  try {
    if (!csrfValido()) {
        $errores[] = 'La página ha caducado. Vuelve a intentarlo.';
    } elseif ($paso === 'solicitar') {
        /* ---------- 1. Pedir el enlace ---------- */
        $email = trim($_POST['email'] ?? '');
        $ultima = $_SESSION['ultima_recuperacion'] ?? 0;

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'Introduce un correo válido';
        } elseif (time() - $ultima < ESPERA_ENTRE_PETICIONES) {
            $errores[] = 'Espera unos segundos antes de pedir otro enlace';
        } else {
            $usuario = consultarUna('SELECT id_usuario, nombre, email FROM usuarios WHERE email = ?', [$email]);

            if ($usuario) {
                $nuevoToken = crearRecuperacion((int) $usuario['id_usuario']);
                if ($nuevoToken !== null) {
                    $enlace = enlaceRecuperacion($nuevoToken);
                    $enviado = enviarCorreoRecuperacion($usuario['email'], $usuario['nombre'], $enlace);
                    if (!$enviado) {
                        error_log('Bench Warriors - no se ha podido enviar el correo de recuperación a ' . $usuario['email']);
                    }
                    if (enlaceEnPantalla()) {
                        $enlaceDev = $enlace;
                    }
                }
            }
            /* Mismo resultado exista o no la cuenta */
            $_SESSION['ultima_recuperacion'] = time();
            $paso = 'enviado';
        }
    } else {
        /* ---------- 2. Guardar la contraseña nueva ---------- */
        $ncontrasena = $_POST['ncontrasena'] ?? '';
        $rncontrasena = $_POST['rncontrasena'] ?? '';

        if (strlen($ncontrasena) < 8) {
            $errores[] = 'La nueva contraseña debe tener al menos 8 caracteres';
        } elseif ($ncontrasena !== $rncontrasena) {
            $errores[] = 'Las contraseñas no coinciden';
        } elseif (password_verify($ncontrasena, $recuperacion['password_hash'])) {
            $errores[] = 'La nueva contraseña no puede ser igual a la anterior';
        }

        if (empty($errores)) {
            if (completarRecuperacion($recuperacion, $ncontrasena)) {
                avisar('Contraseña cambiada. Ya puedes entrar con la nueva.');
                header('Location: login.php');
                exit;
            }
            $paso = 'invalido';
        }
    }
  } catch (mysqli_sql_exception $ex) {
    $errores[] = errorBdRecuperacion($ex);
  }
}

$titulos = [
    'solicitar' => 'RECUPERAR CONTRASEÑA',
    'enviado'   => 'REVISA TU CORREO',
    'nueva'     => 'ELIGE UNA CONTRASEÑA NUEVA',
    'invalido'  => 'ENLACE NO VÁLIDO',
];
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Que el token de la URL no se filtre a otras webs por el Referer -->
    <meta name="referrer" content="no-referrer">
    <title>Bench Warriors - Recuperar contraseña</title>
    <link rel="icon" href="../assets/img/benchie/benchie_saluda.jpeg">
    <script>document.documentElement.classList.add('js');</script>
    <link rel="stylesheet" href="../assets/css/base.css?v=<?= filemtime(__DIR__ . '/../assets/css/base.css') ?>">
    <link rel="stylesheet" href="../assets/css/login.css?v=<?= filemtime(__DIR__ . '/../assets/css/login.css') ?>">
    <link rel="stylesheet" href="../assets/css/componentes.css?v=<?= filemtime(__DIR__ . '/../assets/css/componentes.css') ?>">
    <link rel="stylesheet" href="../assets/css/animaciones.css?v=<?= filemtime(__DIR__ . '/../assets/css/animaciones.css') ?>">
    <script src="../assets/js/app.js?v=<?= filemtime(__DIR__ . '/../assets/js/app.js') ?>" defer></script>
    <script src="../assets/js/formularios.js?v=<?= filemtime(__DIR__ . '/../assets/js/formularios.js') ?>" defer></script>
</head>

<body>

    <div class="login-wrapper">
        <div class="logo-container">
            <img src="../assets/img/benchie/benchie_saluda.jpeg" alt="Bench Warriors Logo" class="logo-img">
        </div>

        <div class="login-card">
            <h1 class="login-title"><?= e($titulos[$paso]) ?></h1>

<?php if ($paso === 'solicitar'): ?>
            <p class="login-texto">Escribe el correo con el que te registraste y te mandaremos un enlace para elegir una contraseña nueva.</p>

            <form method="POST" class="login-form" data-modo="recuperar">
                <?= campoCsrf() ?>
                <div class="input-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" maxlength="150" required autofocus>
                </div>

                <?php if (!empty($errores)): ?>
                    <div class="errores-group" role="alert">
                        <p><?= e($errores[0]) ?></p>
                    </div>
                <?php endif; ?>

                <div class="button-group">
                    <button type="submit" class="btn btn-primary">Enviar enlace</button>
                </div>
            </form>

<?php elseif ($paso === 'enviado'): ?>
            <div class="exito-group" role="status">
                <p>Si hay una cuenta con ese correo, te acabamos de enviar un enlace.</p>
            </div>
            <p class="login-texto">El enlace caduca en <?= RECUPERACION_MINUTOS ?> minutos y solo sirve una vez. Si no lo ves, mira en la carpeta de spam.</p>

            <?php if ($enlaceDev !== null): ?>
                <div class="enlace-dev">
                    <p><strong>Modo local:</strong> como aquí no hay servidor de correo, este es el enlace que se ha enviado:</p>
                    <a href="<?= e($enlaceDev) ?>"><?= e($enlaceDev) ?></a>
                </div>
            <?php endif; ?>

            <a href="resetpass.php" class="forgot-password">¿No te ha llegado? Pedir otro enlace</a>

<?php elseif ($paso === 'nueva'): ?>
            <p class="login-texto">Cuenta: <strong><?= e($recuperacion['email']) ?></strong></p>

            <form method="POST" action="resetpass.php" class="login-form" data-modo="nueva">
                <?= campoCsrf() ?>
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <!-- Para que el gestor de contraseñas sepa de qué cuenta es -->
                <input type="email" value="<?= e($recuperacion['email']) ?>" autocomplete="username" hidden>

                <div class="input-group">
                    <label for="ncontrasena">Nueva contraseña:</label>
                    <input type="password" id="ncontrasena" name="ncontrasena" autocomplete="new-password" minlength="8" required autofocus>
                </div>

                <div class="input-group">
                    <label for="rncontrasena">Repetir nueva contraseña:</label>
                    <input type="password" id="rncontrasena" name="rncontrasena" autocomplete="new-password" required>
                </div>

                <?php if (!empty($errores)): ?>
                    <div class="errores-group" role="alert">
                        <p><?= e($errores[0]) ?></p>
                    </div>
                <?php endif; ?>

                <div class="button-group">
                    <button type="submit" class="btn btn-primary">Guardar contraseña</button>
                </div>
            </form>

<?php else: ?>
            <div class="errores-group" role="alert">
                <p><?= e($errores[0] ?? 'Este enlace ha caducado o ya se ha usado.') ?></p>
            </div>
            <p class="login-texto">Por seguridad, cada enlace dura <?= RECUPERACION_MINUTOS ?> minutos y solo vale una vez. Pide uno nuevo y usa el último que te llegue.</p>

            <div class="button-group">
                <a href="resetpass.php" class="btn btn-primary">Pedir otro enlace</a>
            </div>
<?php endif; ?>

            <a href="login.php" class="volver-login">← Volver al login</a>
        </div>
    </div>

</body>

</html>
