<?php

declare(strict_types=1);

namespace App\Servicios;

final class VerificacionPagoServicio
{
    public function estado(array $orden, array $pedido): ?string
    {
        $totalPedido = $this->centavos($pedido['total'] ?? null);
        $totalOrden = $this->centavos($orden['total_amount'] ?? null);
        if (
            ($orden['external_reference'] ?? '') !== 'NORCENTRO-'.$pedido['id']
            || ($orden['currency'] ?? '') !== 'PEN'
            || $totalPedido === null || $totalPedido <= 0
            || $totalOrden === null || $totalOrden !== $totalPedido
        ) {
            throw new \DomainException('La orden no coincide con el pedido.');
        }

        $estado = (string) ($orden['status'] ?? '');
        if (
            $estado === 'processed'
            && ($orden['status_detail'] ?? '') === 'accredited'
            && ($pagado = $this->centavos($orden['total_paid_amount'] ?? null)) !== null
            && $pagado >= $totalPedido
        ) {
            return 'processed';
        }

        return in_array($estado, ['canceled', 'expired'], true) ? $estado : null;
    }

    private function centavos(mixed $importe): ?int
    {
        if (! is_string($importe) && ! is_int($importe) && ! is_float($importe)) {
            return null;
        }
        $texto = (string) $importe;
        if (! preg_match('/^([0-9]{1,12})(?:\.([0-9]{1,2}))?$/', $texto, $partes)) {
            return null;
        }

        return (int) $partes[1] * 100 + (int) str_pad($partes[2] ?? '', 2, '0');
    }
}
