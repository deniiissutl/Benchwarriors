# Benchwarriors
El Proyecto Intermodular de dos estudiantes de Desarrollo de Aplicaciones Web.

App web de gimnasio: recetas fit, rutas de running, rutinas de entrenamiento con ranking entre amigos y perfil de usuario. Hecha en PHP + HTML + CSS a partir del diseño de Figma.

## Cómo arrancarla

Con PHP instalado, desde la raíz del proyecto:

```bash
php -S localhost:8000
```

y abre <http://localhost:8000> (redirige al login). También funciona dentro de `htdocs` de XAMPP.

## Base de datos

MariaDB/MySQL. Los scripts están en `database/` y se ejecutan en orden:

| Script | Qué hace |
|---|---|
| `00_usuario_app.sql` | Crea el usuario `benchwarriors` / `benchwarriors` que usa la app (una sola vez, como root). |
| `01_esquema.sql` | **Borra** y vuelve a crear la BD `benchwarriors` con todas las tablas. |
| `02_datos_prueba.sql` | Mete usuarios, recetas, rutas, rutinas, entrenamientos… para probar. |
| `03_recuperar_contrasena.sql` | Opcional: añade solo la tabla de recuperar contraseña a una BD ya creada (sin borrar datos). |

Con LLXAMP (MariaDB en el puerto 13306):

```bash
cd database
for f in 00_usuario_app.sql 01_esquema.sql 02_datos_prueba.sql; do ~/llxamp/scripts/llxamp-mysql < $f; done
```

O desde phpMyAdmin → Importar, uno detrás de otro. Para dejar los datos como al principio
basta con volver a ejecutar `01` y `02`.

- Todos los usuarios de prueba tienen la contraseña **`bench1234`**.
- `admin` / `bench1234` es administrador: puede revisar las recetas pendientes.
- Se puede entrar con el nombre de usuario o con el email (p. ej. `deniiiss.utl` / `bench1234`).
  Sin sesión, todas las vistas mandan al login; `vistas/logout.php` (enlace en el perfil) la cierra.
- Si tu MySQL tiene otro puerto/usuario (XAMPP: 3306, `root` sin contraseña), crea
  `includes/config.local.php` con lo que cambie (no se sube a git):

  ```php
  <?php
  return ['puerto' => 3306, 'usuario' => 'root', 'contrasena' => ''];
  ```

## Recetas de usuario y revisión

Cualquier usuario puede subir recetas desde **Recetas → + Subir receta**. Antes de salir en el feed pasan dos filtros:

1. **Revisión automática** (`includes/recetas.php`): si falla, la receta ni se guarda y se explica qué corregir.
   - Longitudes mínimas/máximas, 2–30 ingredientes con cantidad, 1–20 pasos.
   - Las kcal tienen que cuadrar con los macros (proteínas×4 + carbohidratos×4 + grasas×9, margen del 20 %).
   - Sin enlaces, sin todo en mayúsculas, sin "aaaaa" y sin palabras de la lista `RECETA_PALABRAS_PROHIBIDAS`.
   - Imagen opcional: JPG/PNG/WEBP real, máx. 2 MB y mín. 400×250. Se vuelve a guardar como JPEG con GD
     (sin metadatos) y con nombre aleatorio en `uploads/recetas/` (no se sube a git).
   - Máximo 3 recetas en revisión a la vez por usuario y sin títulos repetidos.
2. **Revisión de un admin** (`vistas/revision.php`): la receta entra como `pendiente`. Al aprobarla sale la
   primera del feed y el autor gana 50 puntos de ranking; al rechazarla hay que escribir el motivo, que el autor
   ve en "Tus envíos". Las recetas que sube un admin se publican directamente.

> Si ya tenías la BD creada, vuelve a ejecutar `01_esquema.sql` y `02_datos_prueba.sql` (la tabla `recetas` tiene columnas nuevas).

## ¿Has olvidado tu contraseña?

Desde el login, **¿Has olvidado tu contraseña?** lleva a `vistas/resetpass.php`:

1. Se escribe el correo. Exista o no la cuenta, la respuesta es la misma (no se revela quién está registrado).
   Si existe, se crea un enlace `resetpass.php?token=…` que **caduca en 30 minutos y solo vale una vez**,
   y se manda por correo con `mail()`.
2. Al abrir el enlace se elige la contraseña nueva (mín. 8 caracteres, distinta de la anterior) y se vuelve
   al login con el aviso "Contraseña cambiada".

Seguridad: en la BD (`recuperaciones_contrasena`) solo se guarda el SHA-256 del token; pedir un enlace
anula los anteriores; máx. 3 enlaces por cuenta y hora y 30 s entre peticiones; CSRF en los dos formularios;
al cambiar la contraseña se anulan todos los enlaces de esa cuenta.

**En local no hay servidor de correo**, así que si entras desde `localhost` el enlace también sale en la
propia página ("Modo local"). En un servidor real, pon en `includes/config.local.php`:

```php
return [
    'url_base'           => 'https://tu-dominio.es',   // para que el enlace del correo apunte bien
    'correo_remitente'   => 'no-responder@tu-dominio.es',
    'enlace_en_pantalla' => false,
];
```

> Si ya tenías la BD creada, ejecuta `03_recuperar_contrasena.sql` (o vuelve a ejecutar `01` y `02`).

## Estructura

```
Benchwarriors/
├── index.php              → redirige a vistas/login.php
├── database/              → scripts SQL (usuario, esquema y datos de prueba)
├── vistas/                → una página por pantalla
│   ├── login.php          → entra con usuario o email
│   ├── register.php       → crea la cuenta en `usuarios` y entra
│   ├── logout.php         → cierra la sesión
│   ├── resetpass.php      → ¿Has olvidado tu contraseña? (pedir enlace y elegir una nueva)
│   ├── main.php           → inicio (consejo de Benchie, últimas comidas y entrenamientos)
│   ├── recetas.php
│   ├── receta.php         → detalle de una receta (receta.php?id=...), al pulsar "Ver más"
│   ├── nueva-receta.php   → formulario para subir una receta (queda en revisión)
│   ├── revision.php       → solo admins: aprobar o rechazar las recetas pendientes
│   ├── rutas.php
│   ├── rutinas.php        → rutinas por día + ranking
│   └── perfil.php
├── includes/              → piezas compartidas
│   ├── head.php           → <head> común (recibe $titulo, $estilos, $scripts, $paginaActiva)
│   ├── footer.php         → barra de navegación inferior (marca el icono activo)
│   ├── boton-inicio.php   → icono de la casa arriba a la derecha
│   ├── funciones.php      → e() para escapar HTML, iconos de ejercicios
│   ├── config.php         → datos de conexión (y config.local.php opcional)
│   ├── sesion.php         → sesión, login obligatorio, token CSRF y avisos tras redirigir
│   ├── recuperacion.php   → tokens de recuperación de contraseña y correo con el enlace
│   ├── recetas.php        → revisión automática de recetas e imagen subida
│   ├── conexion.php       → bd(), consultar(), consultarUna(), ejecutar() con mysqli
│   └── datos.php          → consultas que rellenan las variables de las vistas
└── assets/
    ├── css/
    │   ├── base.css       → fuente, colores del Figma y reseteo (todas las páginas)
    │   ├── animaciones.css → entrada/salida de página, aparición al hacer scroll, hover
    │   ├── componentes.css → modal, toasts, casillas, cronómetro… (los crea el JS)
    │   ├── app.css        → tarjeta, títulos, botones, publicaciones (vistas con footer)
    │   ├── footer.css
    │   ├── login.css      → login, registro y recuperar contraseña
    │   ├── inicio.css
│   ├── receta.css
    │   ├── rutinas.css
    │   └── perfil.css
    ├── js/
    │   ├── app.js         → común: transiciones, animaciones, BW.modal(), BW.toast(), BW.guardar()
    │   ├── formularios.js → login/registro/contraseña: validación en vivo, ver contraseña, fuerza
    │   ├── inicio.js      → "Otro consejo" de Benchie
    │   ├── receta.js      → raciones que recalculan cantidades, tachar ingredientes y pasos
    │   ├── rutinas.js     → Iniciar (cronómetro, progreso, descanso) y Editar ejercicios
    │   └── perfil.js      → Editar perfil: foto con vista previa y descripción
    ├── fonts/             → Instrument Sans (la fuente del diseño)
    └── img/
        ├── benchie/
        ├── iconos/
        ├── recetas/
        └── rutas/
```

## Cómo añadir una vista nueva

```php
<?php
require_once __DIR__ . '/../includes/datos.php';

$titulo = 'Mi vista';
$estilos = ['mi-vista'];      // assets/css/mi-vista.css (o [] si no hace falta)
$scripts = ['mi-vista'];      // assets/js/mi-vista.js (opcional)
$paginaActiva = 'recetas';    // icono del footer marcado: recetas | rutas | rutinas | perfil | ''

require __DIR__ . '/../includes/head.php';
?>
    <main class="tarjeta">
        <?php require __DIR__ . '/../includes/boton-inicio.php'; ?>
        <h1 class="titulo-pagina">Título:</h1>
        ...
    </main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
```

## JavaScript

Todo es JS puro, sin librerías. `app.js` se carga en todas las páginas y deja disponible el objeto `BW`:

- `BW.toast('Mensaje')` / `BW.toast('Error', 'error')` → aviso flotante.
- `BW.modal('Título', (cuerpo, modal) => { ... })` → ventana modal; `modal.cerrar()`.
- `BW.guardar(clave, valor)` / `BW.leer(clave)` → `localStorage` con prefijo `bw_`.

Mientras no haya base de datos, las rutinas editadas, el último entrenamiento y el perfil
se guardan en el navegador. Las animaciones respetan la opción del sistema "reducir movimiento"
y, si el JS falla, la página se ve igualmente.

## Pendiente

- Pasar lo guardado en `localStorage` (rutinas, entrenamientos, perfil) a la base de datos.
