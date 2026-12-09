<?php

declare(strict_types=1);

use App\AccesoDatos\MotoDAO;
use App\AccesoDatos\OfertaDAO;
use App\Configuracion\BaseDatos;
use App\Controladores\AsistenteApiControlador;
use App\Middlewares\ApiMiddleware;
use App\Servicios\AsistenteServicio;
use App\Servicios\ValidacionAsistenteServicio;

require_once dirname(__DIR__, 2).'/autoload.php';

ApiMiddleware::iniciar();
ApiMiddleware::exigirMetodo(['POST']);
ApiMiddleware::exigirPeticionDelSitio();
$tipoContenido = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '', 2)[0]));
if ($tipoContenido !== 'application/json') {
    ApiMiddleware::error(415, 'La solicitud debe usar application/json.');
}
$contenido = file_get_contents('php://input', false, null, 0, 8193);
if ($contenido === false) {
    ApiMiddleware::error(400, 'No se pudo leer la solicitud.');
}
$validacion = new ValidacionAsistenteServicio();
try {
    $datos = $validacion->interpretar($contenido);
} catch (DomainException $error) {
    ApiMiddleware::error($error->getCode(), $error->getMessage());
}
ApiMiddleware::validarCsrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null, 'La sesión venció. Recarga la página.');
try {
    $mensaje = $validacion->mensaje($datos);
} catch (DomainException $error) {
    ApiMiddleware::error($error->getCode(), $error->getMessage());
}

ApiMiddleware::limitarPeticiones('asistente', 20, 60);
// Mantener el bloqueo de sesión durante la consulta evita carreras en el historial.
if (($datos['accion'] ?? '') === 'reiniciar') {
    unset($_SESSION['asistente_historial']);
    session_write_close();
    ApiMiddleware::responder(200, ['respuesta'=>'Conversación reiniciada.', 'modo'=>'local']);
}

try {
    $conexion = BaseDatos::conectar();
    $asistente = new AsistenteServicio(new MotoDAO($conexion), new OfertaDAO($conexion));
    (new AsistenteApiControlador($asistente))->responder($mensaje);
} catch (Throwable $error) {
    error_log('Error del asistente: '.get_class($error));
    ApiMiddleware::error(503, 'El asistente no está disponible en este momento.');
}
