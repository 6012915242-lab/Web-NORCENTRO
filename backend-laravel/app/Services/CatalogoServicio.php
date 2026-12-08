<?php

namespace App\Services;

use App\Models\Moto;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class CatalogoServicio
{
    private function consultaPublica(): Builder
    {
        return Moto::query()
            ->where('estado', 'Activo')
            ->whereHas('marca', static fn (Builder $consulta) => $consulta->where('estado', 'Activo'))
            ->with(['marca:id,nombre,estado', 'colores.imagenes', 'imagenes'])
            ->withCount(['unidades as disponibles' => static function (Builder $consulta): void {
                $consulta->where('estado', 'Disponible');
            }]);
    }

    public function listar(string $buscar = ''): LengthAwarePaginator
    {
        return $this->consultaPublica()
            ->when($buscar !== '', static function (Builder $consulta) use ($buscar): void {
                $termino = '%'.$buscar.'%';

                $consulta->where(static function (Builder $filtro) use ($termino): void {
                    $filtro->where('modelo', 'like', $termino)
                        ->orWhereHas('marca', static function (Builder $marca) use ($termino): void {
                            $marca->where('nombre', 'like', $termino);
                        });
                });
            })
            ->orderBy('modelo')
            ->paginate(20)
            ->through(fn (Moto $moto): Moto => $this->limitarDatosPublicos($moto));
    }

    public function obtener(int $id): Moto
    {
        return $this->limitarDatosPublicos($this->consultaPublica()->findOrFail($id));
    }

    /** Solo expone campos necesarios para el catálogo, aunque se agreguen columnas internas. */
    private function limitarDatosPublicos(Moto $moto): Moto
    {
        $moto->setVisible([
            'id', 'modelo', 'cilindrada', 'color', 'precio', 'descripcion', 'anio',
            'imagen', 'disponibles', 'marca', 'colores', 'imagenes',
        ]);
        $moto->marca?->setVisible(['id', 'nombre']);
        foreach ($moto->colores as $color) {
            $color->setVisible(['id', 'nombre', 'codigo_hex', 'imagenes']);
            foreach ($color->imagenes as $imagen) {
                $imagen->setVisible(['id', 'ruta', 'texto_alt', 'orden']);
            }
        }
        foreach ($moto->imagenes as $imagen) {
            $imagen->setVisible(['id', 'ruta', 'texto_alt', 'orden', 'es_principal']);
        }

        return $moto;
    }
}
