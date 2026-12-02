<?php

namespace Tests\Unit;

use App\Servicios\AccesoPedidoSesion;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 3).'/autoload.php';

class AccesoPedidoSesionTest extends TestCase
{
    public function test_solo_la_sesion_que_registro_el_pedido_puede_consultarlo(): void
    {
        $sesionPropia = [];
        $otraSesion = [];
        $pedido = 'd1a7e4ab-0c4b-4e5f-8a9c-123456789abc';

        AccesoPedidoSesion::registrar($sesionPropia, $pedido);

        $this->assertTrue(AccesoPedidoSesion::permite($sesionPropia, $pedido));
        $this->assertFalse(AccesoPedidoSesion::permite($otraSesion, $pedido));
        $this->assertFalse(AccesoPedidoSesion::permite($sesionPropia, 'otro-pedido'));
    }

    public function test_limita_la_cantidad_de_pedidos_guardados_en_sesion(): void
    {
        $sesion = [];
        for ($indice = 0; $indice < 51; $indice++) {
            AccesoPedidoSesion::registrar($sesion, 'pedido-'.$indice);
        }

        $this->assertCount(50, $sesion['pedidos_autorizados']);
        $this->assertFalse(AccesoPedidoSesion::permite($sesion, 'pedido-0'));
        $this->assertTrue(AccesoPedidoSesion::permite($sesion, 'pedido-50'));
    }
}
