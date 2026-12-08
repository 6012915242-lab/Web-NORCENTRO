<?php

namespace Tests\Feature;

use Tests\TestCase;

class CabecerasSeguridadTest extends TestCase
{
    public function test_agrega_cabeceras_sin_exigir_https_en_local(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('Strict-Transport-Security');
    }
}
