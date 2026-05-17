<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

$error = '';
$expired = isset($_GET['expired']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario  = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM admins WHERE usuario = ? LIMIT 1");
    $stmt->execute([$usuario]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_usuario'] = $admin['usuario'];
        $_SESSION['ultima_actividad'] = time();
        header('Location: /admin/dashboard.php');
        exit;
    }
    $error = 'Usuario o contraseña incorrectos';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Admin · MenStyle</title>
<link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>
<div class="login-wrap">
  <div class="login-box">
    <h1>MENSTYLE</h1>
    <p>Panel administrativo</p>

    <?php if ($expired): ?>
      <div class="login-error">Tu sesión expiró por inactividad.</div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="login-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
      <div class="form" style="background:transparent;border:none;padding:0">
        <div class="row">
          <div>
            <label>Usuario</label>
            <input type="text" name="usuario" required autofocus>
          </div>
        </div>
        <div class="row">
          <div>
            <label>Contraseña</label>
            <input type="password" name="password" required>
          </div>
        </div>
        <button type="submit" class="btn-a" style="width:100%;padding:12px">ENTRAR</button>
      </div>
    </form>
  </div>
</div>
</body>
</html>
