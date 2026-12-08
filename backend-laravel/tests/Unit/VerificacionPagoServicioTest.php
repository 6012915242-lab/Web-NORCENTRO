<?php

namespace Tests\Unit;

use App\Servicios\VerificacionPagoServicio;
use PHPUnit\Framework\TestCase;

class VerificacionPagoServicioTest extends TestCase
{
    private function orden(): array
    {
        return [
            'external_reference' => 'NORCENTRO-7',
            'currency' => 'PEN',
            'total_amount' => '100.00',
            'total_paid_amount' => '100.00',
            'status' => 'processed',
            'status_detail' => 'accredited',
        ];
    }

    public function test_acepta_solo_un_pago_completo_y_acreditado(): void
    {
        $servicio = new VerificacionPagoServicio;
        $pedido = ['id' => 7, 'total' => 100];
        $orden = $this->orden();
        $this->assertSame('processed', $servicio->estado($orden, $pedido));
        $orden['status_detail'] = 'partially_refunded';
        $this->assertNull($servicio->estado($orden, $pedido));
        $orden['status_detail'] = 'accredited';
        $orden['total_paid_amount'] = '99.00';
        $this->assertNull($servicio->estado($orden, $pedido));
        $orden['total_paid_amount'] = '99.999';
        $this->assertNull($servicio->estado($orden, $pedido));
    }

    public function test_rechaza_un_total_con_mas_de_dos_decimales(): void
    {
        $orden = $this->orden();
        $orden['total_amount'] = '100.001';
        $this->expectException(\DomainException::class);
        (new VerificacionPagoServicio)->estado($orden, ['id' => 7, 'total' => 100]);
    }

    public function test_rechaza_una_moneda_distinta(): void
    {
        $orden = $this->orden();
        $orden['currency'] = 'USD';
        $this->expectException(\DomainException::class);
        (new VerificacionPagoServicio)->estado($orden, ['id' => 7, 'total' => 100]);
    }

    public function test_rechaza_una_referencia_distinta(): void
    {
        $orden = $this->orden();
        $orden['external_reference'] = 'NORCENTRO-8';
        $this->expectException(\DomainException::class);
        (new VerificacionPagoServicio)->estado($orden, ['id' => 7, 'total' => 100]);
    }
}
