<?php

declare(strict_types=1);

namespace App\Configuracion;

use PDO;
use PDOException;

/**
 * Crea una única conexión PDO para las consultas de la aplicación.
 * Valores por defecto: XAMPP local (MySQL/MariaDB en el puerto 4404, usuario root sin clave).
 * Cada integrante pone sus datos en configuracion/database.ini (ignorado por git;
 * copia database.ini.example). También se pueden usar las variables NORCENTRO_DB_*.
 */
final class BaseDatos
{
    public static function conectar(): PDO
    {
        $local = is_readable(__DIR__.'/database.ini') ? parse_ini_file(__DIR__.'/database.ini', false, INI_SCANNER_RAW) : [];
        $servidor = getenv('NORCENTRO_DB_HOST') ?: ($local['HOST'] ?? '127.0.0.1');
        $puerto = getenv('NORCENTRO_DB_PORT') ?: ($local['PORT'] ?? '3017');
        $nombreBaseDatos = getenv('NORCENTRO_DB_NAME') ?: ($local['NAME'] ?? 'norcentro_web');
        $usuarioBaseDatos = getenv('NORCENTRO_DB_USER') ?: ($local['USER'] ?? 'root');
        $claveBaseDatos = getenv('NORCENTRO_DB_PASS') !== false ? (string) getenv('NORCENTRO_DB_PASS') : ($local['PASS'] ?? '');

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $servidor,
            $puerto,
            $nombreBaseDatos
        );

        try {
            return new PDO($dsn, $usuarioBaseDatos, $claveBaseDatos, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $error) {
            $codigoMysql = (int) ($error->errorInfo[1] ?? 0);
            $causa = match ($codigoMysql) {
                1045 => sprintf('Usuario o contraseña incorrectos para "%s".', $usuarioBaseDatos),
                1044 => sprintf('El usuario "%s" no tiene permisos sobre la base "%s".', $usuarioBaseDatos, $nombreBaseDatos),
                1049 => sprintf('La base de datos "%s" no existe.', $nombreBaseDatos),
                2002, 2006 => sprintf('MySQL no responde en %s:%s.', $servidor, $puerto),
                default => $error->getMessage(),
            };
            error_log('[NORCENTRO] Conexión MySQL fallida: ' . $error->getMessage());
            throw new PDOException(
                'No se pudo conectar con MySQL: ' . $causa . ' Revisa configuracion/database.ini.',
                (int) $error->getCode(),
                $error
            );
        }
    }
}
