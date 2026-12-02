<?php

namespace Tests\Feature;

use App\AccesoDatos\MotoDAO;
use App\AccesoDatos\OfertaDAO;
use App\Servicios\AsistenteServicio;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AsistenteTerrenoTest extends TestCase
{
    private AsistenteServicio $asistente;

    protected function setUp(): void
    {
        parent::setUp();

        DB::statement('CREATE TABLE marcas (id INTEGER PRIMARY KEY, nombre TEXT, estado TEXT)');
        DB::statement('CREATE TABLE motos (id INTEGER PRIMARY KEY, marca_id INTEGER, modelo TEXT, descripcion TEXT, estado TEXT)');
        DB::statement('CREATE TABLE unidades_moto (id INTEGER PRIMARY KEY, moto_id INTEGER, estado TEXT)');
        DB::table('marcas')->insert(['id' => 1, 'nombre' => 'Marca', 'estado' => 'Activo']);

        $conexion = DB::connection()->getPdo();
        $this->asistente = new AsistenteServicio(new MotoDAO($conexion), new OfertaDAO($conexion));
    }

    public function test_reconoce_trocha_y_errores_frecuentes_sin_inventar_modelos(): void
    {
        foreach (['TROCH', 'trocha', 'una moto para trocah', 'moto para trohca'] as $pregunta) {
            $respuesta = $this->asistente->responder($pregunta);
            $this->assertStringContainsString('No encuentro una moto identificada como todoterreno', $respuesta);
        }
    }

    public function test_solo_sugiere_modelos_disponibles_con_descripcion_adecuada(): void
    {
        DB::table('motos')->insert([
            ['id' => 1, 'marca_id' => 1, 'modelo' => 'Ruta', 'descripcion' => 'doble propósito', 'estado' => 'Activo'],
            ['id' => 2, 'marca_id' => 1, 'modelo' => 'Agotada', 'descripcion' => 'todoterreno', 'estado' => 'Activo'],
            ['id' => 3, 'marca_id' => 1, 'modelo' => 'Urbana', 'descripcion' => 'uso urbano', 'estado' => 'Activo'],
        ]);
        DB::table('unidades_moto')->insert([
            ['id' => 1, 'moto_id' => 1, 'estado' => 'Disponible'],
            ['id' => 2, 'moto_id' => 3, 'estado' => 'Disponible'],
        ]);

        $respuesta = $this->asistente->responder('¿Qué recomiendas para trocha?');
        $this->assertStringContainsString('Marca Ruta', $respuesta);
        $this->assertStringNotContainsString('Agotada', $respuesta);
        $this->assertStringNotContainsString('Urbana', $respuesta);
        $this->assertStringContainsString('Confirma con un asesor', $respuesta);
    }
}
