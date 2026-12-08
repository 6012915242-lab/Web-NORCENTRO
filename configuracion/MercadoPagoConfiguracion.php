<?php

declare(strict_types=1);

namespace App\Configuracion;

final class MercadoPagoConfiguracion
{
    public static function obtener(string $nombre): string
    {
        $variable = getenv($nombre);
        if ($variable !== false) {
            return trim((string) $variable);
        }

        $archivo = getenv('NORCENTRO_MERCADOPAGO_CONFIG') ?: 'C:/xampp83/norcentro_config/mercadopago.ini';
        if (! is_readable($archivo)) {
            return '';
        }
        $configuracion = parse_ini_file($archivo, false, INI_SCANNER_RAW);

        return is_array($configuracion) ? trim((string) ($configuracion[$nombre] ?? '')) : '';
    }
}
