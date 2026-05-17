<?php
// Helpers para encabezado del admin. Usar:
//   $activo = 'productos'; render_admin_header('Productos');
//   ... contenido ...
//   render_admin_footer();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/funciones.php';
requerirLogin();
$csrf = generarCSRF();

function render_admin_header($titulo, $activo = '') {
  global $csrf;
  $GLOBALS['admin_activo'] = $activo;
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="#0f1115">
<meta name="csrf" content="<?= htmlspecialchars($csrf) ?>">
<title><?= htmlspecialchars($titulo) ?> · Admin MenStyle</title>
<link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>

<!-- Topbar (solo móvil) -->
<header class="admin-topbar">
  <div class="brand">
    <span class="menu-name">MenStyle Admin</span>
    <span class="menu-title"><?= htmlspecialchars($titulo) ?></span>
  </div>
  <a href="/admin/logout.php" class="salir">Salir</a>
</header>

<div class="admin-layout">
  <aside class="sidebar">
    <h1>MENSTYLE</h1>
    <nav>
      <a href="/admin/dashboard.php" class="<?= $activo==='dashboard'?'active':'' ?>">📊 <span>Dashboard</span></a>
      <a href="/admin/productos.php" class="<?= $activo==='productos'?'active':'' ?>">👕 <span>Productos</span></a>
      <a href="/admin/stock.php"     class="<?= $activo==='stock'?'active':'' ?>">📦 <span>Stock</span></a>
      <a href="/admin/pedidos.php"   class="<?= $activo==='pedidos'?'active':'' ?>">🛒 <span>Pedidos</span></a>
      <a href="/" target="_blank">🌐 <span>Ver tienda</span></a>
    </nav>
    <a href="/admin/logout.php" class="logout">Cerrar sesión</a>
  </aside>
  <main class="main">
<?php
}

function render_admin_footer() {
  $a = $GLOBALS['admin_activo'] ?? '';
?>
  </main>
</div>

<!-- Bottom nav (solo móvil) -->
<nav class="admin-bottom-nav">
  <a href="/admin/dashboard.php" class="<?= $a==='dashboard'?'active':'' ?>"><span class="ico">📊</span><span>Inicio</span></a>
  <a href="/admin/productos.php" class="<?= $a==='productos'?'active':'' ?>"><span class="ico">👕</span><span>Productos</span></a>
  <a href="/admin/stock.php"     class="<?= $a==='stock'?'active':'' ?>"><span class="ico">📦</span><span>Stock</span></a>
  <a href="/admin/pedidos.php"   class="<?= $a==='pedidos'?'active':'' ?>"><span class="ico">🛒</span><span>Pedidos</span></a>
</nav>

<script src="/assets/js/admin.js"></script>
</body>
</html>
<?php
}
