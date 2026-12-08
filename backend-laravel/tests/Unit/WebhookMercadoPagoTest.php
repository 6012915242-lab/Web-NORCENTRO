<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class WebhookMercadoPagoTest extends TestCase
{
    public function test_conserva_el_identificador_original_al_consultar_y_actualizar(): void
    {
        $endpoint = var_export(dirname(__DIR__, 3).'/public/api/mercado-pago-webhook.php', true);
        $codigo = <<<'PHP'
namespace App\Configuracion {
    class BaseDatos { public static function conectar() { return null; } }
    class MercadoPagoConfiguracion { public static function obtener($nombre) { return 'secreto-prueba'; } }
}
namespace App\Middlewares {
    class SeguridadMiddleware { public static function enviarCabecerasSeguridad() {} }
    class ApiMiddleware {
        public static function exigirMetodo($metodos) {}
        public static function error($estado, $mensaje): never { echo json_encode(['error' => $estado]); exit; }
        public static function responder($estado, $datos): never { echo json_encode($datos); exit; }
    }
}
namespace App\Servicios {
    class PagoMercadoPago {
        public function obtenerOrden($id): array {
            if ($id !== 'ORDTEST12345') throw new \RuntimeException('Identificador modificado');
            return ['external_reference' => 'NORCENTRO-7', 'currency' => 'PEN', 'total_amount' => '100.00',
                'total_paid_amount' => '100.00', 'status' => 'processed', 'status_detail' => 'accredited'];
        }
    }
}
namespace App\AccesoDatos {
    class PedidoDAO {
        public function __construct($conexion) {}
        public function obtenerPorMercadoPago($id): array {
            if ($id !== 'ORDTEST12345') throw new \RuntimeException('Identificador modificado');
            return ['id' => 7, 'total' => 100];
        }
        public function actualizarEstadoPago($id, $orden, $estado): void {
            if ($orden !== 'ORDTEST12345' || $estado !== 'processed') throw new \RuntimeException('Datos incorrectos');
        }
    }
}
namespace {
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_SERVER['HTTP_X_REQUEST_ID'] = 'solicitud-prueba';
    $hash = hash_hmac('sha256', 'id:ordtest12345;request-id:solicitud-prueba;ts:12345;', 'secreto-prueba');
    $_SERVER['HTTP_X_SIGNATURE'] = 'ts=12345,v1='.$hash;
    $_GET = ['data_id' => 'ORDTEST12345', 'type' => 'orders_v2'];
PHP;
        $codigo .= 'require '.$endpoint.'; }';

        $proceso = proc_open([PHP_BINARY, '-r', $codigo], [
            0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w'],
        ], $tuberias);
        $this->assertIsResource($proceso);
        fclose($tuberias[0]);
        $salida = stream_get_contents($tuberias[1]);
        $errores = stream_get_contents($tuberias[2]);
        fclose($tuberias[1]);
        fclose($tuberias[2]);
        $this->assertSame(0, proc_close($proceso), $errores);
        $this->assertSame(['ok' => true], json_decode($salida, true));
    }
}
