<?php

declare(strict_types=1);

/** Comprueba el límite por IP sin usar la base de datos ni afectar sesiones reales. */
require_once dirname(__DIR__).'/autoload.php';

use App\Middlewares\LimiteIp;

$directorio = sys_get_temp_dir().'/norcentro-limite-login-'.bin2hex(random_bytes(8));
$ipPrueba = '203.0.113.25';

try {
    for ($intento = 1; $intento <= 10; $intento++) {
        if (! LimiteIp::consumir($directorio, 'inicio_sesion_prueba', $ipPrueba, 10, 900)) {
            throw new RuntimeException('El intento '.$intento.' fue bloqueado antes de llegar al máximo.');
        }
    }

    if (LimiteIp::consumir($directorio, 'inicio_sesion_prueba', $ipPrueba, 10, 900)) {
        throw new RuntimeException('El intento 11 no fue bloqueado.');
    }

    echo "OK - El intento 11 desde la misma IP fue bloqueado.\n";
} finally {
    foreach (glob($directorio.'/*') ?: [] as $archivo) {
        @unlink($archivo);
    }
    @rmdir($directorio);
}
