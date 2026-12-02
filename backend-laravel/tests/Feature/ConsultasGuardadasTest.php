<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Prueba aislamiento por usuario sin modificar la base de desarrollo. */
class ConsultasGuardadasTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        DB::statement('CREATE TABLE consultas_guardadas (id INTEGER PRIMARY KEY AUTOINCREMENT, usuario_id INTEGER NOT NULL, termino TEXT NOT NULL, creado_en TEXT DEFAULT CURRENT_TIMESTAMP)');
    }

    private function usuario(int $id, string $estado = 'Activo'): Usuario
    {
        return (new Usuario())->forceFill(['id' => $id, 'estado' => $estado]);
    }

    public function test_exige_sesion_y_cuenta_activa(): void
    {
        $this->getJson('/api/consultas-guardadas')->assertUnauthorized();
        $this->actingAs($this->usuario(1, 'Inactivo'))
            ->getJson('/api/consultas-guardadas')
            ->assertForbidden();
    }

    public function test_usuario_no_lee_ni_elimina_consultas_ajenas(): void
    {
        $this->actingAs($this->usuario(1))
            ->postJson('/api/consultas-guardadas', ['termino' => 'Pulsar', 'usuario_id' => 2])
            ->assertCreated()
            ->assertJsonPath('data.termino', 'Pulsar');

        $id = (int) DB::table('consultas_guardadas')->value('id');
        $this->assertSame(1, (int) DB::table('consultas_guardadas')->value('usuario_id'));
        $this->actingAs($this->usuario(2))
            ->getJson('/api/consultas-guardadas/'.$id)
            ->assertNotFound();
        $this->deleteJson('/api/consultas-guardadas/'.$id)->assertNotFound();
        $this->getJson('/api/consultas-guardadas')->assertOk()->assertJsonCount(0, 'data');
        $this->assertSame(1, DB::table('consultas_guardadas')->count());

        $this->actingAs($this->usuario(1))
            ->getJson('/api/consultas-guardadas/'.$id)
            ->assertOk()
            ->assertJsonPath('data.termino', 'Pulsar');
        $this->deleteJson('/api/consultas-guardadas/'.$id)->assertOk();
        $this->assertSame(0, DB::table('consultas_guardadas')->count());
    }

    public function test_rechaza_terminos_vacios_o_demasiado_largos(): void
    {
        $this->actingAs($this->usuario(1))
            ->postJson('/api/consultas-guardadas', ['termino' => '   '])
            ->assertStatus(422);
        $this->postJson('/api/consultas-guardadas', ['termino' => str_repeat('a', 101)])
            ->assertStatus(422);
        $this->assertSame(0, DB::table('consultas_guardadas')->count());
    }
}
