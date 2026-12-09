<?php

declare(strict_types=1);

/*
 * Webhook de Mercado Pago: recibe los avisos de pago y actualiza el pedido.
 * No usa sesión; la autenticidad se comprueba con la firma HMAC (x-signature).
 */

require_once dirname(__DIR__, 2).'/autoload.php';

use App\AccesoDatos\PedidoDAO;
use App\Configuracion\BaseDatos;
use App\Configuracion\MercadoPagoConfiguracion;
use App\Middlewares\ApiMiddleware;
use App\Middlewares\SeguridadMiddleware;
use App\Servicios\PagoMercadoPago;
use App\Servicios\VerificacionPagoServicio;
use App\Servicios\FirmaMercadoPagoServicio;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
SeguridadMiddleware::enviarCabecerasSeguridad();

ApiMiddleware::exigirMetodo(['POST']);

try {
    $claveSecreta = MercadoPagoConfiguracion::obtener('MP_WEBHOOK_SECRET');
    if ($claveSecreta === '') {
        ApiMiddleware::error(503, 'Falta configurar la firma secreta del webhook.');
    }
    $idEntrada = $_GET['data.id'] ?? $_GET['data_id'] ?? '';
    $idOrden = is_string($idEntrada) ? $idEntrada : '';
    $idDato = strtolower($idOrden);
    $idSolicitud = (string) ($_SERVER['HTTP_X_REQUEST_ID'] ?? '');
    $firma = (string) ($_SERVER['HTTP_X_SIGNATURE'] ?? '');
    if ($idDato === '' || $idSolicitud === '' || $firma === '') {
        ApiMiddleware::error(401, 'Notificación incompleta.');
    }
    if (! (new FirmaMercadoPagoServicio)->esValida($idDato, $idSolicitud, $firma, $claveSecreta)) {
        ApiMiddleware::error(401, 'Firma inválida.');
    }
    $tipo = (string) ($_GET['type'] ?? '');
    if ($tipo !== '' && ! in_array($tipo, ['order', 'orders', 'orders_v2'], true)) {
        ApiMiddleware::responder(200, ['ok' => true, 'ignored' => true]);
    }
    $ordenRemota = (new PagoMercadoPago)->obtenerOrden($idOrden);
    $pedidoDAO = new PedidoDAO(BaseDatos::conectar());
    $pedido = $pedidoDAO->obtenerPorMercadoPago($idOrden);
    if (! $pedido) {
        ApiMiddleware::error(404, 'La notificación no coincide con un pedido registrado.');
    }
    $estado = (new VerificacionPagoServicio)->estado($ordenRemota, $pedido);
    if ($estado !== null) {
        $pedidoDAO->actualizarEstadoPago((int) $pedido['id'], $idOrden, $estado);
    }
    ApiMiddleware::responder(200, ['ok' => true]);
} catch (Throwable $error) {
    error_log('Error al sincronizar el pago: '.get_class($error));
    ApiMiddleware::error(500, 'No se pudo sincronizar el pago.');
}
