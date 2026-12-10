<?php

declare(strict_types=1);

require_once dirname(__DIR__).'/autoload.php';

use App\Middlewares\SeguridadMiddleware;

$pruebas = [
    ['HTTPS directo', 'on', '198.51.100.10', '', '', true],
    ['Cabecera falsa sin proxy confiable', 'off', '198.51.100.10', 'https', '', false],
    ['Cabecera desde proxy no autorizado', 'off', '198.51.100.10', 'https', '198.51.100.11', false],
    ['Cabecera desde proxy confiable', 'off', '198.51.100.10', 'https', '198.51.100.10', true],
    ['Proxy confiable con protocolo HTTP', 'off', '198.51.100.10', 'http', '198.51.100.10', false],
];

foreach ($pruebas as [$nombre, $https, $ip, $protocolo, $proxies, $esperado]) {
    $_SERVER['HTTPS'] = $https;
    $_SERVER['REMOTE_ADDR'] = $ip;
    $_SERVER['HTTP_X_FORWARDED_PROTO'] = $protocolo;
    putenv('NORCENTRO_TRUSTED_PROXIES='.$proxies);
    if (SeguridadMiddleware::esConexionHttps() !== $esperado) {
        fwrite(STDERR, "ERROR: $nombre\n");
        exit(1);
    }
    echo "OK: $nombre\n";
}
