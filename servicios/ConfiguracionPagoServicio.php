<?php

declare(strict_types=1);

namespace App\Servicios;

/** Comprueba los requisitos mínimos antes de crear un cobro en línea. */
final class ConfiguracionPagoServicio
{
    public function esSegura(string $token, string $secreto, string $url): bool
    {
        $partes = parse_url($url);
        if ($token === '' || $secreto === '' || ! filter_var($url, FILTER_VALIDATE_URL) || ! is_array($partes)) {
            return false;
        }

        $host = strtolower($partes['host'] ?? '');
        return ($partes['scheme'] ?? '') === 'https'
            && $host !== ''
            && $host !== 'localhost'
            && ! str_ends_with($host, '.localhost')
            && ! str_ends_with($host, '.local')
            && ! filter_var($host, FILTER_VALIDATE_IP)
            && ! isset($partes['user'])
            && ! isset($partes['pass'])
            && ! isset($partes['query'])
            && ! isset($partes['fragment']);
    }
}
