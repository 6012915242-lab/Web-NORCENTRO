<?php

declare(strict_types=1);

namespace App\AccesoDatos;

use App\Nucleo\ModeloBaseORM;
use PDO;

/** Guarda y consulta búsquedas vinculadas a un usuario. */
final class ConsultaGuardadaDAO extends ModeloBaseORM
{
    public function crear(int $usuarioId, string $termino): int
    {
        $this->preparar(
            'INSERT INTO consultas_guardadas (usuario_id, termino, creado_en) VALUES (:usuario, :termino, CURRENT_TIMESTAMP)',
            ['usuario' => $usuarioId, 'termino' => $termino]
        );

        return (int) $this->conexion->lastInsertId();
    }

    public function listarDeUsuario(int $usuarioId): array
    {
        return $this->preparar(
            'SELECT id, termino, creado_en FROM consultas_guardadas WHERE usuario_id = :usuario ORDER BY id DESC LIMIT 50',
            ['usuario' => $usuarioId]
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerDeUsuario(int $id, int $usuarioId): ?array
    {
        $consulta = $this->preparar(
            'SELECT id, termino, creado_en FROM consultas_guardadas WHERE id = :id AND usuario_id = :usuario',
            ['id' => $id, 'usuario' => $usuarioId]
        );
        $fila = $consulta->fetch(PDO::FETCH_ASSOC);

        return $fila === false ? null : $fila;
    }

    public function eliminarDeUsuario(int $id, int $usuarioId): bool
    {
        $consulta = $this->preparar(
            'DELETE FROM consultas_guardadas WHERE id = :id AND usuario_id = :usuario',
            ['id' => $id, 'usuario' => $usuarioId]
        );

        return $consulta->rowCount() > 0;
    }
}
