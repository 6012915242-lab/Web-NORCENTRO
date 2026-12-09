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
    /**
     * Acepta solo peticiones hechas por el JavaScript del propio sitio (Fetch/AJAX).
     *
     * - Bloquea abrir el endpoint directamente en la barra del navegador (Sec-Fetch-Mode: navigate).
     * - Bloquea peticiones que vienen de otros sitios (Sec-Fetch-Site / Origin distintos).
     * - Exige la cabecera X-Requested-With: XMLHttpRequest, que envían los fetch del sitio
     *   y que también debe enviar cualquier herramienta de prueba (Postman, Thunder Client).
     */
    public static function exigirPeticionDelSitio(): void
    {
        $modo = strtolower((string) ($_SERVER['HTTP_SEC_FETCH_MODE'] ?? ''));
        $destino = strtolower((string) ($_SERVER['HTTP_SEC_FETCH_DEST'] ?? ''));
        $sitio = strtolower((string) ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? ''));

        if ($modo === 'navigate' || $destino === 'document') {
            self::error(403, 'Este recurso es un servicio interno del sitio y no puede abrirse directamente.');
        }
        if ($sitio !== '' && $sitio !== 'same-origin') {
            self::error(403, 'Solo se aceptan solicitudes desde el propio sitio.');
        }
        if (! self::origenPermitido()) {
            self::error(403, 'Origen de la solicitud no permitido.');
        }
        if (strcasecmp((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''), 'XMLHttpRequest') !== 0) {
            self::error(403, 'Solicitud no válida para este servicio.');
        }
    }

    /** Si el navegador envía Origin, debe coincidir con el dominio del sitio. */
    private static function origenPermitido(): bool
    {
        $origen = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
        if ($origen === '') {
            return true;
        }
        $partes = parse_url($origen);
        if (! is_array($partes) || empty($partes['host'])) {
            return false;
        }
        $hostOrigen = strtolower($partes['host']).(isset($partes['port']) ? ':'.$partes['port'] : '');
        $hostSitio = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));

        return $hostSitio !== '' && hash_equals($hostSitio, $hostOrigen);
    }

    /**
     * Límite por dirección IP (complementa al límite por sesión, que un cliente
     * podría evitar descartando la cookie). Se guarda en storage/limites.
     */
    public static function limitarPorIp(string $clave, int $maximo = 60, int $segundos = 60): void
    {
        $carpeta = dirname(__DIR__).'/storage/limites';
        if (! is_dir($carpeta) && ! @mkdir($carpeta, 0770, true) && ! is_dir($carpeta)) {
            return;
        }
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'desconocida');
        $archivo = $carpeta.'/'.hash('sha256', $clave.'|'.$ip).'.json';
        $manejador = @fopen($archivo, 'c+');
        if ($manejador === false) {
            return;
        }

        try {
            flock($manejador, LOCK_EX);
            $ahora = time();
            $registros = json_decode((string) stream_get_contents($manejador), true);
            $registros = array_values(array_filter(
                is_array($registros) ? $registros : [],
                static fn ($tiempo) => is_int($tiempo) && $tiempo > $ahora - $segundos
            ));
            $excedido = count($registros) >= $maximo;
            if (! $excedido) {
                $registros[] = $ahora;
            }
            ftruncate($manejador, 0);
            rewind($manejador);
            fwrite($manejador, (string) json_encode($registros));
        } finally {
            flock($manejador, LOCK_UN);
            fclose($manejador);
        }

        if ($excedido) {
            header('Retry-After: '.$segundos);
            self::error(429, 'Demasiadas solicitudes. Intenta nuevamente.');
        }
    }

    /** Limita las solicitudes de la sesión durante una ventana de tiempo. */
    public static function limitarPeticiones(
        string $clave,
        int $maximo = 10,
        int $segundos = 60
    ): void {
        $ahora = time();
        $peticiones = $_SESSION['_rate_limit'][$clave] ?? [];
        $peticiones = array_values(array_filter(
            $peticiones,
            static fn ($tiempo) => $tiempo > $ahora - $segundos
        ));

        if (count($peticiones) >= $maximo) {
            header('Retry-After: '. $segundos);
            self::error(429, 'Demasiadas solicitudes. Intenta nuevamente.');
        }

        $peticiones[] = $ahora;
        $_SESSION['_rate_limit'][$clave] = $peticiones;
    }

}
