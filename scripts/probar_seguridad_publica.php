<?php

declare(strict_types=1);

/** Comprueba accesos anónimos y CSRF sin crear ni modificar registros. */
$base = rtrim($argv[1] ?? 'http://localhost/norcentro_web/public', '/');

function solicitar(string $url, string $metodo = 'GET', string $contenido = '', string $extra = ''): array
{
    $contexto = stream_context_create([
        'http' => [
            'method' => $metodo,
            'ignore_errors' => true,
            'follow_location' => 0,
            'timeout' => 10,
            'header' => "Content-Type: application/json\r\nAccept: application/json\r\n".$extra,
            'content' => $contenido,
        ],
    ]);
    $cuerpo = @file_get_contents($url, false, $contexto);
    $cabeceras = $http_response_header ?? [];
    $estados = array_values(array_filter($cabeceras, static fn (string $linea): bool => str_starts_with($linea, 'HTTP/')));
    preg_match('/\s(\d{3})\s/', end($estados) ?: '', $coincidencias);
    return [(int) ($coincidencias[1] ?? 0), $cuerpo ?: '', $cabeceras];
}

$errores = 0;
foreach (['clientes', 'ventas', 'creditos', 'inventario', 'motos'] as $pagina) {
    [$estado, , $cabeceras] = solicitar($base . '/index.php?page=' . $pagina);
    $correcto = $estado === 302 && (bool) preg_grep('/^Location:.*page=login/i', $cabeceras);
    echo ($correcto ? 'OK' : 'ERROR') . " - $pagina exige sesión\n";
    $errores += $correcto ? 0 : 1;
}

foreach (['pedidos.php', 'consulta-dni.php', 'asistente.php'] as $api) {
    [$estado] = solicitar($base . '/api/' . $api, 'POST', '{}', "X-Requested-With: XMLHttpRequest\r\n");
    $esperado = $api === 'consulta-dni.php' ? 401 : 403;
    $correcto = $estado === $esperado;
    echo ($correcto ? 'OK' : 'ERROR') . " - $api rechaza solicitud sin autorización o CSRF (HTTP $estado)\n";
    $errores += $correcto ? 0 : 1;
}

foreach (['catalogo.php', 'consulta-dni.php', 'asistente.php', 'mercado-pago-webhook.php'] as $api) {
    [$estado, , $cabeceras] = solicitar($base.'/api/'.$api, 'PUT');
    $correcto = $estado === 405 && (bool) preg_grep('/^Allow:/i', $cabeceras);
    echo ($correcto ? 'OK' : 'ERROR')." - $api rechaza método no permitido (HTTP $estado)\n";
    $errores += $correcto ? 0 : 1;
}

// Abrir la API directamente (sin la cabecera del fetch del sitio) debe rechazarse.
[$estado] = solicitar($base.'/api/catalogo.php?buscar=yamaha');
$correcto = $estado === 403;
echo ($correcto ? 'OK' : 'ERROR')." - catalogo.php rechaza acceso directo (HTTP $estado)\n";
$errores += $correcto ? 0 : 1;

$ajax = "X-Requested-With: XMLHttpRequest\r\n";
[$estado] = solicitar($base.'/api/catalogo.php?buscar=', 'GET', '', $ajax);
$correcto = $estado === 400;
echo ($correcto ? 'OK' : 'ERROR')." - catalogo.php exige término de búsqueda (HTTP $estado)\n";
$errores += $correcto ? 0 : 1;

// Las cabeceras del navegador se pueden imitar: no deben sustituir sesión, permiso ni CSRF.
$cabecerasFalsas = "X-Requested-With: XMLHttpRequest\r\n"
    . "Origin: ".parse_url($base, PHP_URL_SCHEME).'://'.parse_url($base, PHP_URL_HOST).(parse_url($base, PHP_URL_PORT) ? ':'.parse_url($base, PHP_URL_PORT) : '')."\r\n"
    . "Sec-Fetch-Site: same-origin\r\n"
    . "Sec-Fetch-Mode: cors\r\n";
[$estado] = solicitar($base.'/api/consulta-dni.php', 'POST', 'dni=12345678&_csrf=falso', $cabecerasFalsas);
$correcto = $estado === 401;
echo ($correcto ? 'OK' : 'ERROR')." - cabeceras falsificadas no autorizan consulta DNI (HTTP $estado)\n";
$errores += $correcto ? 0 : 1;

[$estado] = solicitar($base.'/api/pedidos.php?request_id=00000000-0000-4000-8000-000000000000', 'GET', '', $ajax);
$correcto = $estado === 404;
echo ($correcto ? 'OK' : 'ERROR')." - pedido ajeno no se expone por identificador (HTTP $estado)\n";
$errores += $correcto ? 0 : 1;

[$estado] = solicitar($base.'/api/mercado-pago-webhook.php?data_id=seguridad-prueba', 'POST', '{}', "X-Request-Id: prueba\r\nX-Signature: ts=1,v1=incorrecta\r\n");
$correcto = $estado === 401;
echo ($correcto ? 'OK' : 'ERROR')." - webhook rechaza firma inválida (HTTP $estado)\n";
$errores += $correcto ? 0 : 1;

[$estado, , $cabeceras] = solicitar($base.'/api/catalogo.php?buscar=yamaha', 'GET', '', $ajax);
foreach (['X-Content-Type-Options: nosniff', 'X-Frame-Options: DENY', 'Cache-Control: no-store'] as $cabecera) {
    $correcto = $estado === 200 && in_array(strtolower($cabecera), array_map('strtolower', $cabeceras), true);
    echo ($correcto ? 'OK' : 'ERROR')." - cabecera $cabecera\n";
    $errores += $correcto ? 0 : 1;
}

$csp = implode('; ', array_filter($cabeceras, static fn (string $linea): bool => str_starts_with(strtolower($linea), 'content-security-policy:')));
foreach ([
    "default-src 'self'",
    "script-src 'self'",
    "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
    "img-src 'self' data:",
    "connect-src 'self'",
    'frame-src https://maps.google.com https://www.google.com',
] as $directiva) {
    $correcto = $estado === 200 && str_contains($csp, $directiva);
    echo ($correcto ? 'OK' : 'ERROR')." - CSP incluye $directiva\n";
    $errores += $correcto ? 0 : 1;
}

exit($errores === 0 ? 0 : 1);
