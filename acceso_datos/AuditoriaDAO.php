<?php

declare(strict_types=1);

namespace App\AccesoDatos;

use App\Nucleo\ModeloBaseORM;

/** Persiste eventos de seguridad y trazabilidad del sistema. */
final class AuditoriaDAO extends ModeloBaseORM
{
    public function registrar(array $evento): void
    {
        $this->ejecutar(
            'INSERT INTO auditoria_seguridad
                (usuario_id, accion, recurso, metodo_http, direccion_ip, resultado, datos)
             VALUES
                (:usuario_id, :accion, :recurso, :metodo_http, :direccion_ip, :resultado, :datos)',
            $evento
        );
    }

    /** @return list<array<string, mixed>> Los últimos eventos para el reporte administrativo. */
    public function listarParaReporte(int $limite = 5000): array
    {
        $limite = max(1, min(5000, $limite));

        return $this->obtenerTodos(
            'SELECT a.id, a.creado_en, a.accion, a.recurso, a.metodo_http,
                    a.direccion_ip, a.resultado, u.usuario, u.nombre AS nombre_usuario
             FROM auditoria_seguridad a
             LEFT JOIN usuarios u ON u.id = a.usuario_id
             ORDER BY a.id DESC
             LIMIT '.$limite
        );
    }
}
