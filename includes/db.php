<?php
// =========================================================
// MenStyle - Conexión a la base de datos
// =========================================================
// EDITAR estas credenciales antes de subir al VPS.
// =========================================================

require_once __DIR__ . '/config.php';

// Credenciales locales (XAMPP por defecto). En producción reemplazar.
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'menstyle');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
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
    die('Error de conexión a la base de datos. Contacte al administrador.');
}
