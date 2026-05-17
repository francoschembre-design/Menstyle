/* =========================================================
   MenStyle - Modal de detalle del producto
   Animación slide-up en móvil, fade centrado en desktop
   ========================================================= */

const Modal = {
  producto: null,
  talla: null,
  color: null,

  abrir(producto) {
    this.producto = producto;
    this.talla = null;
    this.color = null;
    this.render();
    document.getElementById('modal').classList.add('open');
    document.getElementById('modal-overlay').classList.add('open');
    document.body.style.overflow = 'hidden';
  },

  cerrar() {
    document.getElementById('modal').classList.remove('open');
    document.getElementById('modal-overlay').classList.remove('open');
    document.body.style.overflow = '';
  },

  render() {
    const p = this.producto;
    if (!p) return;
    const tallas = [...new Set((p.variantes || []).map(v => v.talla).filter(Boolean))];
    const coloresMap = new Map();
    (p.variantes || []).forEach(v => {
      if (v.color) coloresMap.set(v.color, v.color_hex || '#888');
    });
    const colores = [...coloresMap.entries()];
    const oferta = p.precio_oferta && parseFloat(p.precio_oferta) > 0;
    const precioFinal = oferta ? p.precio_oferta : p.precio;

    const body = document.getElementById('modal-body');
    body.innerHTML = `
      <img class="modal-img" src="${p.imagen_principal}" alt="${p.nombre}">
      <div style="padding:20px 20px 28px">
        <h2 class="modal-nombre">${p.nombre}</h2>
        <div class="modal-precio">
          $${parseFloat(precioFinal).toFixed(2)}
          ${oferta ? `<span class="antes">$${parseFloat(p.precio).toFixed(2)}</span>` : ''}
        </div>
        <p class="modal-descripcion">${p.descripcion || ''}</p>

        ${tallas.length ? `
        <div class="modal-selector">
          <h4>Talla</h4>
          <div class="filtros-row" id="modal-tallas">
            ${tallas.map(t => {
              const stockT = (p.variantes||[]).filter(v => v.talla === t).reduce((s,v)=>s+parseInt(v.stock||0),0);
              return `<button class="pill" data-talla="${t}" ${stockT<=0?'disabled':''}>${t}</button>`;
            }).join('')}
          </div>
        </div>` : ''}

        ${colores.length ? `
        <div class="modal-selector">
          <h4>Color</h4>
          <div class="filtros-row" id="modal-colores">
            ${colores.map(([c, hex]) => `
              <button class="color-circle" data-color="${c}"
                      style="background:${hex}" title="${c}"></button>
            `).join('')}
          </div>
        </div>` : ''}

        <div class="modal-stock" id="modal-stock"></div>

        <div class="modal-actions">
          <button class="btn btn-primary btn-block" id="btn-comprar-ya">COMPRAR YA</button>
          <button class="btn btn-outline btn-block" id="btn-add-cart">Añadir al carrito</button>
        </div>
      </div>
    `;

    document.querySelectorAll('#modal-tallas .pill').forEach(b => {
      b.addEventListener('click', () => {
        if (b.disabled) return;
        this.talla = this.talla === b.dataset.talla ? null : b.dataset.talla;
        this.refrescarSelectores();
      });
    });
    document.querySelectorAll('#modal-colores .color-circle').forEach(b => {
      b.addEventListener('click', () => {
        if (b.dataset.disabled === '1') return;
        this.color = this.color === b.dataset.color ? null : b.dataset.color;
        this.refrescarSelectores();
      });
    });

    document.getElementById('btn-comprar-ya').addEventListener('click', () => this.comprarYa());
    document.getElementById('btn-add-cart').addEventListener('click', () => this.aniadirCarrito(false));

    this.refrescarSelectores();
  },

  refrescarSelectores() {
    const p = this.producto;
    // marcar activos
    document.querySelectorAll('#modal-tallas .pill').forEach(b => {
      b.classList.toggle('active', b.dataset.talla === this.talla);
    });
    document.querySelectorAll('#modal-colores .color-circle').forEach(b => {
      b.classList.toggle('active', b.dataset.color === this.color);
    });

    // deshabilitar colores que no tengan stock con la talla actual
    document.querySelectorAll('#modal-colores .color-circle').forEach(b => {
      const c = b.dataset.color;
      const hayStock = (p.variantes||[]).some(v =>
        v.color === c && (!this.talla || v.talla === this.talla) && parseInt(v.stock||0) > 0
      );
      b.dataset.disabled = hayStock ? '0' : '1';
    });

    // mostrar stock del combo elegido
    const stockEl = document.getElementById('modal-stock');
    let stock = null;
    if (this.talla && this.color) {
      const v = (p.variantes||[]).find(v => v.talla === this.talla && v.color === this.color);
      stock = v ? parseInt(v.stock) : 0;
    } else if (this.talla) {
      stock = (p.variantes||[]).filter(v => v.talla === this.talla).reduce((s,v)=>s+parseInt(v.stock||0),0);
    } else if (this.color) {
      stock = (p.variantes||[]).filter(v => v.color === this.color).reduce((s,v)=>s+parseInt(v.stock||0),0);
    }

    if (stock === null) {
      stockEl.textContent = 'Elige talla y color';
      stockEl.className = 'modal-stock';
    } else if (stock <= 0) {
      stockEl.textContent = 'Sin stock para esta combinación';
      stockEl.className = 'modal-stock agotado';
    } else if (stock <= 3) {
      stockEl.textContent = `Quedan solo ${stock} unidades`;
      stockEl.className = 'modal-stock bajo';
    } else {
      stockEl.textContent = `${stock} disponibles`;
      stockEl.className = 'modal-stock';
    }
  },

  validar() {
    const p = this.producto;
    const hayTallas  = (p.variantes||[]).some(v => v.talla);
    const hayColores = (p.variantes||[]).some(v => v.color);
    if (hayTallas && !this.talla)   { toast('Selecciona una talla'); return false; }
    if (hayColores && !this.color)  { toast('Selecciona un color'); return false; }
    const v = (p.variantes||[]).find(v =>
      (!this.talla || v.talla === this.talla) && (!this.color || v.color === this.color)
    );
    if (v && parseInt(v.stock) <= 0) { toast('Sin stock para esta combinación'); return false; }
    return true;
  },

  aniadirCarrito(redirigir) {
    if (!this.validar()) return;
    Carrito.agregar(this.producto, this.talla, this.color, 1);
    toast('Añadido al carrito');
    if (redirigir) {
      this.cerrar();
      window.location.href = '/carrito.php?checkout=1';
    }
  },

  comprarYa() {
    if (!this.validar()) return;
    Carrito.agregar(this.producto, this.talla, this.color, 1);
    this.cerrar();
    window.location.href = '/carrito.php?checkout=1';
  }
};

window.Modal = Modal;
document.addEventListener('keydown', e => { if (e.key === 'Escape') Modal.cerrar(); });
