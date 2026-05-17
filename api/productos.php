<?php
// =========================================================
// MenStyle - API JSON de productos
// Devuelve todos los productos activos con sus variantes
// para que el JS filtre/busque en el cliente sin recargar.
// =========================================================

require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

try {
    $productos = $pdo->query("
        SELECT id, nombre, slug, descripcion, precio, precio_oferta,
               categoria, imagen_principal, destacado
        FROM productos
        WHERE activo = 1
        ORDER BY destacado DESC, creado_en DESC
    ")->fetchAll();

    if ($productos) {
        $ids = array_column($productos, 'id');
        $in  = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("
            SELECT id, producto_id, talla, color, color_hex, stock, sku
            FROM variantes
            WHERE producto_id IN ($in)
            ORDER BY talla, color
        ");
        $stmt->execute($ids);
        $variantes = $stmt->fetchAll();

        $porProducto = [];
        foreach ($variantes as $v) {
            $porProducto[$v['producto_id']][] = $v;
        }
        foreach ($productos as &$p) {
            $p['variantes'] = $porProducto[$p['id']] ?? [];
            $p['precio'] = (float)$p['precio'];
            $p['precio_oferta'] = $p['precio_oferta'] !== null ? (float)$p['precio_oferta'] : null;
        }
        unset($p);
    }

    echo json_encode($productos, JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error consultando productos']);
}
