<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/funciones.php';

$id = (int)($_GET['id'] ?? 0);
$producto = obtenerProducto($pdo, $id);
if (!$producto || !$producto['activo']) {
    header('Location: /');
    exit;
}
$variantes = obtenerVariantes($pdo, $id);
$pageTitle = $producto['nombre'];
require __DIR__ . '/includes/header.php';
?>

<header class="site-header">
  <div class="container">
    <a href="/" class="brand-name">MEN<span>STYLE</span></a>
    <nav class="nav-links">
      <a href="/">Inicio</a>
      <a href="/#catalogo">Catálogo</a>
      <a href="#" onclick="abrirCarrito();return false" style="position:relative">
        🛒 Carrito <span class="cart-badge" data-cart-badge>0</span>
      </a>
    </nav>
  </div>
</header>

<section class="section container" style="padding-top:24px">
  <a href="/" style="color:#8a8a8a;font-size:13px">← Volver al catálogo</a>
  <div style="display:grid;grid-template-columns:1fr;gap:24px;margin-top:18px" id="prod-detail">
    <div>
      <img src="<?= e($producto['imagen_principal']) ?>" alt="<?= e($producto['nombre']) ?>"
           style="width:100%;border-radius:14px;aspect-ratio:1/1;object-fit:cover">
    </div>
    <div>
      <h1 class="display" style="font-size:36px;margin-bottom:8px"><?= e($producto['nombre']) ?></h1>
      <div style="font-size:24px;color:#00b3ff;font-weight:700;margin-bottom:14px">
        <?= precio($producto['precio_oferta'] ?: $producto['precio']) ?>
        <?php if ($producto['precio_oferta']): ?>
          <span style="color:#8a8a8a;text-decoration:line-through;font-size:16px;margin-left:8px"><?= precio($producto['precio']) ?></span>
        <?php endif; ?>
      </div>
      <p style="color:#8a8a8a;line-height:1.6;margin-bottom:24px"><?= e($producto['descripcion']) ?></p>

      <button class="btn btn-primary btn-block" onclick="abrirEsteModal()">VER OPCIONES Y COMPRAR</button>
    </div>
  </div>
</section>

<nav class="bottom-nav">
  <button onclick="location.href='/'"><span class="icon">🏠</span><span>Inicio</span></button>
  <button onclick="location.href='/#catalogo'"><span class="icon">👕</span><span>Catálogo</span></button>
  <button onclick="location.href='/#catalogo'"><span class="icon">🔍</span><span>Buscar</span></button>
  <button onclick="abrirCarrito()" style="position:relative">
    <span class="icon">🛒</span><span>Carrito</span>
    <span class="cart-badge" data-cart-badge>0</span>
  </button>
</nav>

<div class="cart-overlay" id="cart-overlay" onclick="cerrarCarrito()"></div>
<aside class="cart-drawer" id="cart-drawer">
  <div class="cart-header"><h3>TU CARRITO</h3><button class="cart-close" onclick="cerrarCarrito()">×</button></div>
  <div class="cart-items" id="cart-items"></div>
  <div class="cart-footer">
    <div class="cart-total"><span>Total</span><strong id="cart-total-amount">$0.00</strong></div>
    <a href="/carrito.php" class="btn btn-primary btn-block">IR AL CARRITO</a>
  </div>
</aside>

<div class="modal-overlay" id="modal-overlay" onclick="Modal.cerrar()"></div>
<div class="modal" id="modal">
  <div class="modal-drag"></div>
  <button class="modal-close" onclick="Modal.cerrar()">×</button>
  <div id="modal-body"></div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

<script src="/assets/js/tienda.js"></script>
<script src="/assets/js/modal.js"></script>
<script>
const PRODUCTO_ACTUAL = <?= json_encode(array_merge($producto, ['variantes' => $variantes]), JSON_UNESCAPED_UNICODE) ?>;
function abrirEsteModal(){ Modal.abrir(PRODUCTO_ACTUAL); }
</script>
</body></html>
