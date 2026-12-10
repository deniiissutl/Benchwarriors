<?php
require_once __DIR__ . '/../includes/sesion.php';
require_once __DIR__ . '/../includes/conexion.php';

/* Si ya hay sesión, directo al inicio */
if (idUsuarioSesion() !== null) {
    header("Location: main.php");
    exit;
}

$usuario = "";
$errores = [];
$aviso = tomarAviso();   // p. ej. "Contraseña cambiada" al volver de resetpass.php

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $usuario = trim($_POST["usuario"] ?? "");
    $contrasena = $_POST["contrasena"] ?? "";

    if ($usuario === "" || $contrasena === "") {
        $errores[] = "Escribe tu usuario y tu contraseña";
    } else {
        /* Se puede entrar con el nombre de usuario o con el email */
        $fila = consultarUna(
            "SELECT id_usuario, password_hash FROM usuarios WHERE nombre_usuario = ? OR email = ?",
            [$usuario, $usuario]
        );

        /* El mismo mensaje en los dos casos, para no revelar qué usuarios existen */
        if (!$fila || !password_verify($contrasena, $fila["password_hash"])) {
            $errores[] = "Usuario o contraseña incorrectos";
        }
    }

    if (empty($errores)) {
        iniciarSesion($fila["id_usuario"]);
        header("Location: main.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bench Warriors - Login</title>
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
                    <label for="contrasena">Contraseña:</label>
                    <input type="password" id="contrasena" name="contrasena" autocomplete="current-password" required>
                </div>

                <?php if ($aviso && empty($errores)): ?>
                    <div class="exito-group" role="status">
                        <p><?= htmlspecialchars($aviso['texto']) ?></p>
                    </div>
                <?php endif; ?>

                <?php if (!empty($errores)): ?>
                    <div class="errores-group" role="alert">
                        <p><?= htmlspecialchars($errores[0]) ?></p>
                    </div>
                <?php endif; ?>

                <a href="resetpass.php" class="forgot-password">¿Has olvidado tu contraseña?</a>

                <div class="button-group">
                    <button type="submit" class="btn btn-primary">Ingresar</button>
                    <a href="register.php" class="btn btn-secondary">Registro</a>
                </div>
            </form>
        </div>
    </div>

</body>
</html>