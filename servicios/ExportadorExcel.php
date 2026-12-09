<?php

declare(strict_types=1);

namespace App\Servicios;

use RuntimeException;
use ZipArchive;

/**
 * Genera un libro de Excel (.xlsx) de una sola hoja sin librerías externas.
 *
 * Un .xlsx es un ZIP con archivos XML (formato Office Open XML). Los textos se
 * escriben como "inlineStr" y se escapan, por lo que nunca se interpretan como
 * fórmulas (evita la inyección de fórmulas en hojas de cálculo).
 */
final class ExportadorExcel
{
    public static function disponible(): bool
    {
        return class_exists(ZipArchive::class);
    }

    /**
     * @param  list<string>  $encabezados
     * @param  list<list<string|int|float|null>>  $filas
     * @return string Contenido binario del archivo .xlsx
     */
    public function generar(string $nombreHoja, string $titulo, array $encabezados, array $filas): string
    {
        if (! self::disponible()) {
            throw new RuntimeException('La extensión zip de PHP no está habilitada.');
        }

        $archivoTemporal = tempnam(sys_get_temp_dir(), 'xlsx');
        if ($archivoTemporal === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal del reporte.');
        }

        try {
            $zip = new ZipArchive();
            if ($zip->open($archivoTemporal, ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('No se pudo crear el archivo del reporte.');
            }
            $zip->addFromString('[Content_Types].xml', $this->tiposContenido());
            $zip->addFromString('_rels/.rels', $this->relacionesRaiz());
            $zip->addFromString('xl/workbook.xml', $this->libro($nombreHoja));
            $zip->addFromString('xl/_rels/workbook.xml.rels', $this->relacionesLibro());
            $zip->addFromString('xl/styles.xml', $this->estilos());
            $zip->addFromString('xl/worksheets/sheet1.xml', $this->hoja($titulo, $encabezados, $filas));
            $zip->close();

            $contenido = file_get_contents($archivoTemporal);
            if ($contenido === false) {
                throw new RuntimeException('No se pudo leer el archivo del reporte.');
            }

            return $contenido;
        } finally {
            @unlink($archivoTemporal);
        }
    }

    /** @param  list<string>  $encabezados  @param  list<list<string|int|float|null>>  $filas */
    private function hoja(string $titulo, array $encabezados, array $filas): string
    {
        $columnas = max(1, count($encabezados));
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetViews><sheetView workbookViewId="0"><pane ySplit="3" topLeftCell="A4" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            .'<cols>';
        for ($i = 1; $i <= $columnas; $i++) {
            $xml .= '<col min="'.$i.'" max="'.$i.'" width="18" customWidth="1"/>';
        }
        $xml .= '</cols><sheetData>';

        // Fila 1: título del reporte; fila 2: fecha de generación; fila 3: encabezados.
        $xml .= '<row r="1">'.$this->celdaTexto('A1', $titulo, 1).'</row>';
        $xml .= '<row r="2">'.$this->celdaTexto('A2', 'Generado el '.date('d/m/Y H:i'), 0).'</row>';
        $xml .= '<row r="3">';
        foreach (array_values($encabezados) as $indice => $encabezado) {
            $xml .= $this->celdaTexto($this->columna($indice).'3', $encabezado, 2);
        }
        $xml .= '</row>';

        $numeroFila = 4;
        foreach ($filas as $fila) {
            $xml .= '<row r="'.$numeroFila.'">';
            foreach (array_values($fila) as $indice => $valor) {
                $referencia = $this->columna($indice).$numeroFila;
                $xml .= (is_int($valor) || is_float($valor))
                    ? '<c r="'.$referencia.'" s="3"><v>'.$valor.'</v></c>'
                    : $this->celdaTexto($referencia, (string) ($valor ?? ''), 0);
            }
            $xml .= '</row>';
            $numeroFila++;
        }

        $xml .= '</sheetData>';
        if ($filas !== []) {
            $ultimaColumna = $this->columna($columnas - 1);
            $xml .= '<autoFilter ref="A3:'.$ultimaColumna.($numeroFila - 1).'"/>';
        }

        return $xml.'</worksheet>';
    }

    private function celdaTexto(string $referencia, string $texto, int $estilo): string
    {
        // Quita caracteres de control que invalidarían el XML.
        $limpio = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $texto) ?? '';

        return '<c r="'.$referencia.'" t="inlineStr" s="'.$estilo.'"><is><t xml:space="preserve">'
            .htmlspecialchars($limpio, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</t></is></c>';
    }

    /** Convierte 0 -> A, 1 -> B, ..., 26 -> AA. */
    private function columna(int $indice): string
    {
        $letras = '';
        $indice++;
        while ($indice > 0) {
            $resto = ($indice - 1) % 26;
            $letras = chr(65 + $resto).$letras;
            $indice = intdiv($indice - 1, 26);
        }

        return $letras;
    }

    private function tiposContenido(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private function relacionesRaiz(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private function libro(string $nombreHoja): string
    {
        $nombre = mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/u', ' ', $nombreHoja) ?: 'Reporte', 0, 31);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="'.htmlspecialchars($nombre, ENT_XML1 | ENT_QUOTES, 'UTF-8').'" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';
    }

    private function relacionesLibro(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    /** Estilos: 0 normal, 1 título, 2 encabezado (negrita con fondo), 3 número con 2 decimales. */
    private function estilos(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.00"/></numFmts>'
            .'<fonts count="3">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="14"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="3">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF1F2937"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="4">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="2" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }
}
