<?php

declare(strict_types=1);

namespace App\Servicios;

use App\AccesoDatos\VentaDAO;

/**
 * Reporte de ventas exportable a Excel.
 *
 * Usa la misma consulta preparada que la tabla de la página Ventas (VentaDAO::listar),
 * por lo que el archivo muestra exactamente lo que el usuario autorizado ve en pantalla.
 */
final class ReporteVentasServicio
{
    private const ENCABEZADOS = [
        'N.º venta', 'Fecha', 'Cliente', 'DNI', 'Marca', 'Modelo', 'N.º de serie',
        'Modalidad', 'Precio (S/)', 'Descuento (S/)', 'Recargo crédito (S/)', 'Total (S/)', 'Registrado por',
    ];

    public function __construct(
        private VentaDAO $ventas,
        private ExportadorExcel $exportador
    ) {}

    /** @return list<list<string|int|float>> */
    public function filas(): array
    {
        $filas = [];
        foreach ($this->ventas->listar() as $venta) {
            $recargo = (float) ($venta['recargo_credito'] ?? 0);
            $fecha = strtotime((string) ($venta['fecha'] ?? ''));
            $filas[] = [
                (int) $venta['id'],
                $fecha !== false ? date('d/m/Y', $fecha) : '',
                trim(($venta['nombres'] ?? '').' '.($venta['apellidos'] ?? '')),
                (string) ($venta['dni'] ?? ''),
                (string) ($venta['marca'] ?? ''),
                (string) ($venta['modelo'] ?? ''),
                (string) ($venta['codigo_serie'] ?? ''),
                (string) ($venta['modalidad'] ?? ''),
                round((float) ($venta['precio'] ?? 0), 2),
                round((float) ($venta['descuento'] ?? 0), 2),
                round($recargo, 2),
                round((float) ($venta['total'] ?? 0) + $recargo, 2),
                (string) ($venta['vendedor'] ?? ''),
            ];
        }

        return $filas;
    }

    /** Envía el archivo al navegador como descarga y termina la petición. */
    public function descargar(): never
    {
        (new ReporteTabularServicio($this->exportador))->descargar(
            'reporte-ventas',
            'Ventas',
            'Reporte de ventas - Norcentro',
            self::ENCABEZADOS,
            $this->filas()
        );
    }
}
