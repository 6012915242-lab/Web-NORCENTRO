<?php

declare(strict_types=1);

namespace App\Middlewares;

use RuntimeException;

/** Limita solicitudes por dirección del cliente en un solo servidor. */
final class LimiteIp
{
    public static function consumir(string $directorio, string $clave, string $ip, int $maximo, int $segundos): bool
    {
        if (! filter_var($ip, FILTER_VALIDATE_IP)) {
            throw new RuntimeException('Dirección de cliente no disponible.');
        }

        if (! is_dir($directorio) && ! @mkdir($directorio, 0770, true) && ! is_dir($directorio)) {
            throw new RuntimeException('No se pudo iniciar el control de solicitudes.');
        }

        $archivo = $directorio.'/'.hash('sha256', $clave.'|'.$ip).'.json';
        $recurso = @fopen($archivo, 'c+');
        if ($recurso === false || ! flock($recurso, LOCK_EX)) {
            if ($recurso !== false) {
                fclose($recurso);
            }
            throw new RuntimeException('No se pudo bloquear el control de solicitudes.');
        }

        try {
            $actual = time();
            $datos = json_decode(stream_get_contents($recurso) ?: '[]', true);
            $tiempos = array_values(array_filter(
                is_array($datos) ? $datos : [],
                static fn ($tiempo) => is_int($tiempo) && $tiempo > $actual - $segundos
            ));
            $permitida = count($tiempos) < $maximo;
            if ($permitida) {
                $tiempos[] = $actual;
            }
            rewind($recurso);
            if (! ftruncate($recurso, 0) || fwrite($recurso, json_encode($tiempos)) === false || ! fflush($recurso)) {
                throw new RuntimeException('No se pudo guardar el control de solicitudes.');
            }

            return $permitida;
        } finally {
            flock($recurso, LOCK_UN);
            fclose($recurso);
        }
    }

    /** Quita el registro más reciente; se usa cuando la solicitud terminó bien y no debe contar. */
    public static function devolver(string $directorio, string $clave, string $ip): void
    {
        if (! filter_var($ip, FILTER_VALIDATE_IP)) {
            return;
        }
        $archivo = $directorio.'/'.hash('sha256', $clave.'|'.$ip).'.json';
        $recurso = @fopen($archivo, 'c+');
        if ($recurso === false) {
            return;
        }
        if (! flock($recurso, LOCK_EX)) {
            fclose($recurso);

            return;
        }

        try {
            $datos = json_decode(stream_get_contents($recurso) ?: '[]', true);
            $tiempos = is_array($datos) ? array_values(array_filter($datos, 'is_int')) : [];
            array_pop($tiempos);
            rewind($recurso);
            ftruncate($recurso, 0);
            fwrite($recurso, json_encode($tiempos));
            fflush($recurso);
        } finally {
            flock($recurso, LOCK_UN);
            fclose($recurso);
        }
    }
}
