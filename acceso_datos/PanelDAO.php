<?php

declare(strict_types=1);

namespace App\AccesoDatos;

use App\Nucleo\ModeloBaseORM;

/** Obtiene los totales y resúmenes que muestra el panel. */
final class PanelDAO extends ModeloBaseORM
{
    public function resumen(): array
    {
        return [
            'motos' => (int) $this->preparar("SELECT COUNT(*) FROM motos WHERE estado='Activo'")->fetchColumn(),
            'disponibles' => (int) $this->preparar("
                SELECT COUNT(*)
                FROM unidades_moto unidad
                JOIN motos moto ON moto.id = unidad.moto_id
                JOIN marcas marca ON marca.id = moto.marca_id
                WHERE unidad.estado = 'Disponible'
                  AND moto.estado = 'Activo'
                  AND marca.estado = 'Activo'
            ")->fetchColumn(),
            'clientes' => (int) $this->preparar("SELECT COUNT(*) FROM clientes WHERE estado='Activo'")->fetchColumn(),
            'ventas' => (int) $this->preparar("SELECT COUNT(*) FROM ventas WHERE estado='Confirmada'")->fetchColumn(),
            'creditos' => (int) $this->preparar("SELECT COUNT(*) FROM creditos WHERE estado='Activo'")->fetchColumn(),
            'cuotas' => (int) $this->preparar("SELECT COUNT(*) FROM cuotas WHERE estado IN ('Pendiente','Vencida')")->fetchColumn(),
            'ofertas' => (int) $this->preparar("SELECT COUNT(*) FROM ofertas WHERE estado='Activa' AND CURDATE() BETWEEN fecha_inicio AND fecha_fin")->fetchColumn(),
        ];
    }
    /** Indicadores del administrador; el periodo afecta únicamente las ventas. */
    public function analitica(int $meses): array
    {
        $meses = in_array($meses, [3, 6, 12], true) ? $meses : 6;
        $hoy = new \DateTimeImmutable('today');
        $fin = $hoy->modify('+1 day');
        $inicio = $hoy->modify('first day of this month')->modify('-'.($meses - 1).' months');
        $param = ['inicio' => $inicio->format('Y-m-d'), 'fin' => $fin->format('Y-m-d')];
        $ventas = $this->obtenerTodos("SELECT DATE_FORMAT(fecha, '%Y-%m') mes, COUNT(*) cantidad, SUM(total) monto
            FROM ventas WHERE estado='Confirmada' AND fecha >= :inicio AND fecha < :fin GROUP BY mes ORDER BY mes", $param);
        $serie = [];
        for ($i = 0; $i < $meses; $i++) {
            $mes = $inicio->modify('+'.$i.' months')->format('Y-m');
            $serie[$mes] = ['mes' => $mes, 'cantidad' => 0, 'monto' => 0];
        }
        foreach ($ventas as $fila) { $serie[$fila['mes']] = $fila; }
        $inventario = ['Disponible' => 0, 'Reservada' => 0, 'Vendida' => 0];
        foreach ($this->obtenerTodos("SELECT u.estado, COUNT(*) cantidad FROM unidades_moto u JOIN motos m ON m.id=u.moto_id
            JOIN marcas ma ON ma.id=m.marca_id WHERE m.estado='Activo' AND ma.estado='Activo' GROUP BY u.estado") as $fila) {
            $inventario[$fila['estado']] = (int) $fila['cantidad'];
        }
        $criticos = $this->obtenerTodos("SELECT m.id, m.modelo, ma.nombre marca, COUNT(u.id) stock FROM motos m
            JOIN marcas ma ON ma.id=m.marca_id LEFT JOIN unidades_moto u ON u.moto_id=m.id AND u.estado='Disponible'
            WHERE m.estado='Activo' AND ma.estado='Activo' GROUP BY m.id,m.modelo,ma.nombre HAVING COUNT(u.id)<=1 ORDER BY stock,m.modelo");
        $cuotas = $this->obtenerUno("SELECT COALESCE(SUM(GREATEST(q.monto-q.pagado,0)),0) saldo,
            COALESCE(SUM(CASE WHEN q.fecha_vencimiento<CURDATE() THEN 1 ELSE 0 END),0) vencidas,
            COALESCE(SUM(CASE WHEN q.fecha_vencimiento BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 1 ELSE 0 END),0) proximas
            FROM cuotas q JOIN creditos c ON c.id=q.credito_id WHERE c.estado='Activo' AND q.estado IN ('Pendiente','Vencida') AND q.pagado<q.monto");
        $ranking = $this->obtenerTodos("SELECT m.id,m.modelo,m.imagen,ma.nombre marca,COUNT(*) cantidad FROM ventas v
            JOIN unidades_moto u ON u.id=v.unidad_id JOIN motos m ON m.id=u.moto_id JOIN marcas ma ON ma.id=m.marca_id
            WHERE v.estado='Confirmada' AND v.fecha>=:inicio AND v.fecha<:fin GROUP BY m.id,m.modelo,m.imagen,ma.nombre ORDER BY cantidad DESC,m.id LIMIT 5", $param);
        return ['meses'=>$meses, 'serie'=>array_values($serie), 'inventario'=>$inventario, 'criticos'=>$criticos, 'cuotas'=>$cuotas, 'ranking'=>$ranking,
            'monto'=>array_sum(array_column($serie, 'monto')), 'ventas'=>array_sum(array_column($serie, 'cantidad'))];
    }
}
