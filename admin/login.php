<?php
/**
 * Ingreso de empleados.
 * Usuario inicial: admin  /  contraseña: admin123
 * (cámbiala desde phpMyAdmin o con el script de cambio de contraseña).
 */
require_once __DIR__ . '/funciones.php';
require __DIR__ . '/../conexion.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* Si ya inició sesión, no necesita volver a entrar */
if (!empty($_SESSION['empleado_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['usuario'] ?? '');
    $clave   = $_POST['clave'] ?? '';

    $st = $pdo->prepare('SELECT id, usuario, pass_hash, nombre, activo FROM empleados WHERE usuario = ? LIMIT 1');
    $st->execute([$usuario]);
    $emp = $st->fetch();

    if (!$emp || !(int)$emp['activo'] || !password_verify($clave, $emp['pass_hash'])) {
        /* Mensaje genérico a propósito: no revela si el usuario existe */
        $error = 'Usuario o contraseña incorrectos.';
    } else {
        session_regenerate_id(true);
        $_SESSION['empleado_id']     = (int)$emp['id'];
        $_SESSION['empleado_usuario'] = $emp['usuario'];
        $_SESSION['empleado_nombre']  = $emp['nombre'];
        header('Location: index.php');
        exit;
    }
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Ingreso de empleados · TetraStyle</title>
<link rel="stylesheet" href="../assets/hm.css?v=<?= @filemtime(__DIR__ . '/../assets/hm.css') ?>">
<link rel="stylesheet" href="admin.css?v=<?= @filemtime(__DIR__ . '/admin.css') ?>">
</head>
<body>

<div class="topbar">Área de empleados · Demo local</div>

<header class="header">
  <div class="header-inner">
    <a class="logo" href="../index.php">TetraStyle</a>
    <nav class="nav"><a href="../index.php#catalogo">Ver tienda</a></nav>
  </div>
</header>

<main class="section">
  <div class="login-wrap">
    <form class="login-card" method="post" autocomplete="off">
      <h1>Acceso de empleados</h1>
      <p>Ingresa para registrar ventas y administrar la tienda.</p>

      <?php if ($error !== ''): ?>
        <div class="login-err">⚠️ <?= e($error) ?></div>
      <?php endif; ?>

      <div class="field">
        <label for="usuario">Nombre de usuario</label>
        <input id="usuario" name="usuario" required autofocus
               value="<?= e($_POST['usuario'] ?? '') ?>" autocomplete="username">
      </div>
      <div class="field">
        <label for="clave">Contraseña</label>
        <input id="clave" name="clave" type="password" required autocomplete="current-password">
      </div>

      <button class="btn" type="submit">Ingresar</button>

      <p class="login-hint">Demo local: usuario <strong>admin</strong> · contraseña <strong>admin123</strong></p>
    </form>
  </div>
</main>

<footer class="footer"><div class="footer-bottom">Demo local · Sin relación con marcas reales</div></footer>
</body>
</html>
