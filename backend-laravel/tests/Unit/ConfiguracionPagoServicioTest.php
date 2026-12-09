<?php

namespace Tests\Unit;

use App\Servicios\ConfiguracionPagoServicio;
use PHPUnit\Framework\TestCase;

class ConfiguracionPagoServicioTest extends TestCase
{
    public function test_exige_credenciales_y_url_https_sin_componentes_inseguros(): void
    {
        $servicio = new ConfiguracionPagoServicio;

        $this->assertTrue($servicio->esSegura('token', 'secreto', 'https://tienda.example/public'));
        $this->assertFalse($servicio->esSegura('token', '', 'https://tienda.example'));
        $this->assertFalse($servicio->esSegura('', 'secreto', 'https://tienda.example'));
        $this->assertFalse($servicio->esSegura('token', 'secreto', 'http://localhost'));
        $this->assertFalse($servicio->esSegura('token', 'secreto', 'https://127.0.0.1'));
        $this->assertFalse($servicio->esSegura('token', 'secreto', 'https://tienda.localhost'));
        $this->assertFalse($servicio->esSegura('token', 'secreto', 'https://tienda.local'));
        $this->assertFalse($servicio->esSegura('token', 'secreto', 'https://usuario@tienda.example'));
        $this->assertFalse($servicio->esSegura('token', 'secreto', 'https://tienda.example/?a=1'));
    }
}
