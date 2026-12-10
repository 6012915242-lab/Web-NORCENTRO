<?php

declare(strict_types=1);

namespace App\Controladores;

use App\AccesoDatos\SesionDAO;
use App\AccesoDatos\UsuarioDAO;
use App\Configuracion\Herramientas;
use App\Middlewares\SeguridadMiddleware;
use App\Servicios\AutenticacionServicio;
use DomainException;

/** Coordina la sesión HTTP y delega las credenciales al servicio. */
final class SesionControlador
{
    private AutenticacionServicio $servicioAutenticacion;

    public function __construct(
        private UsuarioDAO $usuarioDAO,
        private SesionDAO $sesionDAO,
        ?AutenticacionServicio $servicioAutenticacion = null
    ) {
        $this->servicioAutenticacion = $servicioAutenticacion ?? new AutenticacionServicio;
    }

    public function iniciarSesion(array $datos): never
    {
        try {
            SeguridadMiddleware::limitarIntentosInicioSesion(
                (string) ($_SERVER['REMOTE_ADDR'] ?? '')
            );

            /** El servicio valida las credenciales y el estado de la cuenta. */
            $usuario = $this->servicioAutenticacion->autenticar(
                $this->usuarioDAO,
                (string) ($datos['usuario'] ?? ''),
                (string) ($datos['password'] ?? ''),
                (string) ($_SERVER['REMOTE_ADDR'] ?? '')
            );

            SeguridadMiddleware::registrarInicioSesionCorrecto((string) ($_SERVER['REMOTE_ADDR'] ?? ''));

            /** Cambia el identificador para proteger la nueva sesión. */
            session_regenerate_id(true);
            $this->sesionDAO->registrar($usuario->id, session_id());
            /** Genera un nuevo token para proteger los formularios. */
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
            $_SESSION['_ultima_actividad'] = time();
            $_SESSION['user'] = [
                'id' => $usuario->id,
                'nombre' => $usuario->nombre,
                'usuario' => $usuario->usuario,
                'rol' => $usuario->rol,
            ];

            Herramientas::redirigir('dashboard');
        } catch (DomainException $error) {
            Herramientas::mostrarAviso('error', $error->getMessage());
            Herramientas::redirigir('login');
        }
    }

    public function cerrarSesion(): never
    {
        $usuarioId = (int) ($_SESSION['user']['id'] ?? 0);

        /** Revoca la sesión persistida antes de limpiar la sesión local. */
        if ($usuarioId > 0) {
            $this->sesionDAO->revocar($usuarioId, session_id());
        }

        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));

        Herramientas::mostrarAviso('success', 'Sesión cerrada correctamente.');
        Herramientas::redirigir('login');
    }
}
