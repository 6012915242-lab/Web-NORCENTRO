<?php

declare(strict_types=1);

namespace App\Servicios;

/** Limita la consulta de pedidos a la sesión que los registró. */
final class AccesoPedidoSesion
{
    private const MAX_PEDIDOS = 50;

    public static function registrar(array &$sesion, string $identificador): void
    {
        $pedidos = $sesion['pedidos_autorizados'] ?? [];
        if (! is_array($pedidos)) {
            $pedidos = [];
        }

        $pedidos[$identificador] = true;
        $sesion['pedidos_autorizados'] = array_slice($pedidos, -self::MAX_PEDIDOS, null, true);
    }

    public static function permite(array $sesion, string $identificador): bool
    {
        $pedidos = $sesion['pedidos_autorizados'] ?? [];

        return is_array($pedidos) && ($pedidos[$identificador] ?? false) === true;
    }
}
