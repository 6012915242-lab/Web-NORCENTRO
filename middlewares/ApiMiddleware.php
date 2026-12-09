<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\AccesoDatos\PermisoDAO;
use App\AccesoDatos\SesionDAO;
use PDO;

/**
 * Middleware de los endpoints JSON (public/api).
 *
 * Aplica a las APIs las mismas reglas que el Front Controller aplica a las páginas:
 * método HTTP permitido, token CSRF, sesión válida y permiso RBAC.
 * Si una comprobación falla, responde un JSON de error y detiene la petición.
 */
final class ApiMiddleware
{
    private const OPCIONES_JSON = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE;

    private static ?int $nivelBufferInicial = null;

    /** Prepara la petición: sesión segura, cabeceras de seguridad y respuesta JSON sin caché. */
    public static function iniciar(): void
    {
        self::$nivelBufferInicial = ob_get_level();
        ob_start();
        SeguridadMiddleware::inicializarEntornoSeguro(dirname(__DIR__).'/storage/sessions');
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
    }

    /** Envía una respuesta JSON con el código HTTP indicado y termina la ejecución. */
    public static function responder(int $estadoHttp, array $datos): never
    {
        // Descarta solo la salida generada después de iniciar esta API.
        if (self::$nivelBufferInicial !== null) {
            while (ob_get_level() > self::$nivelBufferInicial) {
                if (! @ob_end_clean()) {
                    break;
                }
            }
        }

        $json = json_encode($datos, self::OPCIONES_JSON);
        if ($json === false) {
            http_response_code(500);
            echo '{"ok":false,"mensaje":"No se pudo generar la respuesta."}';
            exit;
        }

        http_response_code($estadoHttp);
        echo $json;
        exit;
    }

    /** Respuesta de error con el formato común: {"ok": false, "mensaje": "..."}. */
    public static function error(int $estadoHttp, string $mensaje): never
    {
        self::responder($estadoHttp, ['ok' => false, 'mensaje' => $mensaje]);
    }

    /** @param  list<string>  $metodosPermitidos  por ejemplo ['GET', 'POST'] */
    public static function exigirMetodo(array $metodosPermitidos): void
    {
        if (! in_array($_SERVER['REQUEST_METHOD'] ?? '', $metodosPermitidos, true)) {
            header('Allow: '.implode(', ', $metodosPermitidos));
            self::error(405, 'Método no permitido.');
        }
    }

    /** Compara el token recibido con el de la sesión en tiempo constante (hash_equals). */
    public static function validarCsrf(mixed $tokenRecibido, string $mensaje): void
    {
        $tokenSesion = $_SESSION['_csrf'] ?? null;
        $esValido = is_string($tokenSesion) && $tokenSesion !== ''
            && is_string($tokenRecibido) && $tokenRecibido !== ''
            && hash_equals($tokenSesion, $tokenRecibido);

        if (! $esValido) {
            self::error(403, $mensaje);
        }
    }

    /** Devuelve el usuario de la sesión o responde 401 si no hay una sesión válida. */
    public static function exigirSesion(PDO $conexion, string $mensaje): array
    {
        $usuario = AutenticacionMiddleware::validarSesionPersistida(
            $_SESSION['user'] ?? null,
            new SesionDAO($conexion)
        );

        if ($usuario === null) {
            self::error(401, $mensaje);
        }

        return $usuario;
    }

    /** Responde 403 si el rol del usuario no tiene el permiso indicado (RBAC). */
    public static function exigirPermiso(PDO $conexion, array $usuario, string $codigoPermiso, string $mensaje): void
    {
        $usuarioId = (int) ($usuario['id'] ?? 0);

        if (! (new PermisoDAO($conexion))->usuarioTiene($usuarioId, $codigoPermiso)) {
            self::error(403, $mensaje);
        }
    }

    /** Limita las solicitudes de la sesión durante una ventana de tiempo. */
    public static function limitarPeticiones(
        string $clave,
        int $maximo = 10,
        int $segundos = 60
    ): void {
        try {
            $permitida = LimiteIp::consumir(
                dirname(__DIR__).'/storage/rate-limit',
                $clave,
                (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
                $maximo * 3,
                $segundos
            );
        } catch (\RuntimeException $error) {
            error_log('Control de solicitudes no disponible: '.get_class($error));
            self::error(503, 'El servicio no está disponible temporalmente.');
        }

        if (! $permitida) {
            header('Retry-After: '.$segundos);
            self::error(429, 'Demasiadas solicitudes. Intenta nuevamente.');
        }

        $ahora = time();
        $peticiones = $_SESSION['_rate_limit'][$clave] ?? [];
        $peticiones = array_values(array_filter(
            $peticiones,
            static fn ($tiempo) => $tiempo > $ahora - $segundos
        ));

        if (count($peticiones) >= $maximo) {
            header('Retry-After: '.$segundos);
            self::error(429, 'Demasiadas solicitudes. Intenta nuevamente.');
        }

        $peticiones[] = $ahora;
        $_SESSION['_rate_limit'][$clave] = $peticiones;
    }
}
