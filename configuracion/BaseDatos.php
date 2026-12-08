<?php

declare(strict_types=1);

namespace App\Configuracion;

use PDO;
use PDOException;

/**
 * Crea una única conexión PDO para las consultas de la aplicación.
 * Valores por defecto: XAMPP local (MySQL/MariaDB en el puerto 4404, usuario root sin clave).
 * Se pueden sobrescribir con las variables de entorno NORCENTRO_DB_*.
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
            throw new PDOException(
                'No se pudo conectar con MySQL. Revisa el servidor, el puerto y los datos de acceso.',
                (int) $error->getCode(),
                $error
            );
        }
    }
}
