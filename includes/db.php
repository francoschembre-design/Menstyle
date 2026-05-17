<?php
// =========================================================
// MenStyle - Conexión a la base de datos
// =========================================================
// Lee variables de entorno de Railway en producción.
// En local (XAMPP/Laragon) usa los fallbacks.
//
// Variables Railway:
//   MYSQLHOST, MYSQLUSER, MYSQLPASSWORD, MYSQLDATABASE, MYSQLPORT
// =========================================================

require_once __DIR__ . '/config.php';

define('DB_HOST', getenv('MYSQLHOST')     ?: '127.0.0.1');
define('DB_USER', getenv('MYSQLUSER')     ?: 'root');
define('DB_PASS', getenv('MYSQLPASSWORD') ?: '');
define('DB_NAME', getenv('MYSQLDATABASE') ?: 'menstyle');
define('DB_PORT', getenv('MYSQLPORT')     ?: '3306');

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    error_log('[MenStyle DB] ' . $e->getMessage());
    die('Error de conexión a la base de datos. Contacte al administrador.');
}
