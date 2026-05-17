<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/funciones.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /');
    exit;
}

$nombre    = trim($_POST['nombre'] ?? '');
$telefono  = trim($_POST['telefono'] ?? '');
$direccion = trim($_POST['direccion'] ?? '');
$notas     = trim($_POST['notas'] ?? '');
$itemsJson = $_POST['items_json'] ?? '[]';
$items     = json_decode($itemsJson, true);

if (!$nombre || !$telefono || !$direccion || empty($items)) {
    header('Location: /carrito.php?error=1');
    exit;
}

// Recalcular total con precios reales de la BD (anti-manipulación)
// y validar stock disponible y producto activo.
$total = 0;
$itemsValidados = [];
$problemas = [];
foreach ($items as $it) {
    $pid = (int)($it['id'] ?? 0);
    $p = obtenerProducto($pdo, $pid);
    if (!$p) { $problemas[] = "Producto #$pid no existe"; continue; }
    if (empty($p['activo'])) { $problemas[] = $p['nombre'] . ' ya no está disponible'; continue; }

    $precio = (float)($p['precio_oferta'] ?: $p['precio']);
    $cant   = max(1, (int)($it['cantidad'] ?? 1));

    // Buscar variante y verificar stock
    $varId = null;
    $stockOK = true;
    if (!empty($it['talla']) || !empty($it['color'])) {
        $stmt = $pdo->prepare("SELECT id, stock FROM variantes WHERE producto_id=? AND talla=? AND color=? LIMIT 1");
        $stmt->execute([$pid, $it['talla'] ?? '', $it['color'] ?? '']);
        $v = $stmt->fetch();
        if (!$v) {
            $problemas[] = $p['nombre'] . ' (' . ($it['talla']??'') . ' ' . ($it['color']??'') . ') no existe';
            continue;
        }
        $varId = (int)$v['id'];
        if ((int)$v['stock'] < $cant) {
            $problemas[] = $p['nombre'] . ' (' . ($it['talla']??'') . ' ' . ($it['color']??'') . '): solo quedan ' . (int)$v['stock'];
            $stockOK = false;
        }
    }

    if (!$stockOK) continue;

    $sub    = $precio * $cant;
    $total += $sub;

    $itemsValidados[] = [
        'producto_id' => $pid,
        'variante_id' => $varId,
        'nombre'      => $p['nombre'],
        'talla'       => $it['talla'] ?? '',
        'color'       => $it['color'] ?? '',
        'cantidad'    => $cant,
        'precio'      => $precio,
        'subtotal'    => $sub,
    ];
}

if (!empty($problemas) || empty($itemsValidados)) {
    $msg = $problemas ? implode(' · ', $problemas) : 'Carrito vacío';
    header('Location: /carrito.php?error=' . urlencode($msg));
    exit;
}

// Guardar pedido en BD
try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("INSERT INTO pedidos (nombre_cliente, telefono, direccion, total, notas) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$nombre, $telefono, $direccion, $total, $notas]);
    $pedidoId = $pdo->lastInsertId();

    $sItem = $pdo->prepare("INSERT INTO pedido_items
        (pedido_id, producto_id, variante_id, talla, color, cantidad, precio_unitario)
        VALUES (?, ?, ?, ?, ?, ?, ?)");
    foreach ($itemsValidados as $it) {
        $sItem->execute([$pedidoId, $it['producto_id'], $it['variante_id'],
                         $it['talla'], $it['color'], $it['cantidad'], $it['precio']]);
    }
    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    die('Error procesando el pedido. Intenta de nuevo.');
}

// Generar URL de WhatsApp
$cliente = ['nombre' => $nombre, 'telefono' => $telefono, 'direccion' => $direccion];
$urlWhats = generarMensajeWhatsApp($itemsValidados, $total, $cliente);

require __DIR__ . '/includes/header.php';
?>

<section class="section container" style="text-align:center;padding-top:60px;max-width:560px">
  <div style="font-size:72px;margin-bottom:14px">✅</div>
  <h1 class="display" style="font-size:38px;margin-bottom:10px">¡PEDIDO RECIBIDO!</h1>
  <p style="color:#8a8a8a;margin-bottom:8px">Tu pedido <strong style="color:#00b3ff">#<?= (int)$pedidoId ?></strong> fue registrado.</p>
  <p style="color:#8a8a8a;margin-bottom:28px">Confirma el pedido por WhatsApp para que lo preparemos:</p>

  <a href="<?= e($urlWhats) ?>" target="_blank" rel="noopener"
     class="btn btn-primary btn-block"
     style="background:#25d366;color:#fff;padding:16px;font-size:14px"
     onclick="setTimeout(()=>{localStorage.removeItem('menstyle_cart_v1');location.href='/';}, 1500)">
    💬 ENVIAR POR WHATSAPP
  </a>

  <p style="margin-top:18px"><a href="/" style="color:#8a8a8a;font-size:13px">← Volver al inicio</a></p>

  <div style="margin-top:40px;text-align:left;background:#141414;padding:20px;border-radius:12px;border:1px solid #2a2a2a">
    <h3 style="font-family:'Bebas Neue';letter-spacing:.05em;margin-bottom:12px">RESUMEN</h3>
    <?php foreach ($itemsValidados as $it): ?>
      <div style="display:flex;justify-content:space-between;padding:6px 0;font-size:13px;color:#ccc">
        <span><?= e($it['nombre']) ?>
          <?php if ($it['talla']) echo ' · '.e($it['talla']); ?>
          <?php if ($it['color']) echo ' · '.e($it['color']); ?>
          × <?= (int)$it['cantidad'] ?>
        </span>
        <strong><?= precio($it['subtotal']) ?></strong>
      </div>
    <?php endforeach; ?>
    <div style="display:flex;justify-content:space-between;padding-top:12px;margin-top:8px;border-top:1px solid #2a2a2a">
      <strong>TOTAL</strong>
      <strong style="color:#00b3ff;font-size:18px"><?= precio($total) ?></strong>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
</body></html>
