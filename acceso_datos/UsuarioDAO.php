<?php

declare(strict_types=1);

namespace App\AccesoDatos;

use App\Modelos\Usuario;
use App\Nucleo\ModeloBaseORM;

/** Gestiona credenciales, bloqueos e intentos de acceso. */
final class UsuarioDAO extends ModeloBaseORM
{
    public function idRolPorNombre(string $nombreRol): ?int
    {
        $registro = $this->obtenerUno(
            'SELECT id FROM roles WHERE nombre = :nombre LIMIT 1',
            ['nombre' => $nombreRol]
        );

        return $registro === null ? null : (int) $registro['id'];
    }

    public function crear(
        int $rolId,
        string $nombreUsuario,
        string $passwordHash,
        string $nombre
    ): int {
        $this->ejecutar(
            'INSERT INTO usuarios (rol_id, usuario, password_hash, nombre)
             VALUES (:rol_id, :usuario, :password_hash, :nombre)',
            [
                'rol_id' => $rolId,
                'usuario' => $nombreUsuario,
                'password_hash' => $passwordHash,
                'nombre' => $nombre,
            ]
        );

        return $this->ultimoIdInsertado();
    }

    public function buscarActivo(string $nombreUsuario): ?Usuario
    {
        return $this->hidratarEntidad(
            Usuario::class,
            'SELECT u.*, r.nombre AS rol,
                    (u.bloqueado_hasta IS NOT NULL AND u.bloqueado_hasta > NOW()) AS bloqueado_actual
             FROM usuarios u
             INNER JOIN roles r ON r.id = u.rol_id
             WHERE u.usuario = :usuario
               AND u.estado = "Activo"
             LIMIT 1',
            ['usuario' => $nombreUsuario]
        );
    }

    /** Bloquea la cuenta durante 2 minutos al llegar a cinco fallos. */
    public function registrarFallo(int $usuarioId): void
    {
        $this->ejecutar(
            'UPDATE usuarios
             SET bloqueado_hasta = CASE
                     WHEN intentos_fallidos + 1 >= 5 THEN DATE_ADD(NOW(), INTERVAL 2 MINUTE)
                     ELSE bloqueado_hasta
                 END,
                 intentos_fallidos = intentos_fallidos + 1
             WHERE id = :id',
            ['id' => $usuarioId]
        );
    }

    public function registrarAccesoCorrecto(int $usuarioId): void
    {
        $this->ejecutar(
            'UPDATE usuarios
             SET intentos_fallidos = 0,
                 bloqueado_hasta = NULL,
                 ultimo_acceso = NOW()
             WHERE id = :id',
            ['id' => $usuarioId]
        );
    }

    public function registrarIntento(
        string $nombreUsuario,
        string $direccionIp,
        bool $exitoso,
        string $motivo
    ): void {
        $this->ejecutar(
            'INSERT INTO intentos_acceso
                (usuario, direccion_ip, exitoso, motivo)
             VALUES
                (:usuario, :direccion_ip, :exitoso, :motivo)',
            [
                'usuario' => mb_substr($nombreUsuario, 0, 50),
                'direccion_ip' => mb_substr($direccionIp, 0, 45),
                'exitoso' => $exitoso ? 1 : 0,
                'motivo' => mb_substr($motivo, 0, 120),
            ]
        );
    }
    public function listarGestion(): array
    {
        return $this->obtenerTodos('SELECT u.id, u.usuario, u.nombre, u.estado, r.nombre AS rol FROM usuarios u JOIN roles r ON r.id = u.rol_id ORDER BY u.nombre, u.id');
    }

    public function guardarGestion(array $datos, int $actor): void
    {
        $this->ejecutarEnTransaccion(function () use ($datos, $actor): void {
            $bloqueo = $this->conexion->getAttribute(\PDO::ATTR_DRIVER_NAME) === 'sqlite' ? '' : ' FOR UPDATE';
            $usuarios = $this->preparar('SELECT u.id, u.estado, r.nombre AS rol FROM usuarios u JOIN roles r ON r.id = u.rol_id ORDER BY u.id'.$bloqueo)->fetchAll();
            $id = (int) ($datos['id'] ?? 0);
            $actual = null;
            foreach ($usuarios as $usuario) {
                if ((int) $usuario['id'] === $id) $actual = $usuario;
            }
            if ($id > 0 && $actual === null) throw new \DomainException('El usuario no existe.');
            if ($id === $actor && ($datos['estado'] !== 'Activo' || $datos['rol'] !== 'Administrador')) {
                throw new \DomainException('No puedes desactivar ni quitar tu propio rol de administrador.');
            }
            if ($actual && $actual['estado'] === 'Activo' && $actual['rol'] === 'Administrador'
                && ($datos['estado'] !== 'Activo' || $datos['rol'] !== 'Administrador')) {
                $administradores = array_filter($usuarios, fn ($u) => $u['estado'] === 'Activo' && $u['rol'] === 'Administrador');
                if (count($administradores) <= 1) throw new \DomainException('Debe quedar al menos un administrador activo.');
            }
            $rol = $this->idRolPorNombre($datos['rol']);
            if (! $rol) throw new \DomainException('El rol seleccionado no está disponible.');
            if ($id === 0) {
                $this->ejecutar(
                    'INSERT INTO usuarios (rol_id, usuario, password_hash, nombre, estado, debe_cambiar_clave) VALUES (:rol, :usuario, :clave, :nombre, :estado, 1)',
                    ['rol' => $rol, 'usuario' => $datos['usuario'], 'clave' => password_hash($datos['clave'], PASSWORD_DEFAULT), 'nombre' => $datos['nombre'], 'estado' => 'Activo']
                );
                return;
            }
            $this->ejecutar(
                'UPDATE usuarios SET rol_id = :rol, nombre = :nombre, estado = :estado WHERE id = :id',
                ['rol' => $rol, 'nombre' => $datos['nombre'], 'estado' => $datos['estado'], 'id' => $id]
            );
            if ($datos['clave'] !== '') {
                $this->ejecutar(
                    'UPDATE usuarios SET password_hash = :clave, debe_cambiar_clave = 1, intentos_fallidos = 0, bloqueado_hasta = NULL WHERE id = :id',
                    ['clave' => password_hash($datos['clave'], PASSWORD_DEFAULT), 'id' => $id]
                );
            }
            if ($datos['estado'] !== 'Activo' || $datos['clave'] !== '' || $datos['rol'] !== $actual['rol']) {
                $this->ejecutar('UPDATE sesiones_usuario SET revocada_en = CURRENT_TIMESTAMP WHERE usuario_id = :id AND revocada_en IS NULL', ['id' => $id]);
            }
        });
    }

    public function gestionDisponible(): bool
    {
        try {
            $this->conexion->query('SELECT debe_cambiar_clave FROM usuarios WHERE 1 = 0');
            return true;
        } catch (\PDOException $error) {
            return false;
        }
    }

    public function necesitaCambioClave(int $id): bool
    {
        if (! $this->gestionDisponible()) return false;
        return (bool) $this->preparar('SELECT debe_cambiar_clave FROM usuarios WHERE id = :id', ['id' => $id])->fetchColumn();
    }

    public function cambiarClavePropia(int $id, string $actual, string $nueva): void
    {
        $fila = $this->obtenerUno('SELECT password_hash FROM usuarios WHERE id = :id AND estado = :estado', ['id' => $id, 'estado' => 'Activo']);
        if (! $fila || ! password_verify($actual, $fila['password_hash'])) throw new \DomainException('La contraseña actual no es correcta.');
        if (strlen($nueva) < 12 || strlen($nueva) > 72 || $nueva === $actual) throw new \DomainException('La nueva contraseña debe tener entre 12 y 72 caracteres y ser distinta.');
        $this->ejecutar('UPDATE usuarios SET password_hash = :hash, debe_cambiar_clave = 0, password_cambiado_en = CURRENT_TIMESTAMP WHERE id = :id', ['hash' => password_hash($nueva, PASSWORD_DEFAULT), 'id' => $id]);
        $this->ejecutar('UPDATE sesiones_usuario SET revocada_en = CURRENT_TIMESTAMP WHERE usuario_id = :id AND revocada_en IS NULL AND identificador_hash <> :hash', ['id' => $id, 'hash' => hash('sha256', session_id())]);
    }

}
