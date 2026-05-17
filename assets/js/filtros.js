/* =========================================================
   MenStyle - Buscador + filtros de talla/color
   Filtrado en tiempo real sobre el JSON cargado de /api/productos.php
   ========================================================= */

const Filtros = {
  productos: [],
  estado: {
    busqueda: '',
    talla: null,
    color: null
  },

  async init() {
    try {
      const res = await fetch('/api/productos.php');
      this.productos = await res.json();
    } catch (e) {
      console.error('Error cargando productos:', e);
      return;
    }
    this.render();
    this.bindEventos();
    // Exponer para otros módulos
    window.PRODUCTOS = this.productos;

    // Inicializar carrusel con destacados
    const destacados = this.productos.filter(p => p.destacado == 1);
    if (window.Carrusel) Carrusel.init(destacados);
  },

  bindEventos() {
    document.getElementById('buscador-input')?.addEventListener('input', e => {
      this.estado.busqueda = e.target.value.toLowerCase().trim();
      this.render();
    });

    document.querySelectorAll('[data-filtro-talla]').forEach(btn => {
      btn.addEventListener('click', () => {
        const t = btn.dataset.filtroTalla;
        this.estado.talla = this.estado.talla === t ? null : t;
        this.render();
        this.refrescarBotones();
      });
    });

    document.querySelectorAll('[data-filtro-color]').forEach(btn => {
      btn.addEventListener('click', () => {
        const c = btn.dataset.filtroColor;
        this.estado.color = this.estado.color === c ? null : c;
        this.render();
        this.refrescarBotones();
      });
    });

    document.getElementById('btn-limpiar')?.addEventListener('click', () => {
      this.estado = { busqueda: '', talla: null, color: null };
      const inp = document.getElementById('buscador-input');
      if (inp) inp.value = '';
      this.render();
      this.refrescarBotones();
    });
  },

  refrescarBotones() {
    document.querySelectorAll('[data-filtro-talla]').forEach(btn => {
      btn.classList.toggle('active', btn.dataset.filtroTalla === this.estado.talla);
    });
    document.querySelectorAll('[data-filtro-color]').forEach(btn => {
      btn.classList.toggle('active', btn.dataset.filtroColor === this.estado.color);
    });
  },

  filtrar() {
    return this.productos.filter(p => {
      if (this.estado.busqueda && !p.nombre.toLowerCase().includes(this.estado.busqueda)) return false;

      if (this.estado.talla || this.estado.color) {
        const tieneCombo = (p.variantes || []).some(v => {
          if (v.stock <= 0) return false;
          if (this.estado.talla && v.talla !== this.estado.talla) return false;
          if (this.estado.color && v.color !== this.estado.color) return false;
          return true;
        });
        if (!tieneCombo) return false;
      }
      return true;
    });
  },

  render() {
    const cont = document.getElementById('grid-productos');
    if (!cont) return;
    const filtrados = this.filtrar();
    if (!filtrados.length) {
      cont.innerHTML = `<div class="empty-state" style="grid-column:1/-1">
        <h3>No encontramos productos</h3>
        <p>Probá con otros filtros o limpia la búsqueda.</p>
      </div>`;
      return;
    }
    cont.innerHTML = filtrados.map(p => this.cardHTML(p)).join('');
  },

  cardHTML(p) {
    const stockTot = (p.variantes || []).reduce((s, v) => s + parseInt(v.stock || 0), 0);
    const agotado = stockTot === 0;
    const oferta  = p.precio_oferta && parseFloat(p.precio_oferta) > 0;
    const precioFinal = oferta ? p.precio_oferta : p.precio;
    return `
      <article class="card" data-id="${p.id}">
        ${agotado ? '<span class="badge-agotado">AGOTADO</span>' : ''}
        ${oferta  ? '<span class="badge-oferta">OFERTA</span>' : ''}
        <div class="card-img-wrap" onclick='Modal.abrir(${this.safeJSON(p)})'>
          <img src="${p.imagen_principal}" alt="${p.nombre}" loading="lazy">
        </div>
        <div class="card-body">
          <div class="card-nombre">${p.nombre}</div>
          <div class="card-precio">
            $${parseFloat(precioFinal).toFixed(2)}
            ${oferta ? `<span class="precio-antes">$${parseFloat(p.precio).toFixed(2)}</span>` : ''}
          </div>
          <div class="card-actions">
            <button class="icon-btn" ${agotado?'disabled':''}
                    onclick='agregarRapido(${this.safeJSON(p)})' aria-label="Añadir al carrito">🛒</button>
            <button class="btn btn-primary" ${agotado?'disabled':''}
                    onclick='Modal.abrir(${this.safeJSON(p)})'>COMPRAR YA</button>
          </div>
        </div>
      </article>`;
  },

  safeJSON(obj) {
    return JSON.stringify(obj).replace(/'/g, '&#39;');
  }
};

document.addEventListener('DOMContentLoaded', () => Filtros.init());
window.Filtros = Filtros;
