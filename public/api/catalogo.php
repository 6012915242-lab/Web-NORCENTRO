<?php

declare(strict_types=1);

use App\AccesoDatos\MotoDAO;
use App\AccesoDatos\OfertaDAO;
use App\Configuracion\BaseDatos;
use App\Controladores\CatalogoApiControlador;
use App\Middlewares\ApiMiddleware;

require_once dirname(__DIR__, 2) . '/autoload.php';

ApiMiddleware::iniciar();
ApiMiddleware::exigirMetodo(['GET']);

ApiMiddleware::limitarPeticiones('catalogo', 120, 60);

$busqueda = $_GET['buscar'] ?? '';
if (!is_string($busqueda) || mb_strlen($busqueda) > 100) {
    ApiMiddleware::responder(400, ['error' => 'La búsqueda debe tener como máximo 100 caracteres.']);
}

try {
    $conexion = BaseDatos::conectar();
    $motos = new MotoDAO($conexion);
    $ofertas = new OfertaDAO($conexion);
    (new CatalogoApiControlador($motos, $ofertas))->buscar(trim($busqueda));
} catch (Throwable $error) {
    error_log('Error al consultar el catálogo: '.get_class($error));
    ApiMiddleware::responder(503, ['error' => 'No se pudo consultar el catálogo. Inténtalo nuevamente.']);
}
