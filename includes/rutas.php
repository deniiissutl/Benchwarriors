<?php
/* RUTAS DE USUARIO: revisión automática
   Igual que las recetas, una ruta pasa dos filtros antes de salir:
     1. Revisión automática (este archivo). Si falla, ni se guarda.
     2. Revisión de un admin (vistas/revision.php?tipo=rutas).
*/

const RUTA_MAX_PENDIENTES = 3;            // rutas en revisión a la vez por usuario
const RUTA_PUNTOS_APROBADA = 30;          // puntos de ranking al aprobar una ruta

require_once __DIR__ . '/validacion.php';

/* El enlace tiene que ser de Google Maps (https), nada de webs raras */
function urlMapsValida(string $url): bool
{
    $partes = parse_url($url);
    if (!$partes || ($partes['scheme'] ?? '') !== 'https' || isset($partes['user']) || isset($partes['port'])) {
        return false;
    }
    $host = strtolower($partes['host'] ?? '');
    $ruta = $partes['path'] ?? '';

    if ($host === 'maps.app.goo.gl' || preg_match('/^maps\.google\.[a-z]{2,3}(\.[a-z]{2})?$/', $host)) {
        return true;
    }
    if ($host === 'goo.gl' && str_starts_with($ruta, '/maps')) {
        return true;
    }
    return preg_match('/^(www\.)?google\.[a-z]{2,3}(\.[a-z]{2})?$/', $host) && str_starts_with($ruta, '/maps');
}

/* Devuelve [$datos, $errores], igual que revisarReceta() */
function revisarRuta(array $post): array
{
    $errores = [];

    $d = [
        'titulo'      => limpiarLinea($post['titulo'] ?? ''),
        'descripcion' => limpiarTexto($post['descripcion'] ?? ''),
        'localidad'   => limpiarLinea($post['localidad'] ?? ''),
        'distancia'   => limpiarLinea($post['distancia'] ?? ''),
        'url_maps'    => trim((string) ($post['url_maps'] ?? '')),
    ];

    if ($error = revisarTexto($d['titulo'], 'El título', 5, 100)) {
        $errores['titulo'] = $error;
    }
    if ($error = revisarTexto($d['descripcion'], 'La descripción', 30, 600)) {
        $errores['descripcion'] = $error;
    }
    if ($error = revisarTexto($d['localidad'], 'La localidad', 2, 100)) {
        $errores['localidad'] = $error;
    }

    /* Distancia en km: vale "8,5" o "8.5", entre 0,5 y 100 */
    $km = filter_var(str_replace(',', '.', $d['distancia']), FILTER_VALIDATE_FLOAT);
    if ($km === false || $km < 0.5 || $km > 100) {
        $errores['distancia'] = 'La distancia debe estar entre 0,5 y 100 km';
    } else {
        $d['distancia'] = round($km, 2);
    }

    if ($d['url_maps'] === '' || largo($d['url_maps']) > 500 || !urlMapsValida($d['url_maps'])) {
        $errores['url_maps'] = 'Pega el enlace de la ruta en Google Maps (empieza por https://www.google.com/maps o https://maps.app.goo.gl)';
    }

    return [$d, $errores];
}
