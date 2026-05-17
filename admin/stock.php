<?php
require __DIR__ . '/_layout.php';

// ---------- AJAX: actualizar stock de una variante ----------
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    if (!verificarCSRF($_POST['csrf'] ?? '')) { echo json_encode(['ok'=>false,'error'=>'csrf']); exit; }
    $id = (int)($_POST['id'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 0);
    if ($id <= 0 || $stock < 0) { echo json_encode(['ok'=>false,'error'=>'datos inválidos']); exit; }
    $pdo->prepare("UPDATE variantes SET stock = ? WHERE id = ?")->execute([$stock, $id]);
    echo json_encode(['ok'=>true]);
    exit;
}

// ---------- POST: agregar nueva variante ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'nueva_variante') {
    if (!verificarCSRF($_POST['csrf'] ?? '')) die('CSRF inválido');
    $pid    = (int)$_POST['producto_id'];
    $talla  = trim($_POST['talla'] ?? '');
    $color  = trim($_POST['color'] ?? '');
    $hex    = trim($_POST['color_hex'] ?? '');
    $stock  = max(0, (int)($_POST['stock'] ?? 0));
    $pdo->prepare("INSERT INTO variantes (producto_id, talla, color, color_hex, stock) VALUES (?,?,?,?,?)")
        ->execute([$pid, $talla, $color, $hex, $stock]);
    header('Location: /admin/stock.php?producto=' . $pid);
    exit;
}

// ---------- ELIMINAR VARIANTE ----------
if (($_GET['accion'] ?? '') === 'borrar_variante') {
    if (!verificarCSRF($_GET['csrf'] ?? '')) die('CSRF inválido');
    $vid = (int)$_GET['vid'];
    $pid = (int)$_GET['producto'];
    $pdo->prepare("DELETE FROM variantes WHERE id = ?")->execute([$vid]);
    header('Location: /admin/stock.php?producto=' . $pid);
    exit;
}

$productoId = (int)($_GET['producto'] ?? 0);

if ($productoId) {
    $producto  = obtenerProducto($pdo, $productoId);
    $variantes = obtenerVariantes($pdo, $productoId);
    render_admin_header('Stock · '.$producto['nombre'], 'stock');
    ?>
    <p><a href="/admin/stock.php" style="color:#8b8f9b;font-size:13px">← Todos los productos</a></p>
    <h2>Stock: <?= e($producto['nombre']) ?></h2>

    <div class="table-wrap" style="margin-bottom:24px">
      <table>
        <thead><tr><th>Talla</th><th>Color</th><th>Stock</th><th>Estado</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($variantes as $v):
            $est = $v['stock']==0?'rojo':($v['stock']<=10?'amber':'verde');
            $lbl = $v['stock']==0?'Agotado':($v['stock']<=10?'Bajo':'OK');
          ?>
            <tr>
              <td data-label="Talla"><strong><?= e($v['talla']) ?></strong></td>
              <td data-label="Color">
                <span>
                <?php if ($v['color_hex']): ?>
                  <span style="display:inline-block;width:16px;height:16px;border-radius:50%;background:<?= e($v['color_hex']) ?>;vertical-align:middle;margin-right:6px;border:1px solid #2a2f3a"></span>
                <?php endif; ?>
                <?= e($v['color']) ?>
                </span>
              </td>
              <td data-label="Stock"><input type="number" class="stock-input" data-variante-id="<?= (int)$v['id'] ?>" value="<?= (int)$v['stock'] ?>" min="0"></td>
              <td data-label="Estado"><span class="stock-pill <?= $est ?>"><?= $lbl ?></span></td>
              <td>
                <a class="btn-a danger" style="padding:8px 14px;font-size:12px"
                   data-confirm="¿Eliminar esta variante?"
                   href="/admin/stock.php?accion=borrar_variante&vid=<?= (int)$v['id'] ?>&producto=<?= $productoId ?>&csrf=<?= e($csrf) ?>">Eliminar variante</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <h3 style="font-size:16px;margin-bottom:12px">Agregar nueva variante</h3>
    <form method="POST" class="form" id="form-variante">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="accion" value="nueva_variante">
      <input type="hidden" name="producto_id" value="<?= $productoId ?>">

      <div class="row cols-2">
        <div><label>Talla</label>
          <select name="talla" required>
            <option value="">—</option><option>S</option><option>M</option><option>L</option><option>XL</option>
          </select>
        </div>
        <div><label>Stock inicial</label><input type="number" name="stock" min="0" value="0" required></div>
      </div>

      <div class="row">
        <div>
          <label>Color <span id="color-elegido" style="color:var(--a-oro);font-weight:600;letter-spacing:0;text-transform:none"></span></label>
          <div class="color-picker" id="color-picker"></div>
          <input type="hidden" name="color" id="color-name-input" required>
          <input type="hidden" name="color_hex" id="color-hex-input">
        </div>
      </div>

      <button class="btn-a" type="submit" style="margin-top:8px">+ Agregar variante</button>
    </form>

    <style>
      .color-picker { display:grid; grid-template-columns:repeat(auto-fill,minmax(86px,1fr)); gap:8px; }
      .color-swatch { display:flex; flex-direction:column; align-items:center; gap:6px; padding:10px 6px; background:var(--a-panel-2); border:2px solid var(--a-borde); border-radius:8px; cursor:pointer; transition:border-color .15s, background .15s; }
      .color-swatch:hover { border-color:var(--a-oro); }
      .color-swatch.active { border-color:var(--a-oro); background:rgba(0,179,255,.08); }
      .color-swatch-dot { width:30px; height:30px; border-radius:50%; border:1px solid #555; }
      .color-swatch-name { font-size:11px; color:var(--a-gris); text-align:center; }
      .color-swatch.active .color-swatch-name { color:var(--a-texto); font-weight:600; }
    </style>

    <script>
    (function(){
      const COLORES = [
        { nombre:'Negro',       hex:'#000000' },
        { nombre:'Blanco',      hex:'#ffffff' },
        { nombre:'Gris',        hex:'#808080' },
        { nombre:'Gris claro',  hex:'#cccccc' },
        { nombre:'Beige',       hex:'#d9c3a0' },
        { nombre:'Caqui',       hex:'#b5a07a' },
        { nombre:'Marrón',      hex:'#6b4226' },
        { nombre:'Vino',        hex:'#722f37' },
        { nombre:'Rojo',        hex:'#c0392b' },
        { nombre:'Naranja',     hex:'#e67e22' },
        { nombre:'Amarillo',    hex:'#f4c430' },
        { nombre:'Verde',       hex:'#2e7d32' },
        { nombre:'Verde oliva', hex:'#5b6f3b' },
        { nombre:'Azul marino', hex:'#1e3a8a' },
        { nombre:'Azul',        hex:'#2563eb' },
        { nombre:'Celeste',     hex:'#00b3ff' },
        { nombre:'Morado',      hex:'#6c3483' },
        { nombre:'Rosa',        hex:'#e91e63' }
      ];
      const picker = document.getElementById('color-picker');
      const nameInp = document.getElementById('color-name-input');
      const hexInp  = document.getElementById('color-hex-input');
      const label   = document.getElementById('color-elegido');
      picker.innerHTML = COLORES.map(c => `
        <div class="color-swatch" data-nombre="${c.nombre}" data-hex="${c.hex}">
          <span class="color-swatch-dot" style="background:${c.hex}"></span>
          <span class="color-swatch-name">${c.nombre}</span>
        </div>
      `).join('');
      picker.addEventListener('click', e => {
        const sw = e.target.closest('.color-swatch');
        if (!sw) return;
        picker.querySelectorAll('.color-swatch').forEach(s => s.classList.remove('active'));
        sw.classList.add('active');
        nameInp.value = sw.dataset.nombre;
        hexInp.value  = sw.dataset.hex;
        label.textContent = '— ' + sw.dataset.nombre;
      });
      document.getElementById('form-variante').addEventListener('submit', e => {
        if (!nameInp.value) { e.preventDefault(); alert('Elegí un color'); }
      });
    })();
    </script>
    <?php
    render_admin_footer();
    exit;
}

// ---------- LISTA DE PRODUCTOS PARA ELEGIR ----------
$productos = $pdo->query("
    SELECT p.*, COALESCE(SUM(v.stock),0) AS stock_total, COUNT(v.id) AS n_variantes
    FROM productos p LEFT JOIN variantes v ON v.producto_id = p.id
    WHERE p.activo = 1
    GROUP BY p.id
    ORDER BY p.nombre
")->fetchAll();

render_admin_header('Stock', 'stock');
?>
<h2>Control de stock</h2>
<p style="color:#8b8f9b;margin-bottom:18px;font-size:14px">Elige un producto para gestionar sus variantes (talla, color, stock).</p>

<div class="table-wrap">
  <table>
    <thead><tr><th></th><th>Producto</th><th>Variantes</th><th>Stock total</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($productos as $p): ?>
        <tr>
          <td data-label="Foto"><img src="<?= e($p['imagen_principal']) ?>" style="width:46px;height:54px;object-fit:cover;border-radius:6px"></td>
          <td data-label="Producto"><strong><?= e($p['nombre']) ?></strong></td>
          <td data-label="Variantes"><?= (int)$p['n_variantes'] ?></td>
          <td data-label="Stock total">
            <?php $st = (int)$p['stock_total']; ?>
            <span class="stock-pill <?= $st==0?'rojo':($st<=10?'amber':'verde') ?>"><?= $st ?></span>
          </td>
          <td><a class="btn-a" style="padding:10px 14px;font-size:13px" href="/admin/stock.php?producto=<?= (int)$p['id'] ?>">Gestionar variantes →</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php render_admin_footer(); ?>
