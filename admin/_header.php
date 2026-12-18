<?php
/** Cabecera compartida del panel (requiere auth.php arriba). */
$tituloPagina = $tituloPagina ?? 'Panel de empleados';
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($tituloPagina) ?> · TetraStyle</title>
<link rel="stylesheet" href="../assets/hm.css?v=<?= @filemtime(__DIR__ . '/../assets/hm.css') ?>">
<link rel="stylesheet" href="admin.css?v=<?= @filemtime(__DIR__ . '/admin.css') ?>">
</head>
<body>

<div class="topbar no-print">Área de empleados · Demo local</div>

<header class="header no-print">
  <div class="header-inner">
    <a class="logo" href="index.php">TetraStyle</a>
    <nav class="nav">
      <a href="index.php" <?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'class="active"' : '' ?>>Panel</a>
      <a href="ventas.php" <?= basename($_SERVER['PHP_SELF']) === 'ventas.php' ? 'class="active"' : '' ?>>Registrar venta</a>
      <a href="agregar.php" <?= basename($_SERVER['PHP_SELF']) === 'agregar.php' ? 'class="active"' : '' ?>>Agregar producto</a>
      <?php if ($EMPLEADO['es_admin']): ?>
        <a href="empleados.php" <?= basename($_SERVER['PHP_SELF']) === 'empleados.php' ? 'class="active"' : '' ?>>Empleados</a>
        <a href="cuadros.php" <?= basename($_SERVER['PHP_SELF']) === 'cuadros.php' ? 'class="active"' : '' ?>>Cuadros</a>
      <?php endif; ?>
      <a href="../index.php#catalogo">Ver tienda</a>
    </nav>
    <div class="icons">
      <span class="user-tag">👤 <?= e($EMPLEADO['nombre']) ?></span>
      <a href="logout.php" title="Cerrar sesión">↪</a>
    </div>
  </div>
</header>
