<?php

declare(strict_types=1);

namespace App\Servicios;

final class FirmaMercadoPagoServicio
{
    public function esValida(string $id, string $solicitud, string $firma, string $secreto): bool
    {
        if (
            $secreto === '' || ! preg_match('/^[a-z0-9_-]{8,80}$/', $id)
            || $solicitud === '' || strlen($solicitud) > 128 || strlen($firma) > 256
        ) {
            return false;
        }

        $partes = [];
        foreach (explode(',', $firma) as $fragmento) {
            $par = explode('=', trim($fragmento), 2);
            if (count($par) !== 2 || isset($partes[$par[0]])) {
                return false;
            }
            $partes[$par[0]] = $par[1];
        }
        if (
            ! preg_match('/^[0-9]{1,20}$/', $partes['ts'] ?? '')
            || ! preg_match('/^[a-f0-9]{64}$/i', $partes['v1'] ?? '')
        ) {
            return false;
        }

        $manifiesto = 'id:'.$id.';request-id:'.$solicitud.';ts:'.$partes['ts'].';';
        $esperado = hash_hmac('sha256', $manifiesto, $secreto);

        return hash_equals($esperado, strtolower($partes['v1']));
    }
}
