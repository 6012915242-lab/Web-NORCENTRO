<?php

declare(strict_types=1);

namespace App\Controladores;

use App\Middlewares\ApiMiddleware;
use App\Servicios\AsistenteServicio;

/** Coordina una consulta pública al asistente y devuelve su respuesta en JSON. */
final class AsistenteApiControlador
{
    public function __construct(private AsistenteServicio $asistente) {}

    public function responder(string $mensaje): never
    {
        ApiMiddleware::responder(200, [
            'respuesta' => $this->asistente->responder($mensaje),
        ]);
    }
}
