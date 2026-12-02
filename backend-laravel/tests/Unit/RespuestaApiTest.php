<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class RespuestaApiTest extends TestCase
{
    public function test_elimina_la_salida_accidental_y_conserva_un_json_valido(): void
    {
        $autoload = var_export(dirname(__DIR__, 3).'/autoload.php', true);
        $codigo = 'require '.$autoload.'; '
            .'App\\Middlewares\\ApiMiddleware::iniciar(); '
            .'echo "salida accidental"; '
            .'ob_start(); echo "salida anidada"; '
            .'App\\Middlewares\\ApiMiddleware::responder(200, ["mensaje" => "áéí"]);';

        $tuberias = [];
        $proceso = proc_open([PHP_BINARY, '-r', $codigo], [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ], $tuberias);
        $this->assertIsResource($proceso);
        fclose($tuberias[0]);
        $salida = stream_get_contents($tuberias[1]);
        $errores = stream_get_contents($tuberias[2]);
        fclose($tuberias[1]);
        fclose($tuberias[2]);
        $codigoSalida = proc_close($proceso);

        $this->assertSame(0, $codigoSalida, $errores);
        $this->assertSame(['mensaje' => 'áéí'], json_decode($salida, true));
        $this->assertStringNotContainsString('salida accidental', $salida);
        $this->assertStringNotContainsString('salida anidada', $salida);
    }
}
