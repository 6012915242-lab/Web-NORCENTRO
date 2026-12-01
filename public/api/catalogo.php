<?php

declare(strict_types=1);

use App\AccesoDatos\MotoDAO;
use App\Configuracion\BaseDatos;

require_once dirname(__DIR__, 2) . '/autoload.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido.']);
    exit;
}

$busqueda = $_GET['buscar'] ?? '';
if (!is_string($busqueda) || mb_strlen($busqueda) > 100) {
    http_response_code(400);
    echo json_encode(['error' => 'La búsqueda debe tener como máximo 100 caracteres.']);
    exit;
}

try {
    $motos = (new MotoDAO(BaseDatos::conectar()))->listar(trim($busqueda));
    $resultados = array_map(static function (array $moto): array {
        return [
            'id' => (int) $moto['id'],
            'marca' => (string) $moto['marca'],
            'modelo' => (string) $moto['modelo'],
            'cilindrada' => (int) $moto['cilindrada'],
            'disponibles' => (int) $moto['disponibles'],
        ];
    }, $motos);

    echo json_encode(['datos' => $resultados], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    error_log('Error al consultar el catálogo: ' . $error->getMessage());
    http_response_code(503);
    echo json_encode(['error' => 'No se pudo consultar el catálogo. Inténtalo nuevamente.']);
}
