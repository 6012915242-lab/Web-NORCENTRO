<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Configuracion\Herramientas;

/** Inicializa la sesión y aplica saneamiento y CSRF de forma centralizada. */
final class SeguridadMiddleware
{
    /**
     * Reduce ataques de fuerza bruta repartidos entre varias cuentas desde una misma IP.
     * El bloqueo individual de cuenta sigue siendo responsabilidad de AutenticacionServicio.
     */
    public static function limitarIntentosInicioSesion(string $direccionIp): void
    {
        $permitido = LimiteIp::consumir(
            dirname(__DIR__).'/storage/rate-limit',
            'inicio_sesion',
            $direccionIp,
            10,
            2 * 60
        );

        if (! $permitido) {
            throw new \DomainException(
                'Demasiados intentos de inicio de sesión desde esta red. Intenta nuevamente en 2 minutos.'
            );
        }
    }

    /**
     * Un inicio de sesión correcto no cuenta para el límite por IP: así un aula o una oficina
     * que comparten la misma red no se bloquea por entrar varias veces. Los intentos fallidos sí cuentan.
     */
    public static function registrarInicioSesionCorrecto(string $direccionIp): void
    {
        LimiteIp::devolver(dirname(__DIR__).'/storage/rate-limit', 'inicio_sesion', $direccionIp);
    }

    public static function inicializarEntornoSeguro(string $rutaSesion): void
    {
        if (! is_dir($rutaSesion)) {
            @mkdir($rutaSesion, 0770, true);
        }
        if (is_dir($rutaSesion) && is_writable($rutaSesion)) {
            session_save_path($rutaSesion);
        }
        if (session_status() !== PHP_SESSION_ACTIVE) {
            ini_set('session.use_strict_mode', '1');
            ini_set('session.use_only_cookies', '1');
            // Cookie de sesión: HttpOnly y SameSite siempre; Secure cuando la conexión es HTTPS
            // (en producción). En XAMPP sin HTTPS el navegador no la enviaría si fuera Secure.
            ini_set('session.cookie_httponly', '1');
            ini_set('session.cookie_samesite', 'Lax');
            ini_set('session.cookie_secure', self::esConexionHttps() ? '1' : '0');
            session_start();
        }

        self::enviarCabecerasSeguridad();
        self::validarTiempoSesion();
    }

    /** Cabeceras HTTP que reducen ataques de clickjacking, MIME sniffing y XSS. */
    public static function enviarCabecerasSeguridad(): void
    {
        if (headers_sent()) {
            return;
        }

        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

        // Lista explícita de fuentes: limita scripts, datos y marcos incluso si una vista cambia en el futuro.
        // Se conserva unsafe-inline solo para variables de estilo generadas por vistas (colores y gráficos).
        $directivasCsp = [
            "default-src 'self'",
            "script-src 'self'",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
            "font-src 'self' data: https://fonts.gstatic.com",
            "img-src 'self' data:",
            "connect-src 'self'",
            "frame-src https://maps.google.com https://www.google.com",
            "media-src 'self'",
            "manifest-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ];
        if (self::esConexionHttps()) {
            $directivasCsp[] = 'upgrade-insecure-requests';
            header('Strict-Transport-Security: max-age=31536000');
        }
        header('Content-Security-Policy: '.implode('; ', $directivasCsp));
        header_remove('X-Powered-By');
    }

    /** Indica si la petición llegó por HTTPS (directo o detrás del proxy del hosting). */
    public static function esConexionHttps(): bool
    {
        $https = strtolower((string) ($_SERVER['HTTPS'] ?? ''));
        if ($https !== '' && $https !== 'off' && $https !== '0') {
            return true;
        }

        $ipRemota = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $configurados = (string) (getenv('NORCENTRO_TRUSTED_PROXIES') ?: '');
        $proxies = array_filter(array_map('trim', explode(',', $configurados)));
        $protocoloProxy = strtolower(trim((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')));

        return filter_var($ipRemota, FILTER_VALIDATE_IP) !== false
            && in_array($ipRemota, $proxies, true)
            && $protocoloProxy === 'https';
    }

    public static function sanearArregloEntrada(array $entrada): array
    {
        $resultado = [];
        foreach ($entrada as $clave => $valor) {
            $claveSegura = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $clave);
            if ($claveSegura === '') {
                continue;
            }
            $resultado[$claveSegura] = is_array($valor)
                ? self::sanearArregloEntrada($valor)
                : trim((string) $valor);
        }

        return $resultado;
    }

    public static function validarPeticionPostCsrf(): void
    {
        Herramientas::verificarCsrf();
    }

    private static function validarTiempoSesion(): void
    {
        if (empty($_SESSION['user'])) {
            return;
        }

        $ultimaActividad = (int) ($_SESSION['_ultima_actividad'] ?? time());
        $tiempoMaximoInactivo = 30 * 60;

        if (time() - $ultimaActividad > $tiempoMaximoInactivo) {
            $_SESSION = [];
            session_regenerate_id(true);
            $_SESSION['_flash'] = ['error', 'La sesión terminó por inactividad. Inicia sesión nuevamente.'];

            return;
        }

        $_SESSION['_ultima_actividad'] = time();
    }
}
