<?php

declare(strict_types=1);

namespace App\Servicios;

/**
 * Envía reportes tabulares como Excel y usa CSV como respaldo cuando PHP no
 * dispone de la extensión zip. Los valores se tratan como texto para impedir
 * fórmulas al abrir el archivo en una hoja de cálculo.
 */
final class ReporteTabularServicio
{
    public function __construct(private ExportadorExcel $exportador) {}

    /**
     * @param list<string> $encabezados
     * @param list<list<string|int|float|null>> $filas
     */
    public function descargar(
        string $nombreArchivo,
        string $nombreHoja,
        string $titulo,
        array $encabezados,
        array $filas
    ): never {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        $nombre = $nombreArchivo.'-'.date('Ymd-His');

        if (ExportadorExcel::disponible()) {
            $contenido = $this->exportador->generar($nombreHoja, $titulo, $encabezados, $filas);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="'.$nombre.'.xlsx"');
            header('Content-Length: '.strlen($contenido));
            echo $contenido;
            exit;
        }

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="'.$nombre.'.csv"');
        $salida = fopen('php://output', 'wb');
        fwrite($salida, "\xEF\xBB\xBF");
        fputcsv($salida, $encabezados, ',', '"', '');
        foreach ($filas as $fila) {
            fputcsv($salida, array_map([$this, 'protegerFormula'], $fila), ',', '"', '');
        }
        fclose($salida);
        exit;
    }

    private function protegerFormula(string|int|float|null $valor): string|int|float|null
    {
        return is_string($valor) && preg_match('/^[=+\-@]/', $valor) === 1
            ? "'".$valor
            : $valor;
    }
}
