/* =========================================================
   MenStyle - Carrito en localStorage + bottom nav
   ========================================================= */

const CARRITO_KEY = 'menstyle_cart_v1';

const Carrito = {
  obtener() {
    try { return JSON.parse(localStorage.getItem(CARRITO_KEY)) || []; }
    catch { return []; }
  },
  guardar(items) {
    localStorage.setItem(CARRITO_KEY, JSON.stringify(items));
    this.actualizarBadge();
    this.renderDrawer();
  },
  agregar(producto, talla, color, cantidad = 1) {
    const items = this.obtener();
    const key = `${producto.id}-${talla||''}-${color||''}`;
    const existing = items.find(i => i.key === key);
    if (existing) {
      existing.cantidad += cantidad;
    } else {
      items.push({
        key,
        id: producto.id,
        nombre: producto.nombre,
        precio: parseFloat(producto.precio_oferta || producto.precio),
        imagen: producto.imagen_principal,
        talla: talla || '',
        color: color || '',
        cantidad: cantidad
      });
    }
    this.guardar(items);
  },
  cambiarCantidad(key, delta) {
    const items = this.obtener();
    const item = items.find(i => i.key === key);
    if (!item) return;
    item.cantidad += delta;
    if (item.cantidad <= 0) {
      this.guardar(items.filter(i => i.key !== key));
    } else {
      this.guardar(items);
    }
  },
  eliminar(key) {
    this.guardar(this.obtener().filter(i => i.key !== key));
  },
  vaciar() {
    localStorage.removeItem(CARRITO_KEY);
    this.actualizarBadge();
    this.renderDrawer();
  },
  total() {
    return this.obtener().reduce((s, i) => s + i.precio * i.cantidad, 0);
  },
  cantidadItems() {
    return this.obtener().reduce((s, i) => s + i.cantidad, 0);
  },
  actualizarBadge() {
    const badges = document.querySelectorAll('[data-cart-badge]');
    const n = this.cantidadItems();
    badges.forEach(b => {
      b.textContent = n;
      b.classList.toggle('show', n > 0);
    });
  },
  renderDrawer() {
    const cont = document.getElementById('cart-items');
    const totEl = document.getElementById('cart-total-amount');
    if (!cont) return;
    const items = this.obtener();
    if (!items.length) {
      cont.innerHTML = '<div class="cart-empty"><p>Tu carrito está vacío</p><p style="font-size:11px;margin-top:8px">Agrega productos para verlos aquí</p></div>';
      if (totEl) totEl.textContent = '$0.00';
      return;
    }
    cont.innerHTML = items.map(i => `
      <div class="cart-item">
        <img src="${i.imagen}" alt="${i.nombre}">
        <div class="cart-item-info">
          <div class="cart-item-nombre">${i.nombre}</div>
          <div class="cart-item-meta">
            ${i.talla ? 'Talla: '+i.talla : ''}
            ${i.color ? ' · '+i.color : ''}
          </div>
          <div class="cart-item-precio">$${(i.precio * i.cantidad).toFixed(2)}</div>
          <div class="cart-item-controls">
            <button onclick="Carrito.cambiarCantidad('${i.key}', -1)">−</button>
            <span style="font-size:12px;min-width:20px;text-align:center">${i.cantidad}</span>
            <button onclick="Carrito.cambiarCantidad('${i.key}', 1)">+</button>
          </div>
        </div>
        <button class="cart-item-remove" onclick="Carrito.eliminar('${i.key}')">×</button>
      </div>
    `).join('');
    if (totEl) totEl.textContent = '$' + this.total().toFixed(2);
  }
};

// Drawer abrir/cerrar
function abrirCarrito() {
  document.getElementById('cart-drawer')?.classList.add('open');
  document.getElementById('cart-overlay')?.classList.add('open');
  Carrito.renderDrawer();
}
function cerrarCarrito() {
  document.getElementById('cart-drawer')?.classList.remove('open');
  document.getElementById('cart-overlay')?.classList.remove('open');
}

// Bottom nav scroll behavior
function scrollA(seccionId) {
  const el = document.getElementById(seccionId);
  if (el) {
    el.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
}

function activarBuscador() {
  scrollA('catalogo');
  setTimeout(() => {
    const input = document.querySelector('#buscador-input');
    if (input) input.focus();
  }, 400);
}

// Helper para añadir desde catálogo (modo rápido sin variantes)
function agregarRapido(producto) {
  // Si tiene variantes, mejor abrir modal
  if (producto.variantes && producto.variantes.length > 1) {
    Modal.abrir(producto);
    return;
  }
  const v = producto.variantes?.[0];
  Carrito.agregar(producto, v?.talla || '', v?.color || '', 1);
  toast('Añadido al carrito');
}

function toast(msg) {
  let el = document.getElementById('toast');
  if (!el) {
    el = document.createElement('div');
    el.id = 'toast';
    el.style.cssText = 'position:fixed;bottom:90px;left:50%;transform:translateX(-50%);background:#00b3ff;color:#0a0a0a;padding:10px 18px;border-radius:30px;font-size:13px;font-weight:600;z-index:1000;opacity:0;transition:opacity .25s;pointer-events:none;box-shadow:0 8px 20px rgba(0,0,0,.4)';
    document.body.appendChild(el);
  }
  el.textContent = msg;
  el.style.opacity = '1';
  clearTimeout(window._toastT);
  window._toastT = setTimeout(() => { el.style.opacity = '0'; }, 1800);
}

// Init
document.addEventListener('DOMContentLoaded', () => {
  Carrito.actualizarBadge();
  Carrito.renderDrawer();
});

window.Carrito = Carrito;
window.abrirCarrito = abrirCarrito;
window.cerrarCarrito = cerrarCarrito;
window.scrollA = scrollA;
window.activarBuscador = activarBuscador;
window.agregarRapido = agregarRapido;
window.toast = toast;
