<?php
/**
 * Boleta / ticket de compra
 * ------------------------------------------------------------------
 * El pedido se guarda en MySQL al pagar (guardar_pedido.php) y una copia
 * queda en el navegador (localStorage: tienda_pedido) para dibujar la boleta.
 * El número de venta viene del servidor. Aquí arriba van los datos de la tienda.
 *
 * ⚠️ Estos datos son de EJEMPLO. Cámbialos por los tuyos reales.
 *    (Para una boleta electrónica oficial ante SUNAT se necesita un RUC
 *     real y un proveedor de facturación electrónica.)
 */
$TIENDA = [
    'nombre'    => 'TetraStyle',
    'ruc'       => '20123456789',
    'direccion' => 'Av. Ejemplo 123, Lima - Perú',
    'telefono'  => '(01) 123-4567',
];
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Boleta · Tienda</title>
<link rel="stylesheet" href="assets/hm.css?v=<?= @filemtime(__DIR__ . '/assets/hm.css') ?>">
</head>
<body>

<div class="topbar no-print">Envío gratis en compras desde S/ 99 · Devoluciones en 30 días</div>

<header class="header no-print">
  <div class="header-inner">
    <a class="logo" href="index.php">TetraStyle</a>
    <nav class="nav">
      <?php foreach (['Mujer','Hombre','Niños','Accesorios'] as $n): ?>
        <a href="index.php#catalogo"><?= htmlspecialchars($n) ?></a>
      <?php endforeach; ?>
    </nav>
    <input class="search" type="search" placeholder="Buscar prenda…">
    <div class="icons">
      <button title="Cuenta">👤</button>
      <button title="Favoritos">♡</button>
      <a class="cart-link" href="carrito.php" title="Carrito">🛍️<span class="count cart-count">0</span></a>
    </div>
  </div>
</header>

<main class="section">
  <nav class="breadcrumb no-print">
    <a href="index.php">Inicio</a>
    <span>/</span>
    <span>Boleta</span>
  </nav>

  <div id="boleta-wrap">
    <div class="boleta" id="boleta">
      <!-- Lo dibuja el script -->
    </div>

    <div class="boleta-actions no-print">
      <button class="btn" id="btn-imprimir">🖨️ Imprimir boleta</button>
      <a class="btn btn-ghost" href="index.php#catalogo">Seguir comprando</a>
    </div>
  </div>
</main>

<footer class="footer no-print">
  <div class="footer-inner">
    <div><h4>Tienda</h4><ul><li>Mujer</li><li>Hombre</li><li>Niños</li><li>Accesorios</li></ul></div>
    <div><h4>Ayuda</h4><ul><li>Envíos</li><li>Devoluciones</li><li>Guía de tallas</li><li>Contacto</li></ul></div>
    <div><h4>Sobre nosotros</h4><ul><li>Nuestras tiendas</li><li>Trabaja con nosotros</li><li>Sostenibilidad</li></ul></div>
    <div><h4>Legal</h4><ul><li>Términos y condiciones</li><li>Privacidad</li><li>Cookies</li></ul></div>
  </div>
  <div class="footer-bottom">Demo · Diseño de ejemplo inspirado en tiendas de moda. Sin relación con marcas reales.</div>
</footer>

<script src="assets/carrito.js?v=<?= @filemtime(__DIR__ . '/assets/carrito.js') ?>"></script>
<script>
  (function () {
    var TIENDA = <?= json_encode($TIENDA, JSON_UNESCAPED_UNICODE) ?>;
    var el = document.getElementById('boleta');
    var pedido = null;

    try { pedido = JSON.parse(localStorage.getItem('tienda_pedido')); } catch (e) {}

    function money(v) { return 'S/ ' + Number(v || 0).toFixed(2); }
    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c];
    }); }

    var btn = document.getElementById('btn-imprimir');
    if (btn) btn.addEventListener('click', function () { window.print(); });

    if (!pedido) {
      el.innerHTML = '<p style="text-align:center;color:#9b9b9b;">No hay ninguna boleta para mostrar.</p>';
      var acts = document.querySelector('.boleta-actions');
      if (acts) acts.style.display = 'none';
      return;
    }

    var fecha = new Date(pedido.fecha);
    var fechaTxt = isNaN(fecha.getTime()) ? '' :
      fecha.toLocaleDateString('es-PE') + ' ' + fecha.toLocaleTimeString('es-PE', { hour: '2-digit', minute: '2-digit' });
    var numero = pedido.numero ? String(pedido.numero) : 'B001';
    var canal  = pedido.canal === 'web' ? 'Tienda online' : 'Mostrador';

    var filas = (pedido.items || []).map(function (i) {
      return '<div class="b-item">' +
        '<div class="b-row"><span>' + i.cantidad + '× ' + esc(i.nombre) + '</span>' +
        '<span>' + money(i.precio * i.cantidad) + '</span></div>' +
        '<div class="b-detail">Talla ' + esc(i.talla) + ' · ' + esc(i.color) + '</div>' +
      '</div>';
    }).join('');

    el.innerHTML =
      '<h2>' + esc(TIENDA.nombre) + '</h2>' +
      '<div class="b-center">RUC: ' + esc(TIENDA.ruc) + '</div>' +
      '<div class="b-center">' + esc(TIENDA.direccion) + '</div>' +
      '<div class="b-center">Tel: ' + esc(TIENDA.telefono) + '</div>' +
      '<hr>' +
      '<div class="b-center"><strong>BOLETA DE VENTA</strong></div>' +
      '<div class="b-row"><span>N°</span><span>' + numero + '</span></div>' +
      '<div class="b-row"><span>Fecha</span><span>' + esc(fechaTxt) + '</span></div>' +
      '<div class="b-row"><span>Canal</span><span>' + canal + '</span></div>' +
      '<hr>' +
      '<div class="b-row"><span>Cliente</span><span>' + esc(pedido.cliente.nombre) + '</span></div>' +
      '<div class="b-row"><span>DNI</span><span>' + esc(pedido.cliente.dni) + '</span></div>' +
      '<div class="b-row"><span>Teléfono</span><span>' + esc(pedido.cliente.telefono) + '</span></div>' +
      '<div class="b-row"><span>Correo</span><span>' + esc(pedido.cliente.correo) + '</span></div>' +
      '<div class="b-row"><span>Dirección</span><span>' + esc(pedido.cliente.direccion) + '</span></div>' +
      '<hr>' +
      filas +
      '<hr>' +
      '<div class="b-total"><span>TOTAL</span><span>' + money(pedido.total) + '</span></div>' +
      '<hr>' +
      '<div class="b-center">¡Gracias por tu compra!</div>' +
      '<div class="b-center" style="margin-top:12px;font-size:11px;">Documento de demostración · Sin validez para SUNAT</div>';
  })();
</script>
</body>
</html>
