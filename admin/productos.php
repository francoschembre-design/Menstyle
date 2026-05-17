<?php
require __DIR__ . '/_layout.php';

$accion = $_GET['accion'] ?? 'lista';
$id     = (int)($_GET['id'] ?? 0);
$mensaje = '';

// ---------- POST: guardar / actualizar ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verificarCSRF($_POST['csrf'] ?? '')) die('CSRF inválido');

    $editar = !empty($_POST['id']);
    $nombre        = trim($_POST['nombre'] ?? '');
    $descripcion   = trim($_POST['descripcion'] ?? '');
    $precio        = (float)($_POST['precio'] ?? 0);
    $ofertaRaw     = $_POST['precio_oferta'] ?? '';
    $precio_oferta = ($ofertaRaw !== '' && (float)$ofertaRaw > 0) ? (float)$ofertaRaw : null;
    $categoria     = trim($_POST['categoria'] ?? 'general');
    $destacado     = !empty($_POST['destacado']) ? 1 : 0;
    $activo        = !empty($_POST['activo']) ? 1 : 0;
    $imagenActual  = $_POST['imagen_actual'] ?? '';
    $imagenPath    = $imagenActual;

    if ($nombre === '' || $precio <= 0) {
        header('Location: /admin/productos.php?ok=' . urlencode('Falta nombre o precio válido'));
        exit;
    }

    // Slug único: si colisiona, le agrega un sufijo numérico
    $slugBase = slugificar($nombre);
    $slug     = $slugBase;
    $i = 2;
    $checkSlug = $pdo->prepare("SELECT id FROM productos WHERE slug = ? AND id != ?");
    while (true) {
        $checkSlug->execute([$slug, $editar ? (int)$_POST['id'] : 0]);
        if (!$checkSlug->fetch()) break;
        $slug = $slugBase . '-' . $i++;
        if ($i > 100) break;
    }

    // Subida de imagen (validación de extensión + MIME real + tamaño)
    if (!empty($_FILES['imagen']['name']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
        $extPermitidas  = ['jpg','jpeg','png','webp'];
        $mimePermitidos = ['image/jpeg','image/png','image/webp'];
        $tmp = $_FILES['imagen']['tmp_name'];

        if (!in_array($ext, $extPermitidas)) {
            header('Location: /admin/productos.php?ok=' . urlencode('Formato no permitido (jpg/png/webp)'));
            exit;
        }
        if ($_FILES['imagen']['size'] >= 5 * 1024 * 1024) {
            header('Location: /admin/productos.php?ok=' . urlencode('Imagen demasiado grande (máx 5 MB)'));
            exit;
        }
        $info = @getimagesize($tmp);
        if (!$info || !in_array($info['mime'], $mimePermitidos)) {
            header('Location: /admin/productos.php?ok=' . urlencode('El archivo no es una imagen válida'));
            exit;
        }

        $nombreLimpio = preg_replace('/[^a-z0-9.]/i','_', basename($_FILES['imagen']['name']));
        $dest = '/uploads/productos/' . time() . '_' . $nombreLimpio;
        $destAbs = __DIR__ . '/../' . ltrim($dest, '/');
        if (move_uploaded_file($tmp, $destAbs)) {
            $imagenPath = $dest;
        }
    }

    if ($editar) {
        $stmt = $pdo->prepare("UPDATE productos SET nombre=?, slug=?, descripcion=?, precio=?, precio_oferta=?, categoria=?, imagen_principal=?, destacado=?, activo=? WHERE id=?");
        $stmt->execute([$nombre,$slug,$descripcion,$precio,$precio_oferta,$categoria,$imagenPath,$destacado,$activo,(int)$_POST['id']]);
        $mensaje = 'Producto actualizado.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO productos (nombre,slug,descripcion,precio,precio_oferta,categoria,imagen_principal,destacado,activo) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->execute([$nombre,$slug,$descripcion,$precio,$precio_oferta,$categoria,$imagenPath,$destacado,$activo]);
        $mensaje = 'Producto creado.';
    }
    header('Location: /admin/productos.php?ok=' . urlencode($mensaje));
    exit;
}

// ---------- ELIMINAR (soft-delete) ----------
if ($accion === 'desactivar' && $id) {
    if (!verificarCSRF($_GET['csrf'] ?? '')) die('CSRF inválido');
    $pdo->prepare("UPDATE productos SET activo = 1 - activo WHERE id = ?")->execute([$id]);
    header('Location: /admin/productos.php');
    exit;
}

// ---------- FORMULARIO (crear/editar) ----------
if ($accion === 'editar' || $accion === 'nuevo') {
    $producto = $accion === 'editar' ? obtenerProducto($pdo, $id) : null;
    render_admin_header($producto ? 'Editar producto' : 'Nuevo producto', 'productos');
    ?>
    <h2><?= $producto ? 'Editar' : 'Nuevo' ?> producto</h2>
    <form method="POST" enctype="multipart/form-data" class="form">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <?php if ($producto): ?><input type="hidden" name="id" value="<?= (int)$producto['id'] ?>"><?php endif; ?>
      <input type="hidden" name="imagen_actual" value="<?= e($producto['imagen_principal'] ?? '') ?>">

      <div class="row">
        <div><label>Nombre *</label>
          <input type="text" name="nombre" required value="<?= e($producto['nombre'] ?? '') ?>"></div>
      </div>
      <div class="row">
        <div><label>Descripción</label>
          <textarea name="descripcion" rows="4"><?= e($producto['descripcion'] ?? '') ?></textarea></div>
      </div>
      <div class="row cols-2">
        <div><label>Precio *</label>
          <input type="number" name="precio" step="0.01" min="0" required value="<?= e($producto['precio'] ?? '') ?>"></div>
        <div><label>Precio oferta</label>
          <input type="number" name="precio_oferta" step="0.01" min="0" value="<?= e($producto['precio_oferta'] ?? '') ?>"></div>
      </div>
      <div class="row cols-2">
        <div><label>Categoría</label>
          <select name="categoria">
            <option value="general" <?= ($producto['categoria']??'')==='general'?'selected':'' ?>>General</option>
            <option value="mas_vendidos" <?= ($producto['categoria']??'')==='mas_vendidos'?'selected':'' ?>>Más vendidos</option>
            <option value="ofertas" <?= ($producto['categoria']??'')==='ofertas'?'selected':'' ?>>Ofertas</option>
          </select>
        </div>
        <div style="display:flex;gap:18px;align-items:flex-end">
          <label style="display:flex;gap:6px;align-items:center">
            <input type="checkbox" name="destacado" <?= !empty($producto['destacado'])?'checked':'' ?>> Destacado (hero)
          </label>
          <label style="display:flex;gap:6px;align-items:center">
            <input type="checkbox" name="activo" <?= !isset($producto['activo']) || $producto['activo']?'checked':'' ?>> Activo
          </label>
        </div>
      </div>
      <div class="row">
        <div>
          <label>Imagen principal</label>
          <input type="file" name="imagen" accept="image/*" data-preview="#preview-img">
          <img id="preview-img" src="<?= e($producto['imagen_principal'] ?? '') ?>" style="<?= empty($producto['imagen_principal'])?'display:none;':'' ?>max-width:200px;margin-top:10px;border-radius:8px">
        </div>
      </div>
      <div style="display:flex;gap:10px;margin-top:20px">
        <button class="btn-a" type="submit">Guardar</button>
        <a class="btn-a outline" href="/admin/productos.php">Cancelar</a>
      </div>
    </form>

    <?php if ($producto): ?>
      <p style="margin-top:24px;color:#8b8f9b;font-size:13px">
        Para editar variantes (tallas, colores y stock) ve a
        <a href="/admin/stock.php?producto=<?= (int)$producto['id'] ?>" style="color:#00b3ff">Stock →</a>
      </p>
    <?php endif; ?>
    <?php
    render_admin_footer();
    exit;
}

// ---------- LISTA ----------
$productos = $pdo->query("SELECT p.*, (SELECT COALESCE(SUM(stock),0) FROM variantes WHERE producto_id=p.id) AS stock_total FROM productos p ORDER BY p.creado_en DESC")->fetchAll();
render_admin_header('Productos', 'productos');
?>
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px">
  <h2 style="margin:0">Productos</h2>
  <a href="/admin/productos.php?accion=nuevo" class="btn-a">+ Nuevo producto</a>
</div>

<?php if (!empty($_GET['ok'])): ?>
  <div style="background:rgba(46,204,113,.15);border:1px solid #2ecc71;color:#2ecc71;padding:10px;border-radius:6px;margin-bottom:14px"><?= e($_GET['ok']) ?></div>
<?php endif; ?>

<div class="table-wrap">
  <table>
    <thead>
      <tr><th></th><th>Nombre</th><th>Precio</th><th>Stock</th><th>Cat.</th><th>Estado</th><th></th></tr>
    </thead>
    <tbody>
      <?php foreach ($productos as $p): ?>
        <tr>
          <td data-label="Foto"><img src="<?= e($p['imagen_principal']) ?>" style="width:50px;height:60px;object-fit:cover;border-radius:6px"></td>
          <td data-label="Producto"><strong><?= e($p['nombre']) ?></strong><br><small style="color:#8b8f9b"><?= e($p['slug']) ?></small></td>
          <td data-label="Precio">$<?= number_format($p['precio'], 2) ?>
            <?php if ($p['precio_oferta']): ?><br><small style="color:#00b3ff">Oferta: $<?= number_format($p['precio_oferta'],2) ?></small><?php endif; ?>
          </td>
          <td data-label="Stock">
            <?php $st = (int)$p['stock_total']; ?>
            <span class="stock-pill <?= $st==0?'rojo':($st<=10?'amber':'verde') ?>"><?= $st ?></span>
          </td>
          <td data-label="Categoría"><?= e($p['categoria']) ?><?php if ($p['destacado']): ?> ⭐<?php endif; ?></td>
          <td data-label="Estado"><?= $p['activo'] ? '<span style="color:#2ecc71">Activo</span>' : '<span style="color:#8b8f9b">Oculto</span>' ?></td>
          <td style="white-space:nowrap;display:flex;gap:6px;flex-wrap:wrap">
            <a class="btn-a outline" href="/admin/productos.php?accion=editar&id=<?= (int)$p['id'] ?>" style="padding:8px 14px;font-size:12px">Editar</a>
            <a class="btn-a outline" href="/admin/stock.php?producto=<?= (int)$p['id'] ?>" style="padding:8px 14px;font-size:12px">Stock</a>
            <a class="btn-a danger" href="/admin/productos.php?accion=desactivar&id=<?= (int)$p['id'] ?>&csrf=<?= e($csrf) ?>"
               style="padding:8px 14px;font-size:12px" data-confirm="¿Activar/desactivar este producto?">
               <?= $p['activo'] ? 'Ocultar' : 'Activar' ?>
            </a>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php render_admin_footer(); ?>
