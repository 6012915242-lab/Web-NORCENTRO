<?php

declare(strict_types=1);

namespace App\Servicios;

use App\Configuracion\MercadoPagoConfiguracion;

/** Gestiona las solicitudes de pago a la API de Mercado Pago. */
final class PagoMercadoPago
{
    private string $tokenAcceso;

    public function __construct(?string $tokenAcceso = null)
    {
        $this->tokenAcceso = trim($tokenAcceso ?? MercadoPagoConfiguracion::obtener('MP_ACCESS_TOKEN'));
        if ($this->tokenAcceso === '') {
            throw new \RuntimeException('Falta configurar MP_ACCESS_TOKEN en el servidor.');
        }

    }

    public function crearOrden(array $pedido): array
    {
        $elementos = [];
        foreach ($pedido['items'] as $linea) {
            $elementos[] = [
                'title' => $linea['name'].' · '.$linea['color'],
                'quantity' => (int) $linea['cantidad'],
                'unit_price' => number_format((float) $linea['precio'], 2, '.', ''),
            ];
        }

        $datosSolicitud = [
            'type' => 'online',
            'processing_mode' => 'manual',
            'total_amount' => number_format((float) $pedido['total'], 2, '.', ''),
            'external_reference' => 'NORCENTRO-'.$pedido['id'],
            'description' => 'Compra NORCENTRO #'.$pedido['id'],
            'expiration_time' => 'PT20M',
            'payer' => ['email' => $pedido['correo']],
            'items' => $elementos,
        ];

        $base = MercadoPagoConfiguracion::obtener('NORCENTRO_PUBLIC_URL');
        if ($base !== '' && str_starts_with($base, 'https://')) {
            $retorno = rtrim($base, '/').'/index.php?page=compra&request_id='.rawurlencode($pedido['request_id']);
            $datosSolicitud['config'] = [
                'online' => [
                    'success_url' => $retorno.'&resultado=aprobado',
                    'failure_url' => $retorno.'&resultado=fallido',
                    'pending_url' => $retorno.'&resultado=pendiente',
                    'auto_return' => 'approved',
                ],
            ];
        }
        $resultado = $this->enviarSolicitud(
            'POST',
            'https://api.mercadopago.com/v1/orders',
            $datosSolicitud,
            $pedido['request_id']
        );
        $urlPago = (string) ($resultado['checkout_url'] ?? '');
        $partesUrl = parse_url($urlPago);
        $dominio = strtolower((string) ($partesUrl['host'] ?? ''));
        $dominiosPermitidos = [
            'www.mercadopago.com.pe',
            'mercadopago.com.pe',
            'www.mercadopago.com',
            'mercadopago.com',
        ];

        if (($partesUrl['scheme'] ?? '') !== 'https' || ! in_array($dominio, $dominiosPermitidos, true)) {
            throw new \RuntimeException('Mercado Pago no devolvió una URL de checkout válida.');
        }

        return [
            'mp_order_id' => (string) ($resultado['id'] ?? ''),
            'checkout_url' => $urlPago,
            'response' => $resultado,
        ];
    }

    public function obtenerOrden(string $idPedido): array
    {
        if (! preg_match('/^[A-Za-z0-9_-]{8,80}$/', $idPedido)) {
            throw new \InvalidArgumentException('Identificador de pago no válido.');
        }

        return $this->enviarSolicitud('GET', 'https://api.mercadopago.com/v1/orders/'.rawurlencode($idPedido));
    }

    private function enviarSolicitud(
        string $metodo,
        string $url,
        ?array $datosSolicitud = null,
        ?string $claveIdempotencia = null
    ): array {
        $encabezados = [
            'Accept: application/json',
            'Content-Type: application/json',
            'Authorization: Bearer '.$this->tokenAcceso,
        ];

        if ($claveIdempotencia !== null) {
            $encabezados[] = 'X-Idempotency-Key: '.$claveIdempotencia;
        }

        $certificados = dirname(__DIR__).'/configuracion/cacert.pem';
        if (! function_exists('curl_init')) {
            $opciones = [
                'http' => [
                    'method' => $metodo,
                    'header' => implode("\r\n", $encabezados)."\r\n",
                    'content' => $datosSolicitud === null ? '' : json_encode($datosSolicitud, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'timeout' => 20,
                    'ignore_errors' => true,
                    'follow_location' => 0,
                ],
                'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
            ];
            if (is_readable($certificados)) {
                $opciones['ssl']['cafile'] = $certificados;
            }
            $valorOriginal = @file_get_contents($url, false, stream_context_create($opciones));
            preg_match('/\s(\d{3})\s/', $http_response_header[0] ?? '', $coincidencias);
            $estado = (int) ($coincidencias[1] ?? 0);
            $error = 'Error de conexión HTTPS';
        } else {
            $curl = curl_init($url);
            curl_setopt_array($curl, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CUSTOMREQUEST => $metodo,
                CURLOPT_HTTPHEADER => $encabezados,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);
            if (is_readable($certificados)) {
                curl_setopt($curl, CURLOPT_CAINFO, $certificados);
            }

            if ($datosSolicitud !== null) {
                curl_setopt(
                    $curl,
                    CURLOPT_POSTFIELDS,
                    json_encode($datosSolicitud, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
                );
            }
            $valorOriginal = curl_exec($curl);
            $estado = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
            $error = curl_error($curl);
            curl_close($curl);
        }

        if ($valorOriginal === false) {
            throw new \RuntimeException('No se pudo conectar con Mercado Pago: '.$error);
        }

        $datosDecodificados = json_decode($valorOriginal, true);
        if ($estado < 200 || $estado >= 300 || ! is_array($datosDecodificados)) {
            error_log('Mercado Pago rechazó la solicitud. HTTP '.$estado);
            $motivo = is_array($datosDecodificados)
                ? (string) ($datosDecodificados['message'] ?? $datosDecodificados['error'] ?? 'respuesta no válida')
                : 'respuesta no válida';

            throw new \RuntimeException('Mercado Pago respondió con error (HTTP '.$estado.'): '.$motivo);
        }

        return $datosDecodificados;
    }
}
