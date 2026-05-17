/* =========================================================
   MenStyle - Carrusel del hero
   - Cambia solo cada 10s
   - Centro: opacity 1, scale 1, sin blur
   - Laterales: opacity .6, blur 2px, scale .85
   - Pausa al hacer hover
   ========================================================= */

const Carrusel = {
  items: [],
  current: 0,
  interval: null,
  TIEMPO: 10000,

  init(destacados) {
    this.items = destacados;
    if (!this.items.length) return;
    const track = document.getElementById('carrusel-track');
    const dots  = document.getElementById('carrusel-dots');
    if (!track) return;

    track.innerHTML = this.items.map((p, i) => `
      <div class="carrusel-item" data-idx="${i}" onclick="Carrusel.click(${i})">
        <img src="${p.imagen_principal}" alt="${p.nombre}" loading="lazy">
        <div class="overlay">
          <h3>${p.nombre}</h3>
          <div class="precio">$${parseFloat(p.precio).toFixed(2)}</div>
        </div>
      </div>
    `).join('');

    dots.innerHTML = this.items.map((_, i) =>
      `<button data-idx="${i}" onclick="Carrusel.ir(${i})" aria-label="Ir al producto ${i+1}"></button>`
    ).join('');

    this.render();
    this.start();

    // Pausa con hover (desktop) o touch (móvil)
    const wrap = document.getElementById('carrusel-wrap');
    wrap.addEventListener('mouseenter', () => this.stop());
    wrap.addEventListener('mouseleave', () => this.start());
    wrap.addEventListener('touchstart', () => this.stop(), { passive: true });
    wrap.addEventListener('touchend',   () => this.start(), { passive: true });
  },

  render() {
    const total = this.items.length;
    document.querySelectorAll('.carrusel-item').forEach((el, i) => {
      el.classList.remove('pos-left', 'pos-center', 'pos-right');
      const rel = ((i - this.current) % total + total) % total;
      if (rel === 0) el.classList.add('pos-center');
      else if (rel === 1) el.classList.add('pos-right');
      else if (rel === total - 1) el.classList.add('pos-left');
    });
    document.querySelectorAll('#carrusel-dots button').forEach((d, i) => {
      d.classList.toggle('active', i === this.current);
    });
  },

  siguiente() {
    this.current = (this.current + 1) % this.items.length;
    this.render();
  },

  ir(i) {
    this.current = i;
    this.render();
    this.reset();
  },

  click(i) {
    // Si es el central, abrir modal. Si no, ir hacia él.
    if (i === this.current) {
      const producto = this.items[i];
      if (window.Modal && producto) Modal.abrir(producto);
    } else {
      this.ir(i);
    }
  },

  start() {
    this.stop();
    this.interval = setInterval(() => this.siguiente(), this.TIEMPO);
  },

  stop() {
    if (this.interval) clearInterval(this.interval);
    this.interval = null;
  },

  reset() {
    if (this.interval) { this.stop(); this.start(); }
  }
};

window.Carrusel = Carrusel;
