<?php

declare(strict_types=1);

namespace App\Controladores;

use App\AccesoDatos\MotoDAO;
use App\AccesoDatos\OfertaDAO;
use App\Middlewares\ApiMiddleware;
use App\Servicios\OfertasCatalogoServicio;

/** Prepara la respuesta JSON de la búsqueda pública del catálogo. */
final class CatalogoApiControlador
{
    public function __construct(
        private MotoDAO $motos,
        private OfertaDAO $ofertas
    ) {}

    public function buscar(string $termino): never
    {
        $ofertasPorMoto = (new OfertasCatalogoServicio())->agruparPorMoto($this->ofertas->activas());
        $resultados = array_map(static function (array $moto) use ($ofertasPorMoto): array {
            $oferta = $ofertasPorMoto[(int) $moto['id']] ?? null;

            return [
                'id' => (int) $moto['id'],
                'marca' => (string) $moto['marca'],
                'modelo' => (string) $moto['modelo'],
                'cilindrada' => (int) $moto['cilindrada'],
                'disponibles' => (int) $moto['disponibles'],
                'precio' => (float) ($oferta['precio_oferta'] ?? $moto['precio']),
                'en_oferta' => $oferta !== null,
            ];
        }, $this->motos->listar($termino));

        ApiMiddleware::responder(200, ['datos' => $resultados]);
    }
}
