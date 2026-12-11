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
        $historial = $_SESSION['asistente_historial'] ?? [];
        $resultado = $this->asistente->responderInteligente($mensaje, $historial);
        if ($resultado['modo'] === 'gemini') {
            $historial[] = ['role'=>'user', 'parts'=>[['text'=>$mensaje]]];
            $historial[] = ['role'=>'model', 'parts'=>[['text'=>$resultado['respuesta']]]];
            $_SESSION['asistente_historial'] = array_slice($historial, -8);
        }
        session_write_close();
        ApiMiddleware::responder(200, $resultado);
    }
}
