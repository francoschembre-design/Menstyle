<?php
// =========================================================
// MenStyle - Helpers reutilizables
// =========================================================

require_once __DIR__ . '/config.php';

function e($txt) {
    return htmlspecialchars((string)$txt, ENT_QUOTES, 'UTF-8');
}

function precio($n) {
    return MONEDA . number_format((float)$n, 2, '.', ',');
}

function truncar($txt, $max = 80) {
    $txt = (string)$txt;
    return mb_strlen($txt) > $max ? mb_substr($txt, 0, $max) . '…' : $txt;
}

function slugificar($txt) {
    $txt = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $txt);
    $txt = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $txt));
    return trim($txt, '-');
}

function obtenerProductos(PDO $pdo, $soloActivos = true) {
    $where = $soloActivos ? 'WHERE p.activo = 1' : '';
    $sql = "SELECT p.* FROM productos p $where ORDER BY p.destacado DESC, p.creado_en DESC";
    return $pdo->query($sql)->fetchAll();
}

function obtenerProducto(PDO $pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM productos WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function obtenerVariantes(PDO $pdo, $productoId) {
    $stmt = $pdo->prepare("SELECT * FROM variantes WHERE producto_id = ? ORDER BY talla, color");
    $stmt->execute([$productoId]);
    return $stmt->fetchAll();
}

function stockTotal(PDO $pdo, $productoId) {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(stock),0) AS total FROM variantes WHERE producto_id = ?");
    $stmt->execute([$productoId]);
    return (int)$stmt->fetchColumn();
}

function obtenerDestacados(PDO $pdo) {
    $sql = "SELECT * FROM productos WHERE activo = 1 AND destacado = 1 ORDER BY creado_en DESC";
    return $pdo->query($sql)->fetchAll();
}

function obtenerMasVendidos(PDO $pdo, $limit = 3) {
    $stmt = $pdo->prepare("SELECT * FROM productos WHERE activo = 1 AND categoria = 'mas_vendidos' ORDER BY creado_en DESC LIMIT ?");
    $stmt->bindValue(1, (int)$limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function obtenerColoresUnicos(PDO $pdo) {
    $sql = "SELECT DISTINCT color, color_hex FROM variantes WHERE color IS NOT NULL AND stock > 0 ORDER BY color";
    return $pdo->query($sql)->fetchAll();
}

function generarMensajeWhatsApp($items, $total, $cliente) {
    $msg  = "🛍️ *Nuevo pedido - " . NOMBRE_TIENDA . "*\n\n";
    $msg .= "*Cliente:* " . $cliente['nombre'] . "\n";
    $msg .= "*Teléfono:* " . $cliente['telefono'] . "\n";
    $msg .= "*Dirección:* " . $cliente['direccion'] . "\n\n";
    $msg .= "*Productos:*\n";
    foreach ($items as $item) {
        $msg .= "• " . $item['nombre'];
        if (!empty($item['talla'])) $msg .= " | Talla: " . $item['talla'];
        if (!empty($item['color'])) $msg .= " | Color: " . $item['color'];
        $msg .= " × " . $item['cantidad'];
        $msg .= " = " . MONEDA . number_format($item['subtotal'], 2) . "\n";
    }
    $msg .= "\n*Total: " . MONEDA . number_format($total, 2) . "*";
    return "https://wa.me/" . WHATSAPP_NUMERO . "?text=" . urlencode($msg);
}
