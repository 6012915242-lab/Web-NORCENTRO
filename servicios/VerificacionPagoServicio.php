<?php

declare(strict_types=1);

namespace App\Servicios;

final class VerificacionPagoServicio
{
    public function estado(array $orden, array $pedido): ?string
    {
        if (
            ($orden['external_reference'] ?? '') !== 'NORCENTRO-'.$pedido['id']
            || ($orden['currency'] ?? '') !== 'PEN'
            || ! is_numeric($orden['total_amount'] ?? null)
            || abs((float) $orden['total_amount'] - (float) $pedido['total']) >= 0.01
        ) {
            throw new \DomainException('La orden no coincide con el pedido.');
        }

        $estado = (string) ($orden['status'] ?? '');
        if (
            $estado === 'processed'
            && ($orden['status_detail'] ?? '') === 'accredited'
            && is_numeric($orden['total_paid_amount'] ?? null)
            && (float) $orden['total_paid_amount'] + 0.009 >= (float) $pedido['total']
        ) {
            return 'processed';
        }

        return in_array($estado, ['canceled', 'expired'], true) ? $estado : null;
    }
}
