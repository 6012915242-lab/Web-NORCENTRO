<?php

declare(strict_types=1);

namespace App\Controladores;

use App\AccesoDatos\UsuarioDAO;
use App\Configuracion\Herramientas;
use DomainException;
use PDOException;

final class UsuarioControlador
{
    public function __construct(private UsuarioDAO $usuarios) {}

    public function guardar(array $post, int $actor): never
    {
        try {
            if (! $this->usuarios->gestionDisponible()) throw new DomainException('Falta instalar la actualización de usuarios en la base de datos.');
            $id = filter_var($post['id'] ?? 0, FILTER_VALIDATE_INT);
            $nombre = trim((string) ($post['nombre'] ?? ''));
            $usuario = trim((string) ($post['usuario'] ?? ''));
            $rol = (string) ($post['rol'] ?? '');
            $estado = (string) ($post['estado'] ?? 'Activo');
            $clave = (string) ($post['clave'] ?? '');
            if ($id === false || $id < 0 || mb_strlen($nombre) < 3 || mb_strlen($nombre) > 120
                || ! in_array($rol, ['Administrador', 'Vendedor'], true)
                || ! in_array($estado, ['Activo', 'Inactivo'], true)) {
                throw new DomainException('Revisa el nombre, rol y estado del usuario.');
            }
            if ($id === 0 && ! preg_match('/^[A-Za-z0-9._-]{3,50}$/', $usuario)) {
                throw new DomainException('El usuario debe tener de 3 a 50 letras, números, puntos, guiones o guiones bajos.');
            }
            if (($id === 0 || $clave !== '') && (strlen($clave) < 12 || strlen($clave) > 72)) {
                throw new DomainException('La contraseña inicial debe tener de 12 a 72 caracteres.');
            }
            if ($id === $actor && $clave !== '') {
                throw new DomainException('Usa la opción Cambiar mi contraseña para modificar tu propia clave.');
            }
            $this->usuarios->guardarGestion(compact('id', 'nombre', 'usuario', 'rol', 'estado', 'clave'), $actor);
            Herramientas::mostrarAviso('success', 'Usuario guardado correctamente.');
        } catch (DomainException $error) {
            Herramientas::mostrarAviso('error', $error->getMessage());
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? 0) == 1062 || $error->getCode() === '23000') {
                Herramientas::mostrarAviso('error', 'El nombre de usuario ya está registrado.');
            } else {
                throw $error;
            }
        }
        Herramientas::redirigir('usuarios');
    }

    public function cambiarClave(array $post, int $actor): never
    {
        try {
            $nueva = (string) ($post['nueva'] ?? '');
            if (! hash_equals($nueva, (string) ($post['confirmacion'] ?? ''))) throw new DomainException('Las contraseñas nuevas no coinciden.');
            $this->usuarios->cambiarClavePropia($actor, (string) ($post['actual'] ?? ''), $nueva);
            Herramientas::mostrarAviso('success', 'Contraseña actualizada.');
            Herramientas::redirigir('dashboard');
        } catch (DomainException $error) {
            Herramientas::mostrarAviso('error', $error->getMessage());
            Herramientas::redirigir('cambiar_clave');
        }
    }
}
