<?php

namespace Tests\Unit;

use App\Servicios\ValidacionAsistenteServicio;
use DomainException;
use PHPUnit\Framework\TestCase;

class ValidacionAsistenteTest extends TestCase
{
    public function test_acepta_y_recorta_un_mensaje_valido(): void
    {
        $servicio = new ValidacionAsistenteServicio();
        $datos = $servicio->interpretar('{"mensaje":"  Pulsar  "}');
        $this->assertSame('Pulsar', $servicio->mensaje($datos));
    }

    public function test_rechaza_cuerpos_json_invalidos_y_excesivos(): void
    {
        $servicio = new ValidacionAsistenteServicio();
        foreach (['{' => 400, '[]' => 400, str_repeat('x', 8193) => 413] as $contenido => $codigo) {
            try {
                $servicio->interpretar($contenido);
                $this->fail('El cuerpo debía rechazarse.');
            } catch (DomainException $error) {
                $this->assertSame($codigo, $error->getCode());
            }
        }
    }

    public function test_rechaza_mensajes_vacios_no_textuales_o_demasiado_largos(): void
    {
        $servicio = new ValidacionAsistenteServicio();
        foreach ([[], ['mensaje' => '  '], ['mensaje' => 10], ['mensaje' => str_repeat('a', 501)]] as $datos) {
            try {
                $servicio->mensaje($datos);
                $this->fail('El mensaje debía rechazarse.');
            } catch (DomainException $error) {
                $this->assertSame(422, $error->getCode());
            }
        }
    }
}
