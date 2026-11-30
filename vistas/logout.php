<?php
/* Cierra la sesión y vuelve al login */
require_once __DIR__ . '/../includes/sesion.php';

cerrarSesion();
header('Location: login.php');
exit;
