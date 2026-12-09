<?php

declare(strict_types=1);

/*
 * Diagnostica la conexión a MySQL paso a paso.
 * Uso (desde la raíz del proyecto):  C:\xampp\php\php.exe scripts\diagnosticar-bd.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

$ini = dirname(__DIR__) . '/configuracion/database.ini';
$local = is_readable($ini) ? (parse_ini_file($ini, false, INI_SCANNER_RAW) ?: []) : [];
echo is_readable($ini) ? "Usando configuracion/database.ini\n" : "AVISO: no existe configuracion/database.ini (copia database.ini.example)\n";
$servidor = getenv('NORCENTRO_DB_HOST') ?: ($local['HOST'] ?? '127.0.0.1');
$puerto = (int) (getenv('NORCENTRO_DB_PORT') ?: ($local['PORT'] ?? 3017));
$baseDatos = getenv('NORCENTRO_DB_NAME') ?: ($local['NAME'] ?? 'norcentro_web');
$usuario = getenv('NORCENTRO_DB_USER') ?: ($local['USER'] ?? 'root');
$clave = getenv('NORCENTRO_DB_PASS') !== false ? (string) getenv('NORCENTRO_DB_PASS') : ($local['PASS'] ?? '');

echo "Probando {$usuario}@{$servidor}:{$puerto} / base {$baseDatos}\n\n";

echo '1) Extensión pdo_mysql cargada: ';
if (!extension_loaded('pdo_mysql')) {
    exit("NO. Activa extension=pdo_mysql en C:\\xampp\\php\\php.ini y reinicia Apache.\n");
}
echo "sí\n";

echo "2) ¿Hay algo escuchando en {$servidor}:{$puerto}? ";
$socket = @fsockopen($servidor, $puerto, $errno, $errstr, 3);
if ($socket === false) {
    exit("NO ({$errstr}).\n   -> Inicia MySQL en el panel de XAMPP y revisa 'port=' en C:\\xampp\\mysql\\bin\\my.ini.\n");
}
fclose($socket);
echo "sí\n";

echo "3) Login con usuario y clave (sin elegir base): ";
try {
    $pdo = new PDO("mysql:host={$servidor};port={$puerto};charset=utf8mb4", $usuario, $clave, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (PDOException $e) {
    echo "FALLÓ\n   " . $e->getMessage() . "\n";
    echo "   -> En phpMyAdmin (pestaña SQL, como root) ejecuta:\n";
    echo "      CREATE USER IF NOT EXISTS '{$usuario}'@'localhost' IDENTIFIED BY 'TU_CLAVE';\n";
    echo "      CREATE USER IF NOT EXISTS '{$usuario}'@'127.0.0.1' IDENTIFIED BY 'TU_CLAVE';\n";
    echo "      GRANT ALL PRIVILEGES ON `{$baseDatos}`.* TO '{$usuario}'@'localhost';\n";
    echo "      GRANT ALL PRIVILEGES ON `{$baseDatos}`.* TO '{$usuario}'@'127.0.0.1';\n";
    echo "      FLUSH PRIVILEGES;\n";
    exit(1);
}
echo "ok (" . $pdo->query('SELECT CURRENT_USER()')->fetchColumn() . ")\n";

echo "4) ¿Existe la base {$baseDatos}? ";
$existe = $pdo->prepare('SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?');
$existe->execute([$baseDatos]);
if ((int) $existe->fetchColumn() === 0) {
    $bases = $pdo->query('SHOW DATABASES')->fetchAll(PDO::FETCH_COLUMN);
    exit("NO (o este usuario no tiene permisos para verla).\n   Bases visibles: " . implode(', ', $bases) . "\n   -> Crea/importa la base o da GRANT al usuario.\n");
}
echo "sí\n";

echo '5) Tablas en la base: ';
$consultaTablas = $pdo->prepare('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?');
$consultaTablas->execute([$baseDatos]);
$tablas = $consultaTablas->fetchAll(PDO::FETCH_COLUMN);
echo count($tablas) . "\n";
if ($tablas === []) {
    exit("   -> La base está vacía. Ejecuta: C:\\xampp\\php\\php.exe scripts\\migrar.php\n");
}

echo "\nTodo bien: la conexión funciona.\n";
