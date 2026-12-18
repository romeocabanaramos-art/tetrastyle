<?php
/**
 * Carrito de compras · estilo H&M
 * ------------------------------------------------------------------
 * Los productos del carrito viven en el navegador (localStorage) y
 * los dibuja assets/carrito.js. Aquí solo va la estructura (HTML).
 */
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tu carrito · Tienda</title>
<link rel="stylesheet" href="assets/hm.css?v=<?= @filemtime(__DIR__ . '/assets/hm.css') ?>">
</head>
<body id="cart-page">

<div class="topbar">Envío gratis en compras desde S/ 99 · Devoluciones en 30 días</div>

<header class="header">
  <div class="header-inner">
    <a class="logo" href="index.php">TetraStyle</a>
    <nav class="nav">
      <?php foreach (['Todas','Mujer','Hombre','Niños','Accesorios'] as $n): ?>
        <a href="index.php?cat=<?= urlencode($n) ?>#catalogo" data-nav="<?= $n ?>"><?= htmlspecialchars($n) ?></a>
      <?php endforeach; ?>
    </nav>
    <input class="search" id="buscador" type="search" placeholder="Buscar prenda…">
    <div class="icons">
      <button title="Cuenta">👤</button>
      <button title="Favoritos">♡</button>
      <a class="cart-link" href="carrito.php" title="Carrito">🛍️<span class="count cart-count">0</span></a>
    </div>
  </div>
</header>

<main class="section">
  <nav class="breadcrumb">
    <a href="index.php">Inicio</a>
    <span>/</span>
    <span>Carrito</span>
  </nav>

  <h1 class="page-title">Tu carrito</h1>

  <!-- Carrito vacío -->
  <div id="cart-empty" class="cart-empty" style="display:none;">
    <p>Tu carrito está vacío.</p>
    <a class="btn" href="index.php#catalogo">Seguir comprando</a>
  </div>

  <!-- Lista de productos -->
  <div class="cart-layout">
    <div id="cart-items" class="cart-items"></div>

    <!-- Resumen -->
    <aside id="cart-summary" class="cart-summary" style="display:none;">
      <h3>Resumen</h3>
      <div class="sum-row">
        <span>Subtotal</span>
        <span id="cart-total">S/ 0.00</span>
      </div>
      <div class="sum-row">
        <span>Envío</span>
        <span>Calculado al pagar</span>
      </div>
      <hr>
      <div class="sum-row total">
        <span>Total</span>
        <span id="cart-total-2">S/ 0.00</span>
      </div>
      <a class="btn add-btn" href="checkout.php">Finalizar compra</a>
      <a class="continue-link" href="index.php#catalogo">← Seguir comprando</a>
    </aside>
  </div>
</main>

<footer class="footer">
  <div class="footer-inner">
    <div><h4>Tienda</h4><ul><li>Mujer</li><li>Hombre</li><li>Niños</li><li>Accesorios</li></ul></div>
    <div><h4>Ayuda</h4><ul><li>Envíos</li><li>Devoluciones</li><li>Guía de tallas</li><li>Contacto</li></ul></div>
    <div><h4>Sobre nosotros</h4><ul><li>Nuestras tiendas</li><li>Trabaja con nosotros</li><li>Sostenibilidad</li></ul></div>
    <div><h4>Legal</h4><ul><li>Términos y condiciones</li><li>Privacidad</li><li>Cookies</li></ul></div>
  </div>
  <div class="footer-bottom">Demo · Diseño de ejemplo inspirado en tiendas de moda. Sin relación con marcas reales.</div>
</footer>

<script src="assets/carrito.js?v=<?= @filemtime(__DIR__ . '/assets/carrito.js') ?>"></script>
</body>
</html>
