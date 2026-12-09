<?php

declare(strict_types=1);

/** Comprueba la API del catálogo sin modificar datos. Ejecutar con PHP desde la consola. */
$base = $argv[1] ?? 'http://localhost/norcentro_web/public/api/catalogo.php';

function solicitar(string $url, string $metodo = 'GET'): array
{
    $contexto = stream_context_create([
        'http' => [
            'method' => $metodo,
            'ignore_errors' => true,
            'timeout' => 10,
            'header' => "Accept: application/json\r\nX-Requested-With: XMLHttpRequest\r\n",
        ],
    ]);
    $cuerpo = @file_get_contents($url, false, $contexto);
    $cabeceras = $http_response_header ?? [];
    preg_match('/\s(\d{3})\s/', $cabeceras[0] ?? '', $coincidencias);

    return [(int) ($coincidencias[1] ?? 0), json_decode($cuerpo ?: '', true)];
}

$pruebas = [
    ['Búsqueda válida', $base . '?buscar=Pulsar', 'GET', 200],
    ['Búsqueda demasiado larga', $base . '?buscar=' . str_repeat('a', 101), 'GET', 400],
    ['Parámetro inválido', $base . '?buscar%5B%5D=x', 'GET', 400],
    ['Método no permitido', $base, 'POST', 405],
];

$errores = 0;
foreach ($pruebas as [$nombre, $url, $metodo, $esperado]) {
    [$estado, $datos] = solicitar($url, $metodo);
    $correcto = $estado === $esperado && is_array($datos);
    if ($esperado === 200) {
        $correcto = $correcto && isset($datos['datos']) && is_array($datos['datos']);
        foreach ($datos['datos'] ?? [] as $moto) {
            $correcto = $correcto
                && is_int($moto['id'] ?? null)
                && is_string($moto['marca'] ?? null)
                && is_string($moto['modelo'] ?? null)
                && is_string($moto['imagen'] ?? null)
                && is_array($moto['colores'] ?? null)
                && is_numeric($moto['precio'] ?? null)
                && is_int($moto['disponibles'] ?? null);
        }
    }
    echo ($correcto ? 'OK' : 'ERROR') . " - $nombre (HTTP $estado)\n";
    $errores += $correcto ? 0 : 1;
}

exit($errores === 0 ? 0 : 1);
