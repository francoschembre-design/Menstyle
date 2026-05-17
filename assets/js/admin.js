/* =========================================================
   MenStyle - Admin: actualización de stock sin recargar
   ========================================================= */

document.addEventListener('DOMContentLoaded', () => {

  // Actualizar stock de cada variante
  document.querySelectorAll('.stock-input').forEach(inp => {
    inp.addEventListener('change', async (e) => {
      const id = inp.dataset.varianteId;
      const valor = parseInt(inp.value);
      if (isNaN(valor) || valor < 0) { alert('Valor inválido'); return; }

      try {
        const fd = new FormData();
        fd.append('id', id);
        fd.append('stock', valor);
        fd.append('csrf', document.querySelector('meta[name="csrf"]').content);

        const res = await fetch('/admin/stock.php?ajax=1', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.ok) {
          inp.style.borderColor = '#2ecc71';
          // actualizar pill de stock
          const pill = inp.closest('tr').querySelector('.stock-pill');
          if (pill) {
            pill.className = 'stock-pill ' + (valor === 0 ? 'rojo' : valor <= 10 ? 'amber' : 'verde');
            pill.textContent = valor === 0 ? 'Agotado' : valor <= 10 ? 'Bajo' : 'OK';
          }
          setTimeout(() => inp.style.borderColor = '', 1200);
        } else {
          alert('Error: ' + (data.error || 'desconocido'));
          inp.style.borderColor = '#e63946';
        }
      } catch (err) {
        alert('Error de red');
      }
    });
  });

  // Preview de imagen al subir
  document.querySelectorAll('input[type="file"][data-preview]').forEach(input => {
    input.addEventListener('change', e => {
      const file = e.target.files[0];
      const target = document.querySelector(input.dataset.preview);
      if (!file || !target) return;
      const reader = new FileReader();
      reader.onload = ev => { target.src = ev.target.result; target.style.display = 'block'; };
      reader.readAsDataURL(file);
    });
  });

  // Confirmar borrado
  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', e => {
      if (!confirm(el.dataset.confirm)) e.preventDefault();
    });
  });

  // Cambio de estado de pedido sin recargar
  document.querySelectorAll('.cambio-estado').forEach(sel => {
    sel.addEventListener('change', async e => {
      const pedidoId = sel.dataset.pedidoId;
      const fd = new FormData();
      fd.append('id', pedidoId);
      fd.append('estado', sel.value);
      fd.append('csrf', document.querySelector('meta[name="csrf"]').content);
      try {
        const res = await fetch('/admin/pedidos.php?ajax=estado', { method:'POST', body: fd });
        const data = await res.json();
        if (data.ok) {
          // refrescar pill
          const pill = sel.closest('tr').querySelector('.estado-pill');
          if (pill) {
            pill.className = 'estado-pill estado-' + sel.value;
            pill.textContent = sel.value;
          }
          sel.style.borderColor = '#2ecc71';
          setTimeout(() => sel.style.borderColor = '', 1200);
        } else {
          alert('Error: ' + (data.error || ''));
        }
      } catch (err) {
        alert('Error de red');
      }
    });
  });

});
