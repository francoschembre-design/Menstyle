<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/funciones.php';

$colores = obtenerColoresUnicos($pdo);
$tallas  = ['S', 'M', 'L', 'XL'];

require __DIR__ . '/includes/header.php';
?>

<!-- HEADER DESKTOP -->
<header class="site-header">
  <div class="container">
    <a href="/" class="brand-name">MEN<span>STYLE</span></a>
    <nav class="nav-links">
      <a href="#hero" onclick="scrollA('hero')">Inicio</a>
      <a href="#catalogo" onclick="scrollA('catalogo')">Catálogo</a>
      <a href="#" onclick="activarBuscador();return false">Buscar</a>
      <a href="#" onclick="abrirCarrito();return false" style="position:relative">
        🛒 Carrito
        <span class="cart-badge" data-cart-badge>0</span>
      </a>
    </nav>
  </div>
</header>

<!-- HERO + CARRUSEL -->
<section class="hero" id="hero">
  <h1 class="hero-brand">MENSTYLE</h1>
  <p class="hero-lema"><?= e(LEMA_TIENDA) ?></p>

  <div class="carrusel-wrap" id="carrusel-wrap">
    <div class="carrusel-track" id="carrusel-track">
      <!-- Llenado por carrusel.js -->
    </div>
  </div>
  <div class="carrusel-dots" id="carrusel-dots"></div>
</section>

<!-- MÁS VENDIDOS -->
<?php $masVendidos = obtenerMasVendidos($pdo, 3); ?>
<?php if (!empty($masVendidos)): ?>
<section class="section container" id="mas-vendidos">
  <h2 class="section-title">MÁS VENDIDOS</h2>
  <div class="mas-vendidos-grid">
    <?php foreach ($masVendidos as $p): ?>
      <?php $stockT = stockTotal($pdo, $p['id']); $agot = $stockT === 0; ?>
      <article class="card" data-id="<?= (int)$p['id'] ?>">
        <?php if ($agot): ?><span class="badge-agotado">AGOTADO</span><?php endif; ?>
        <div class="card-img-wrap" onclick="abrirProductoModal(<?= (int)$p['id'] ?>)">
          <img src="<?= e($p['imagen_principal']) ?>" alt="<?= e($p['nombre']) ?>" loading="lazy">
        </div>
        <div class="card-body">
          <div class="card-nombre"><?= e($p['nombre']) ?></div>
          <div class="card-precio"><?= precio($p['precio']) ?></div>
          <button class="btn btn-primary btn-block" <?= $agot?'disabled':'' ?> onclick="abrirProductoModal(<?= (int)$p['id'] ?>)">COMPRAR YA</button>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- CATÁLOGO -->
<section class="section container" id="catalogo">
  <h2 class="section-title">CATÁLOGO</h2>

  <div class="catalogo-controles">
    <div class="buscador">
      <input type="text" id="buscador-input" placeholder="Buscar producto..." autocomplete="off">
    </div>

    <div class="filtros-grupo">
      <span class="filtros-label">Talla</span>
      <div class="filtros-row">
        <?php foreach ($tallas as $t): ?>
          <button class="pill" data-filtro-talla="<?= $t ?>"><?= $t ?></button>
        <?php endforeach; ?>
      </div>
    </div>

    <?php if (!empty($colores)): ?>
    <div class="filtros-grupo">
      <span class="filtros-label">Color</span>
      <div class="filtros-row">
        <?php foreach ($colores as $c): ?>
          <button class="color-circle"
                  data-filtro-color="<?= e($c['color']) ?>"
                  style="background:<?= e($c['color_hex'] ?: '#888') ?>"
                  title="<?= e($c['color']) ?>"></button>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <button class="btn-limpiar" id="btn-limpiar">Limpiar filtros</button>
  </div>

  <div class="grid-productos" id="grid-productos">
    <!-- Llenado por filtros.js -->
  </div>
</section>

<!-- BOTTOM NAVBAR (móvil) -->
<nav class="bottom-nav" role="navigation">
  <button class="active" onclick="scrollA('hero')">
    <span class="icon">🏠</span><span>Inicio</span>
  </button>
  <button onclick="scrollA('catalogo')">
    <span class="icon">👕</span><span>Catálogo</span>
  </button>
  <button onclick="activarBuscador()">
    <span class="icon">🔍</span><span>Buscar</span>
  </button>
  <button onclick="abrirCarrito()" style="position:relative">
    <span class="icon">🛒</span><span>Carrito</span>
    <span class="cart-badge" data-cart-badge>0</span>
  </button>
</nav>

<!-- DRAWER CARRITO -->
<div class="cart-overlay" id="cart-overlay" onclick="cerrarCarrito()"></div>
<aside class="cart-drawer" id="cart-drawer">
  <div class="cart-header">
    <h3>TU CARRITO</h3>
    <button class="cart-close" onclick="cerrarCarrito()">×</button>
  </div>
  <div class="cart-items" id="cart-items"></div>
  <div class="cart-footer">
    <div class="cart-total">
      <span>Total</span>
      <strong id="cart-total-amount">$0.00</strong>
    </div>
    <a href="/carrito.php" class="btn btn-primary btn-block">IR AL CARRITO</a>
  </div>
</aside>

<!-- MODAL -->
<div class="modal-overlay" id="modal-overlay" onclick="Modal.cerrar()"></div>
<div class="modal" id="modal">
  <div class="modal-drag"></div>
  <button class="modal-close" onclick="Modal.cerrar()">×</button>
  <div id="modal-body"></div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

<script src="/assets/js/tienda.js"></script>
<script src="/assets/js/modal.js"></script>
<script src="/assets/js/carrusel.js"></script>
<script src="/assets/js/filtros.js"></script>
<script>
  // Abre el modal de un producto por su ID (usado en "Más vendidos")
  function abrirProductoModal(id) {
    const buscar = () => {
      const p = (window.PRODUCTOS || []).find(x => x.id == id);
      if (p) Modal.abrir(p);
    };
    if (window.PRODUCTOS && window.PRODUCTOS.length) buscar();
    else setTimeout(buscar, 600);
  }
</script>
</body></html>
