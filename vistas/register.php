<?php
require_once __DIR__ . '/../includes/sesion.php';
require_once __DIR__ . '/../includes/conexion.php';

/* Si ya hay sesión, directo al inicio */
if (idUsuarioSesion() !== null) {
    header("Location: main.php");
    exit;
}

$usuario = "";
$email = "";
$errores = [];
$exito = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $usuario = trim($_POST["usuario"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $contrasena = $_POST["contrasena"] ?? "";
    $ncontrasena = $_POST["ncontrasena"] ?? "";

    /* Mismas reglas que en formularios.js (el JS se puede saltar, el servidor no) */
    if (!preg_match('/^[A-Za-z0-9._]{3,30}$/', $usuario)) {
        $errores[] = "El usuario debe tener entre 3 y 30 caracteres: letras, números, punto o guion bajo";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $errores[] = "Correo no válido";
    }
    if (strlen($contrasena) < 8) {
        $errores[] = "La contraseña debe tener al menos 8 caracteres";
    }
    if ($contrasena !== $ncontrasena) {
        $errores[] = "Las contraseñas no coinciden";
    }

    /* Que el usuario y el email no estén ya cogidos */
    if (empty($errores)) {
        if (consultarValor("SELECT COUNT(*) FROM usuarios WHERE nombre_usuario = ?", [$usuario]) > 0) {
            $errores[] = "Ese nombre de usuario ya está en uso";
        } elseif (consultarValor("SELECT COUNT(*) FROM usuarios WHERE email = ?", [$email]) > 0) {
            $errores[] = "Ya hay una cuenta con ese correo";
        }
    }

    if (empty($errores)) {
        try {
            /* 'nombre' es obligatorio en la tabla y el formulario no lo pide:
               de momento se guarda el nombre de usuario (se podrá cambiar en el perfil) */
            ejecutar(
                "INSERT INTO usuarios (nombre_usuario, nombre, email, password_hash) VALUES (?, ?, ?, ?)",
                [$usuario, $usuario, $email, password_hash($contrasena, PASSWORD_DEFAULT)]
            );
            iniciarSesion(bd()->insert_id);
            header("Location: main.php");
            exit;
        } catch (mysqli_sql_exception $ex) {
            /* 1062 = clave duplicada (alguien se ha registrado con lo mismo justo a la vez) */
            if ($ex->getCode() !== 1062) {
                throw $ex;
            }
            $errores[] = "Ese usuario o correo ya está en uso";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bench Warriors - Register</title>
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
            <h1 class="login-title">BIENVENID@ A BENCH WARRIORS</h1>
            
            <form method="POST" class="login-form">
                <div class="input-group">
                    <label for="usuario">Usuario:</label>
                    <input type="text" id="usuario" name="usuario" value="<?= htmlspecialchars($usuario) ?>" required>
                </div>

                <div class="input-group">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required>
                </div>

                <div class="input-group">
                    <label for="contrasena">Contraseña:</label>
                    <input type="password" id="contrasena" name="contrasena" autocomplete="new-password" required>
                </div>

                <div class="input-group">
                    <label for="ncontrasena">Repetir contraseña:</label>
                    <input type="password" id="ncontrasena" name="ncontrasena" autocomplete="new-password" required>
                </div>

                <?php if (!empty($errores)): ?>
                    <div class="errores-group">
                        <p><?= htmlspecialchars($errores[0]) ?></p>
                    </div>
        
                <?php endif; ?>

                <?php if ($exito !== ""): ?>
                    <div class="exito-group" role="status">
                        <p><?= htmlspecialchars($exito) ?></p>
                    </div>
                <?php endif; ?>

                <div class="button-group">
                    <button type="submit" class="btn btn-primary">Ingresar</button>
                    <a href="login.php" class="btn btn-secondary">Login</a>
                </div>
            </form>
        </div>
    </div>

</body>
</html>