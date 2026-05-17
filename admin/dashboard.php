<?php
require __DIR__ . '/_layout.php';

$totalProductos = (int)$pdo->query("SELECT COUNT(*) FROM productos WHERE activo=1")->fetchColumn();
$pedidosHoy     = (int)$pdo->query("SELECT COUNT(*) FROM pedidos WHERE DATE(creado_en) = CURDATE()")->fetchColumn();
$pedidosSemana  = (int)$pdo->query("SELECT COUNT(*) FROM pedidos WHERE creado_en >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();
$ingresosHoy    = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM pedidos WHERE DATE(creado_en) = CURDATE() AND estado != 'cancelado'")->fetchColumn();

$stockBajo = $pdo->query("
  SELECT p.nombre, v.talla, v.color, v.stock
  FROM variantes v JOIN productos p ON p.id = v.producto_id
  WHERE v.stock < " . STOCK_ALERTA_MINIMO . " AND p.activo = 1
  ORDER BY v.stock ASC LIMIT 10
")->fetchAll();

$ultimos = $pdo->query("SELECT * FROM pedidos ORDER BY creado_en DESC LIMIT 5")->fetchAll();

render_admin_header('Dashboard', 'dashboard');
?>
<h2>Dashboard</h2>
<div class="cards-grid">
  <div class="dash-card"><h3>Pedidos hoy</h3><div class="num"><?= $pedidosHoy ?></div></div>
  <div class="dash-card"><h3>Pedidos 7d</h3><div class="num"><?= $pedidosSemana ?></div></div>
  <div class="dash-card"><h3>Ingresos hoy</h3><div class="num">$<?= number_format($ingresosHoy, 2) ?></div></div>
  <div class="dash-card"><h3>Productos activos</h3><div class="num"><?= $totalProductos ?></div></div>
  <div class="dash-card alert"><h3>Variantes con stock bajo</h3><div class="num"><?= count($stockBajo) ?></div></div>
</div>

<h2 style="margin-top:30px;font-size:18px">Últimos pedidos</h2>
<div class="table-wrap">
  <table>
    <thead><tr><th>#</th><th>Cliente</th><th>Total</th><th>Estado</th><th>Fecha</th></tr></thead>
    <tbody>
      <?php if (!$ultimos): ?>
        <tr><td colspan="5" style="text-align:center;color:#8b8f9b">Aún no hay pedidos</td></tr>
      <?php endif; ?>
      <?php foreach ($ultimos as $p): ?>
        <tr>
          <td data-label="#"><strong>#<?= (int)$p['id'] ?></strong></td>
          <td data-label="Cliente"><?= e($p['nombre_cliente']) ?></td>
          <td data-label="Total"><strong style="color:#00b3ff">$<?= number_format($p['total'], 2) ?></strong></td>
          <td data-label="Estado"><span class="estado-pill estado-<?= e($p['estado']) ?>"><?= e($p['estado']) ?></span></td>
          <td data-label="Fecha" style="font-size:12px;color:#8b8f9b"><?= e($p['creado_en']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php if ($stockBajo): ?>
<h2 style="margin-top:30px;font-size:18px">⚠️ Stock bajo</h2>
<div class="table-wrap">
  <table>
    <thead><tr><th>Producto</th><th>Talla</th><th>Color</th><th>Stock</th></tr></thead>
    <tbody>
      <?php foreach ($stockBajo as $s): ?>
        <tr>
          <td data-label="Producto"><strong><?= e($s['nombre']) ?></strong></td>
          <td data-label="Talla"><?= e($s['talla']) ?></td>
          <td data-label="Color"><?= e($s['color']) ?></td>
          <td data-label="Stock"><span class="stock-pill <?= $s['stock']==0?'rojo':'amber' ?>"><?= (int)$s['stock'] ?></span></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<?php render_admin_footer(); ?>
