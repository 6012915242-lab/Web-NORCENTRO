<?php

declare(strict_types=1);

namespace App\Servicios;

use DomainException;

/** Valida el cuerpo y el mensaje recibidos por la API del asistente. */
final class ValidacionAsistenteServicio
{
    public function interpretar(string $contenido): array
    {
        if (strlen($contenido) > 8192) {
            throw new DomainException('La solicitud es demasiado grande.', 413);
        }

        $datos = json_decode($contenido);
        if (! $datos instanceof \stdClass || json_last_error() !== JSON_ERROR_NONE) {
            throw new DomainException('La solicitud debe contener un objeto JSON válido.', 400);
        }

        return (array) $datos;
    }

    public function mensaje(array $datos): string
    {
        $mensaje = $datos['mensaje'] ?? null;
        if (! is_string($mensaje) || trim($mensaje) === '' || mb_strlen($mensaje) > 500) {
            throw new DomainException('Escribe un mensaje de hasta 500 caracteres.', 422);
        }

        return trim($mensaje);
    }
}
