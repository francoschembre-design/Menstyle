<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/funciones.php';
$pageTitle = 'Mi Carrito';
$checkout  = isset($_GET['checkout']);
require __DIR__ . '/includes/header.php';
?>

<header class="site-header">
  <div class="container">
    <a href="/" class="brand-name">MEN<span>STYLE</span></a>
    <nav class="nav-links">
      <a href="/">Inicio</a>
      <a href="/#catalogo">Catálogo</a>
    </nav>
  </div>
</header>

<section class="section container" style="padding-top:24px;max-width:760px">
  <h2 class="section-title">TU CARRITO</h2>

  <?php if (!empty($_GET['error'])): ?>
    <div style="background:rgba(230,57,70,.12);border:1px solid #e63946;color:#e63946;padding:12px 14px;border-radius:10px;margin-bottom:14px;font-size:13px">
      ⚠️ <?= e($_GET['error']) ?>
    </div>
  <?php endif; ?>

  <div id="carrito-vacio" style="display:none" class="empty-state">
    <h3>Tu carrito está vacío</h3>
    <p>Explora el catálogo y elige tus prendas.</p>
    <a href="/" class="btn btn-primary" style="margin-top:18px;display:inline-block">Ver catálogo</a>
  </div>

  <div id="carrito-lleno" style="display:none">
    <div id="carrito-tabla" style="background:#141414;border:1px solid #2a2a2a;border-radius:14px;overflow:hidden"></div>

    <div style="display:flex;justify-content:space-between;align-items:center;margin:20px 0;padding:0 6px">
      <span style="color:#8a8a8a;font-size:14px">Total</span>
      <strong id="carrito-total" style="font-size:24px;color:#00b3ff">$0.00</strong>
    </div>

    <form id="form-checkout" method="POST" action="/pedido.php" novalidate>
      <h3 style="font-family:'Bebas Neue';font-size:24px;letter-spacing:.05em;margin:20px 0 14px">DATOS DE ENVÍO</h3>

      <div class="form-group">
        <label>Nombre completo *</label>
        <input type="text" name="nombre" required maxlength="200">
      </div>
      <div class="form-group">
        <label>Teléfono / WhatsApp *</label>
        <input type="tel" name="telefono" required maxlength="50" placeholder="0414-1234567">
      </div>
      <div class="form-group">
        <label>Dirección de entrega *</label>
        <textarea name="direccion" required rows="3" maxlength="500"></textarea>
      </div>
      <div class="form-group">
        <label>Notas (opcional)</label>
        <textarea name="notas" rows="2" maxlength="500" placeholder="Referencias, hora preferida, etc."></textarea>
      </div>

      <input type="hidden" name="items_json" id="items_json">

      <button type="submit" class="btn btn-primary btn-block" style="padding:16px;font-size:14px">
        ENVIAR PEDIDO POR WHATSAPP
      </button>
      <p style="text-align:center;color:#8a8a8a;font-size:11px;margin-top:10px">
        Al enviar, se abrirá WhatsApp con el resumen de tu pedido.
      </p>
    </form>
  </div>
</section>

<nav class="bottom-nav">
  <button onclick="location.href='/'"><span class="icon">🏠</span><span>Inicio</span></button>
  <button onclick="location.href='/#catalogo'"><span class="icon">👕</span><span>Catálogo</span></button>
  <button onclick="location.href='/#catalogo'"><span class="icon">🔍</span><span>Buscar</span></button>
  <button class="active" style="position:relative">
    <span class="icon">🛒</span><span>Carrito</span>
    <span class="cart-badge" data-cart-badge>0</span>
  </button>
</nav>

<?php require __DIR__ . '/includes/footer.php'; ?>

<script src="/assets/js/tienda.js"></script>
<script>
const CHECKOUT_DIRECTO = <?= $checkout ? 'true' : 'false' ?>;

function renderCarritoPagina() {
  const items = Carrito.obtener();
  const vacio = document.getElementById('carrito-vacio');
  const lleno = document.getElementById('carrito-lleno');

  if (!items.length) {
    vacio.style.display = 'block';
    lleno.style.display = 'none';
    return;
  }
  vacio.style.display = 'none';
  lleno.style.display = 'block';

  const tabla = document.getElementById('carrito-tabla');
  tabla.innerHTML = items.map(i => `
    <div style="display:flex;gap:12px;padding:14px;border-bottom:1px solid #2a2a2a">
      <img src="${i.imagen}" style="width:72px;height:90px;object-fit:cover;border-radius:8px">
      <div style="flex:1">
        <div style="font-weight:600;font-size:14px;margin-bottom:4px">${i.nombre}</div>
        <div style="font-size:11px;color:#8a8a8a;margin-bottom:6px">
          ${i.talla ? 'Talla: '+i.talla : ''}${i.color ? ' · '+i.color : ''}
        </div>
        <div style="display:flex;align-items:center;gap:8px">
          <button onclick="Carrito.cambiarCantidad('${i.key}',-1);renderCarritoPagina()" style="width:28px;height:28px;background:#1c1c1c;color:#fff;border:none;border-radius:6px">−</button>
          <span style="min-width:24px;text-align:center">${i.cantidad}</span>
          <button onclick="Carrito.cambiarCantidad('${i.key}',1);renderCarritoPagina()" style="width:28px;height:28px;background:#1c1c1c;color:#fff;border:none;border-radius:6px">+</button>
        </div>
      </div>
      <div style="display:flex;flex-direction:column;align-items:flex-end;justify-content:space-between">
        <button onclick="Carrito.eliminar('${i.key}');renderCarritoPagina()" style="background:none;border:none;color:#8a8a8a;font-size:20px;cursor:pointer">×</button>
        <strong style="color:#00b3ff">$${(i.precio*i.cantidad).toFixed(2)}</strong>
      </div>
    </div>
  `).join('');
  document.getElementById('carrito-total').textContent = '$' + Carrito.total().toFixed(2);
  document.getElementById('items_json').value = JSON.stringify(items);
}

document.addEventListener('DOMContentLoaded', () => {
  renderCarritoPagina();
  if (CHECKOUT_DIRECTO) {
    const form = document.getElementById('form-checkout');
    if (form) form.scrollIntoView({ behavior:'smooth', block:'start' });
  }

  document.getElementById('form-checkout')?.addEventListener('submit', e => {
    document.getElementById('items_json').value = JSON.stringify(Carrito.obtener());
    if (!Carrito.obtener().length) { e.preventDefault(); alert('Tu carrito está vacío'); return; }
    const btn = e.target.querySelector('button[type=submit]');
    if (btn) { btn.disabled = true; btn.textContent = 'Procesando...'; btn.style.opacity = '0.6'; }
  });
});
</script>
</body></html>
