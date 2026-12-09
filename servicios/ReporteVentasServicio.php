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
        $filas = $this->filas();
        $nombre = 'reporte-ventas-'.date('Ymd-His');

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');

        if (ExportadorExcel::disponible()) {
            $contenido = $this->exportador->generar('Ventas', 'Reporte de ventas - Norcentro', self::ENCABEZADOS, $filas);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="'.$nombre.'.xlsx"');
            header('Content-Length: '.strlen($contenido));
            echo $contenido;
            exit;
        }

        // Respaldo si el servidor no tiene la extensión zip: CSV con BOM UTF-8 (Excel lo abre).
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="'.$nombre.'.csv"');
        $salida = fopen('php://output', 'wb');
        fwrite($salida, "\xEF\xBB\xBF");
        fputcsv($salida, self::ENCABEZADOS, ',', '"', '');
        foreach ($filas as $fila) {
            // Un texto que empieza con =, +, - o @ se antepone con ' para que no se ejecute como fórmula.
            $fila = array_map(
                static fn ($valor) => is_string($valor) && preg_match('/^[=+\-@]/', $valor) === 1 ? "'".$valor : $valor,
                $fila
            );
            fputcsv($salida, $fila, ',', '"', '');
        }
        fclose($salida);
        exit;
    }
}
