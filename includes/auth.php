<?php
// =========================================================
// MenStyle - Verificación de sesión admin
// =========================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config.php';

// Timeout por inactividad
if (isset($_SESSION['admin_id'])) {
    if (isset($_SESSION['ultima_actividad']) &&
        (time() - $_SESSION['ultima_actividad']) > SESION_TIMEOUT) {
        session_unset();
        session_destroy();
        header('Location: /admin/login.php?expired=1');
        exit;
    }
    $_SESSION['ultima_actividad'] = time();
}

function requerirLogin() {
    if (!isset($_SESSION['admin_id'])) {
        header('Location: /admin/login.php');
        exit;
    }
}

function generarCSRF() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function verificarCSRF($token) {
    return !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token ?? '');
}
