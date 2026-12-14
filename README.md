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
| `04_revision_rutas.sql` | Opcional: añade la revisión de rutas a una BD ya creada (sin borrar datos; las rutas que había quedan aprobadas). |

Con LLXAMP (MariaDB en el puerto 13306):

```bash
cd database
for f in 00_usuario_app.sql 01_esquema.sql 02_datos_prueba.sql; do ~/llxamp/scripts/llxamp-mysql < $f; done
```

O desde phpMyAdmin → Importar, uno detrás de otro. Para dejar los datos como al principio
basta con volver a ejecutar `01` y `02`.

- Todos los usuarios de prueba tienen la contraseña **`bench1234`**.
- `admin` / `bench1234` es administrador: puede revisar las recetas y rutas pendientes.
- Se puede entrar con el nombre de usuario o con el email (p. ej. `deniiiss.utl` / `bench1234`).
  Sin sesión, todas las vistas mandan al login; `vistas/logout.php` (enlace en el perfil) la cierra.
- Si tu MySQL tiene otro puerto/usuario (XAMPP: 3306, `root` sin contraseña), crea
  `includes/config.local.php` con lo que cambie (no se sube a git):

  ```php
  <?php
  return ['puerto' => 3306, 'usuario' => 'root', 'contrasena' => ''];
  ```

## Recetas y rutas de usuario, y revisión

Cualquier usuario puede subir recetas desde **Recetas → + Subir receta** y rutas desde **Rutas → + Subir ruta**.
Antes de salir en el feed pasan dos filtros:

1. **Revisión automática** (`includes/recetas.php` y `includes/rutas.php`, con las funciones comunes en
   `includes/validacion.php`): si falla, ni se guarda y se explica qué corregir.

   Recetas:
   - Longitudes mínimas/máximas, 2–30 ingredientes con cantidad, 1–20 pasos.
   - Las kcal tienen que cuadrar con los macros (proteínas×4 + carbohidratos×4 + grasas×9, margen del 20 %).

   Rutas:
   - Título, descripción y localidad con longitudes mínimas/máximas; distancia entre 0,5 y 100 km.
   - El enlace tiene que ser de Google Maps (`https://www.google.com/maps…`, `https://maps.app.goo.gl/…`).

   Las dos:
   - Sin enlaces en los textos, sin todo en mayúsculas, sin "aaaaa" y sin palabras de la lista `PALABRAS_PROHIBIDAS`.
   - Imagen opcional: JPG/PNG/WEBP real, máx. 2 MB y mín. 400×250. Se vuelve a guardar como JPEG con GD
     (sin metadatos) y con nombre aleatorio en `uploads/recetas/` o `uploads/rutas/` (no se sube a git).
   - Máximo 3 en revisión a la vez por usuario y sin títulos repetidos.
2. **Revisión de un admin** (`vistas/revision.php`, con pestañas Recetas / Rutas): entran como `pendiente`.
   Al aprobarlas salen las primeras del feed y el autor gana puntos de ranking (50 por receta, 30 por ruta);
   al rechazarlas hay que escribir el motivo, que el autor ve en "Tus envíos". Lo que sube un admin se publica
   directamente.

### Rutinas

Desde **Rutinas → + Añadir rutina** se crea una rutina con nombre y de 1 a 12 ejercicios (series, repeticiones
o segundos, y descanso). Se añade al final como un día nuevo. Las rutinas son personales, así que no pasan por
un admin, solo por la revisión automática (`includes/rutinas.php`). Máximo 10 rutinas por usuario.

> Si ya tenías la BD creada, ejecuta `04_revision_rutas.sql` (o vuelve a ejecutar `01` y `02`).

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
│   ├── revision.php       → solo admins: aprobar o rechazar recetas y rutas pendientes
│   ├── rutas.php
│   ├── nueva-ruta.php     → formulario para subir una ruta (queda en revisión)
│   ├── rutinas.php        → rutinas por día + ranking
│   ├── nueva-rutina.php   → formulario para añadir una rutina (se guarda ya)
│   └── perfil.php
├── includes/              → piezas compartidas
│   ├── head.php           → <head> común (recibe $titulo, $estilos, $scripts, $paginaActiva)
│   ├── footer.php         → barra de navegación inferior (marca el icono activo)
│   ├── boton-inicio.php   → icono de la casa arriba a la derecha
│   ├── funciones.php      → e() para escapar HTML, iconos de ejercicios
│   ├── config.php         → datos de conexión (y config.local.php opcional)
│   ├── sesion.php         → sesión, login obligatorio, token CSRF y avisos tras redirigir
│   ├── recuperacion.php   → tokens de recuperación de contraseña y correo con el enlace
│   ├── validacion.php     → revisión automática común: textos, spam, números, filas, imagen subida
│   ├── recetas.php        → revisión automática de recetas
│   ├── rutas.php          → revisión automática de rutas (enlace de Google Maps)
│   ├── rutinas.php        → revisión automática de rutinas
│   ├── conexion.php       → bd(), consultar(), consultarUna(), ejecutar() con mysqli
│   └── datos.php          → consultas que rellenan las variables de las vistas
└── assets/
    ├── css/
    │   ├── base.css       → fuente, colores del Figma y reseteo (todas las páginas)
    │   ├── animaciones.css → entrada de página, hover
    │   ├── componentes.css → modal, toasts, casillas, cronómetro… (los crea el JS)
    │   ├── app.css        → tarjeta, títulos, botones, publicaciones (vistas con footer)
    │   ├── footer.css
    │   ├── login.css      → login, registro y recuperar contraseña
    │   ├── inicio.css
    │   ├── receta.css
    │   ├── subir.css      → formularios de subir receta/ruta/rutina, revisión, estados y avisos
    │   ├── rutinas.css
    │   └── perfil.css
    ├── js/
    │   ├── app.js         → común: abrirModal(), mostrarAviso(), guardar(), leer(), contadores
    │   ├── formularios.js → login/registro/contraseña: validación en vivo, ver contraseña, fuerza
    │   ├── inicio.js      → "Otro consejo" de Benchie
    │   ├── receta.js      → raciones que recalculan cantidades, tachar ingredientes y pasos
    │   ├── rutinas.js     → Iniciar (cronómetro, progreso, descanso) y Editar ejercicios
    │   ├── subir.js       → formularios de subir: filas que se añaden/quitan, foto, contador, kcal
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

Todo es JS puro, sin librerías. `app.js` se carga en todas las páginas y deja estas funciones:

- `mostrarAviso('Mensaje')` / `mostrarAviso('Error', 'error')` → aviso flotante.
- `abrirModal('Título', '<p>HTML</p>')` → ventana modal; devuelve el `<dialog>` (`modal.close()` la cierra).
- `guardar(clave, valor)` / `leer(clave)` → `localStorage` con prefijo `bw_`.

Las rutinas editadas con EDITAR, el último entrenamiento y el perfil se guardan en el navegador.
Si el JS falla, la página se ve igualmente.

## Pendiente

- Pasar lo guardado en `localStorage` (rutinas, entrenamientos, perfil) a la base de datos.
