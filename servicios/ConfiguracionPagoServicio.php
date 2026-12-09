<?php

declare(strict_types=1);

namespace App\Servicios;

/** Comprueba los requisitos mínimos antes de crear un cobro en línea. */
final class ConfiguracionPagoServicio
{
    public function esSegura(string $token, string $secreto, string $url): bool
    {
        $partes = parse_url($url);
        if ($token === '' || $secreto === '' || ! is_array($partes)) {
            return false;
        }

        $host = strtolower($partes['host'] ?? '');
        return ($partes['scheme'] ?? '') === 'https'
            && $host !== ''
            && $host !== 'localhost'
            && ! filter_var($host, FILTER_VALIDATE_IP)
            && ! isset($partes['user'])
            && ! isset($partes['pass'])
            && ! isset($partes['query'])
            && ! isset($partes['fragment']);
    }
}
