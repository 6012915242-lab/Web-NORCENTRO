<?php

namespace Tests\Unit;

use App\Servicios\FirmaMercadoPagoServicio;
use PHPUnit\Framework\TestCase;

class FirmaMercadoPagoServicioTest extends TestCase
{
    public function test_solo_acepta_la_firma_del_mismo_id_y_secreto(): void
    {
        $id = 'ordtest12345';
        $solicitud = 'solicitud-prueba';
        $secreto = 'secreto-de-prueba';
        $hash = hash_hmac('sha256', 'id:'.$id.';request-id:'.$solicitud.';ts:12345;', $secreto);
        $firma = 'ts=12345,v1='.$hash;
        $servicio = new FirmaMercadoPagoServicio;

        $this->assertTrue($servicio->esValida($id, $solicitud, $firma, $secreto));
        $this->assertFalse($servicio->esValida('ordtest99999', $solicitud, $firma, $secreto));
        $this->assertFalse($servicio->esValida($id, $solicitud, $firma, 'otro-secreto'));
        $this->assertFalse($servicio->esValida($id, $solicitud, $firma.',ts=987', $secreto));
    }
}
