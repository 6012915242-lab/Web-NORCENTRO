<?php

declare(strict_types=1);

use App\AccesoDatos\MotoDAO;
use App\AccesoDatos\OfertaDAO;
use App\Configuracion\BaseDatos;
use App\Middlewares\ApiMiddleware;
use App\Servicios\AsistenteServicio;

require_once dirname(__DIR__, 2).'/autoload.php';

ApiMiddleware::iniciar();
ApiMiddleware::exigirMetodo(['POST']);
$datos = json_decode((string) file_get_contents('php://input'), true);
if (! is_array($datos) || json_last_error() !== JSON_ERROR_NONE) {
    ApiMiddleware::error(400, 'La solicitud debe contener JSON válido.');
}
ApiMiddleware::validarCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null, 'La sesión venció. Recarga la página.');
$mensaje = $datos['mensaje'] ?? null;
if (! is_string($mensaje) || trim($mensaje) === '' || mb_strlen($mensaje) > 500) {
    ApiMiddleware::error(422, 'Escribe un mensaje de hasta 500 caracteres.');
}

$ahora = time();
$peticiones = array_values(array_filter($_SESSION['_asistente_peticiones'] ?? [], static fn ($tiempo): bool => $tiempo > $ahora - 60));
if (count($peticiones) >= 20) {
    ApiMiddleware::error(429, 'Has enviado muchos mensajes. Espera un momento e inténtalo otra vez.');
}
$peticiones[] = $ahora;
$_SESSION['_asistente_peticiones'] = $peticiones;
session_write_close();

try {
    $conexion = BaseDatos::conectar();
    $asistente = new AsistenteServicio(new MotoDAO($conexion), new OfertaDAO($conexion));
    ApiMiddleware::responder(200, ['respuesta' => $asistente->responder($mensaje)]);
} catch (Throwable $error) {
    error_log('Error del asistente: '.get_class($error));
    ApiMiddleware::error(503, 'El asistente no está disponible en este momento.');
}
