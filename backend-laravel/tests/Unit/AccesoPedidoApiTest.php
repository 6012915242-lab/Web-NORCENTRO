<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/** Prueba el endpoint real con un pedido simulado y dos sesiones aisladas. */
class AccesoPedidoApiTest extends TestCase
{
    public function test_una_sesion_ajena_no_puede_consultar_un_pedido_existente(): void
    {
        $propietario = $this->consultarPedido(true);
        $ajeno = $this->consultarPedido(false);

        $this->assertSame(200, $propietario['estado']);
        $this->assertSame(42, $propietario['cuerpo']['pedido_id']);
        $this->assertSame(404, $ajeno['estado']);
        $this->assertArrayNotHasKey('pedido_id', $ajeno['cuerpo']);
    }

    private function consultarPedido(bool $autorizar): array
    {
        $archivo = var_export(dirname(__DIR__, 3).'/public/api/pedidos.php', true);
        $pedido = 'd1a7e4ab-0c4b-4e5f-8a9c-123456789abc';
        $codigo = <<<'PHP'
namespace App\Configuracion {
    class BaseDatos {
        public static function conectar() {
            if (empty($_SESSION['pedidos_autorizados'])) {
                throw new \RuntimeException('La sesión ajena no debe consultar la base de datos.');
            }
            return null;
        }
    }
}
namespace App\AccesoDatos {
    class PedidoDAO {
        public function __construct($conexion) {}
        public function liberarPedidosVencidos(): void {}
        public function obtenerPorRequest($id): array {
            return ['id' => 42, 'modalidad' => 'Crédito', 'total' => 100,
                'estado' => 'En revisión de crédito', 'mp_order_id' => null];
        }
    }
}
namespace App\Middlewares {
    class ApiMiddleware {
        public static function iniciar(): void {}
        public static function exigirMetodo(array $metodos): void {}
        public static function limitarPeticiones(string $clave, int $maximo, int $ventana): void {}
        public static function error(int $estado, string $mensaje): never {
            self::responder($estado, ['ok' => false, 'mensaje' => $mensaje]);
        }
        public static function responder(int $estado, array $datos): never {
            echo json_encode(['estado' => $estado, 'cuerpo' => $datos]); exit;
        }
    }
}
namespace {
PHP;
        $codigo .= '$_SERVER["REQUEST_METHOD"] = "GET"; '
            .'$_GET["request_id"] = '.var_export($pedido, true).'; '
            .'$_SESSION = '.var_export($autorizar ? ['pedidos_autorizados' => [$pedido => true]] : [], true).'; '
            .'require '.$archivo.'; }';

        $tuberias = [];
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
        $respuesta = json_decode($salida, true);
        $this->assertIsArray($respuesta, $salida);

        return $respuesta;
    }
}
