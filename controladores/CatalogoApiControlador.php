<?php

declare(strict_types=1);

namespace App\Controladores;

use App\AccesoDatos\MotoDAO;
use App\AccesoDatos\OfertaDAO;
use App\Configuracion\Herramientas;
use App\Middlewares\ApiMiddleware;
use App\Servicios\OfertasCatalogoServicio;

/** Prepara los datos públicos que utiliza la búsqueda del catálogo. */
final class CatalogoApiControlador
{
    public function __construct(private MotoDAO $motos, private OfertaDAO $ofertas) {}

    public function buscar(string $termino): never
    {
        $motos = $this->motos->listar($termino);
        $coloresPorMoto = $this->motos->coloresPorMotos(array_column($motos, 'id'));
        $ofertasPorMoto = (new OfertasCatalogoServicio())->agruparPorMoto($this->ofertas->activas());

        $resultados = array_map(static function (array $moto) use ($ofertasPorMoto, $coloresPorMoto): array {
            $id = (int) $moto['id'];
            $oferta = $ofertasPorMoto[$id] ?? null;
            $colores = array_map(static fn (array $color): array => [
                'id' => (int) $color['id'],
                'nombre' => (string) $color['nombre'],
                'codigo_hex' => (string) $color['codigo_hex'],
            ], $coloresPorMoto[$id] ?? []);

            return [
                'id' => $id,
                'marca' => (string) $moto['marca'],
                'modelo' => (string) $moto['modelo'],
                'cilindrada' => (int) $moto['cilindrada'],
                'anio' => (string) $moto['anio'],
                'descripcion' => (string) $moto['descripcion'],
                'imagen' => Herramientas::rutaImagen((string) $moto['imagen']),
                'color' => (string) $moto['color'],
                'colores' => $colores,
                'disponibles' => (int) $moto['disponibles'],
                'precio' => (float) ($oferta['precio_oferta'] ?? $moto['precio']),
                'precio_normal' => $oferta ? (float) $oferta['precio_normal'] : null,
                'en_oferta' => $oferta !== null,
            ];
        }, $motos);

        ApiMiddleware::responder(200, ['datos' => $resultados]);
    }
}
