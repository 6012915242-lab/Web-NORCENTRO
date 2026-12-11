<?php

declare(strict_types=1);

namespace App\AccesoDatos;

use App\Nucleo\ModeloBaseORM;
use DateTimeImmutable;

/**
 * Consultas utilizadas para obtener los indicadores
 * y estadísticas del panel de administración.
 */
final class PanelDAO extends ModeloBaseORM
{
    /**
     * Obtiene los totales generales del sistema.
     */
    public function resumen(): array
    {
        return [
            'motos' => $this->contar("
                SELECT COUNT(*)
                FROM motos
                WHERE estado = 'Activo'
            "),

            'disponibles' => $this->contar("
                SELECT COUNT(*)
                FROM unidades_moto AS unidad
                INNER JOIN motos AS moto
                    ON moto.id = unidad.moto_id
                INNER JOIN marcas AS marca
                    ON marca.id = moto.marca_id
                WHERE unidad.estado = 'Disponible'
                    AND moto.estado = 'Activo'
                    AND marca.estado = 'Activo'
            "),

            'clientes' => $this->contar("
                SELECT COUNT(*)
                FROM clientes
                WHERE estado = 'Activo'
            "),

            'ventas' => $this->contar("
                SELECT COUNT(*)
                FROM ventas
                WHERE estado = 'Confirmada'
            "),

            'creditos' => $this->contar("
                SELECT COUNT(*)
                FROM creditos
                WHERE estado = 'Activo'
            "),

            'cuotas' => $this->contar("
                SELECT COUNT(*)
                FROM cuotas
                WHERE estado IN ('Pendiente', 'Vencida')
            "),

            'ofertas' => $this->contar("
                SELECT COUNT(*)
                FROM ofertas
                WHERE estado = 'Activa'
                    AND CURDATE() BETWEEN fecha_inicio AND fecha_fin
            ")
        ];
    }


    /**
     * Prepara los indicadores del panel de administración.
     * El periodo seleccionado solamente afecta las ventas
     * y el ranking de motocicletas.
     */
    public function analitica(int $meses): array
    {
        // Solo se permiten periodos de 3, 6 o 12 meses.
        if (!in_array($meses, [3, 6, 12], true)) {
            $meses = 6;
        }

        $hoy = new DateTimeImmutable('today');

        $inicio = $hoy
            ->modify('first day of this month')
            ->modify('-' . ($meses - 1) . ' months');

        $fin = $hoy->modify('+1 day');

        // Consultas principales del panel.
        $serie = $this->obtenerVentasPorMes(
            $inicio,
            $fin,
            $meses
        );

        $inventario = $this->obtenerEstadoInventario();

        $modelosCriticos = $this->obtenerModelosCriticos();

        $cuotas = $this->obtenerEstadoCuotas();

        $ranking = $this->obtenerRanking(
            $inicio,
            $fin
        );

        // Calculamos los totales a partir de la serie mensual.
        $montoTotal = array_sum(
            array_column($serie, 'monto')
        );

        $cantidadVentas = array_sum(
            array_column($serie, 'cantidad')
        );

        return [
            'meses' => $meses,
            'serie' => $serie,
            'inventario' => $inventario,
            'criticos' => $modelosCriticos,
            'cuotas' => $cuotas,
            'ranking' => $ranking,
            'monto' => $montoTotal,
            'ventas' => $cantidadVentas
        ];
    }


    /**
     * Cuenta los registros de una consulta SQL.
     */
    private function contar(string $sql): int
    {
        return (int) $this->preparar($sql)->fetchColumn();
    }


    /**
     * Obtiene las ventas agrupadas por mes y completa
     * los meses sin movimientos con valores en cero.
     */
    private function obtenerVentasPorMes(
        DateTimeImmutable $inicio,
        DateTimeImmutable $fin,
        int $meses
    ): array {

        $parametros = [
            'inicio' => $inicio->format('Y-m-d'),
            'fin' => $fin->format('Y-m-d')
        ];

        $ventasRegistradas = $this->obtenerTodos("
            SELECT
                DATE_FORMAT(fecha, '%Y-%m') AS mes,
                COUNT(*) AS cantidad,
                SUM(total) AS monto
            FROM ventas
            WHERE estado = 'Confirmada'
                AND fecha >= :inicio
                AND fecha < :fin
            GROUP BY mes
            ORDER BY mes
        ", $parametros);

        $serie = [];

        // Creamos todos los meses del periodo seleccionado.
        for ($i = 0; $i < $meses; $i++) {

            $fechaMes = $inicio
                ->modify('+' . $i . ' months')
                ->format('Y-m');

            $serie[$fechaMes] = [
                'mes' => $fechaMes,
                'cantidad' => 0,
                'monto' => 0
            ];
        }

        // Incorporamos los resultados obtenidos de la base de datos.
        foreach ($ventasRegistradas as $venta) {

            $serie[$venta['mes']] = $venta;
        }

        return array_values($serie);
    }


    /**
     * Consulta la cantidad de unidades según su estado.
     */
    private function obtenerEstadoInventario(): array
    {
        $inventario = [
            'Disponible' => 0,
            'Reservada' => 0,
            'Vendida' => 0
        ];

        $resultados = $this->obtenerTodos("
            SELECT
                unidad.estado,
                COUNT(*) AS cantidad
            FROM unidades_moto AS unidad
            INNER JOIN motos AS moto
                ON moto.id = unidad.moto_id
            INNER JOIN marcas AS marca
                ON marca.id = moto.marca_id
            WHERE moto.estado = 'Activo'
                AND marca.estado = 'Activo'
            GROUP BY unidad.estado
        ");

        foreach ($resultados as $fila) {

            $inventario[$fila['estado']] = (int) $fila['cantidad'];
        }

        return $inventario;
    }


    /**
     * Identifica motocicletas que necesitan reposición.
     * Se consideran críticas las que tienen una o ninguna
     * unidad disponible.
     */
    private function obtenerModelosCriticos(): array
    {
        return $this->obtenerTodos("
            SELECT
                moto.id,
                moto.modelo,
                marca.nombre AS marca,
                COUNT(unidad.id) AS stock
            FROM motos AS moto
            INNER JOIN marcas AS marca
                ON marca.id = moto.marca_id
            LEFT JOIN unidades_moto AS unidad
                ON unidad.moto_id = moto.id
                AND unidad.estado = 'Disponible'
            WHERE moto.estado = 'Activo'
                AND marca.estado = 'Activo'
            GROUP BY
                moto.id,
                moto.modelo,
                marca.nombre
            HAVING COUNT(unidad.id) <= 1
            ORDER BY
                stock ASC,
                moto.modelo ASC
        ");
    }


    /**
     * Calcula los saldos pendientes y las cuotas
     * vencidas o próximas a vencer.
     */
    private function obtenerEstadoCuotas(): array
    {
        return $this->obtenerUno("
            SELECT
                COALESCE(
                    SUM(GREATEST(cuota.monto - cuota.pagado, 0)),
                    0
                ) AS saldo,

                COALESCE(
                    SUM(
                        CASE
                            WHEN cuota.fecha_vencimiento < CURDATE()
                            THEN 1
                            ELSE 0
                        END
                    ),
                    0
                ) AS vencidas,

                COALESCE(
                    SUM(
                        CASE
                            WHEN cuota.fecha_vencimiento
                                BETWEEN CURDATE()
                                AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                            THEN 1
                            ELSE 0
                        END
                    ),
                    0
                ) AS proximas

            FROM cuotas AS cuota
            INNER JOIN creditos AS credito
                ON credito.id = cuota.credito_id

            WHERE credito.estado = 'Activo'
                AND cuota.estado IN ('Pendiente', 'Vencida')
                AND cuota.pagado < cuota.monto
        ");
    }


    /**
     * Obtiene las cinco motocicletas con mayor cantidad
     * de ventas dentro del periodo seleccionado.
     */
    private function obtenerRanking(
        DateTimeImmutable $inicio,
        DateTimeImmutable $fin
    ): array {

        $parametros = [
            'inicio' => $inicio->format('Y-m-d'),
            'fin' => $fin->format('Y-m-d')
        ];

        return $this->obtenerTodos("
            SELECT
                moto.id,
                moto.modelo,
                moto.imagen,
                marca.nombre AS marca,
                COUNT(*) AS cantidad

            FROM ventas AS venta
            INNER JOIN unidades_moto AS unidad
                ON unidad.id = venta.unidad_id
            INNER JOIN motos AS moto
                ON moto.id = unidad.moto_id
            INNER JOIN marcas AS marca
                ON marca.id = moto.marca_id

            WHERE venta.estado = 'Confirmada'
                AND venta.fecha >= :inicio
                AND venta.fecha < :fin

            GROUP BY
                moto.id,
                moto.modelo,
                moto.imagen,
                marca.nombre

            ORDER BY
                cantidad DESC,
                moto.id

            LIMIT 5
        ", $parametros);
    }
}
