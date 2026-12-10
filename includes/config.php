<?php
/* CONFIGURACIÓN DE LA BASE DE DATOS
   Valores para LLXAMP (MariaDB en el puerto 13306).

   Si en tu ordenador es distinto (por ejemplo XAMPP: puerto 3306,
   usuario root sin contraseña), NO cambies este archivo: crea
   includes/config.local.php con solo lo que cambie, por ejemplo:

       <?php
       return ['puerto' => 3306, 'usuario' => 'root', 'contrasena' => ''];

   config.local.php está en .gitignore, así cada uno tiene el suyo.
*/

$config = [
    'host'       => '127.0.0.1',
    'puerto'     => 13306,
    'usuario'    => 'benchwarriors',
    'contrasena' => 'benchwarriors',
    'bd'         => 'benchwarriors',

    /* ---- "¿Has olvidado tu contraseña?" (includes/recuperacion.php) ----
       url_base: dirección pública de la app, para el enlace del correo
                 (p. ej. 'https://benchwarriors.es'). Si es null se usa la
                 del navegador, que vale en local pero NO en un servidor real.
       enlace_en_pantalla: enseña el enlace en la propia página además de
                 mandarlo por correo, para probar sin servidor de correo.
                 null = solo si entras desde el mismo ordenador (localhost). */
    'url_base'           => null,
    'correo_remitente'   => 'no-responder@benchwarriors.test',
    'enlace_en_pantalla' => null,
];

if (is_file(__DIR__ . '/config.local.php')) {
    $config = array_merge($config, require __DIR__ . '/config.local.php');
}

return $config;
