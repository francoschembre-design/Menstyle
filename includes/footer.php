<footer class="site-footer">
  <div class="footer-grid">
    <div>
      <h3 class="footer-brand"><?= e(NOMBRE_TIENDA) ?></h3>
      <p><?= e(LEMA_TIENDA) ?></p>
    </div>
    <div>
      <h4>Contacto</h4>
      <p><a href="https://wa.me/<?= e(WHATSAPP_NUMERO) ?>" target="_blank" rel="noopener">WhatsApp: 0414-1451010</a></p>
    </div>
    <div>
      <h4>Tienda</h4>
      <p><a href="/">Inicio</a></p>
      <p><a href="/carrito.php">Carrito</a></p>
    </div>
  </div>
  <div class="footer-bottom">
    &copy; <?= date('Y') ?> <?= e(NOMBRE_TIENDA) ?>. Todos los derechos reservados.
  </div>
</footer>
