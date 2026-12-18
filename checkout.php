<?php
/**
 * Checkout · datos del cliente
 * ------------------------------------------------------------------
 * Recoge los datos y genera la boleta (boleta.php).
 * El carrito y el pedido viven en el navegador (localStorage).
 */
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Finalizar compra · Tienda</title>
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
    <a href="carrito.php">Carrito</a>
    <span>/</span>
    <span>Finalizar compra</span>
  </nav>

  <h1 class="page-title">Finalizar compra</h1>

  <div class="cart-layout">
    <div class="checkout-main">
      <h2 class="checkout-h2">Datos del cliente</h2>
      <p class="checkout-note">Completa tus datos para generar la boleta de tu compra.</p>

      <form id="checkout-form" class="checkout-form" novalidate>
        <div class="field">
          <label for="f-nombre">Nombre completo</label>
          <input type="text" id="f-nombre" placeholder="Juan Pérez" required>
        </div>

        <div class="field-row">
          <div class="field">
            <label for="f-dni">DNI</label>
            <input type="text" id="f-dni" inputmode="numeric" maxlength="8" placeholder="12345678" required>
          </div>
          <div class="field">
            <label for="f-telefono">Teléfono</label>
            <input type="tel" id="f-telefono" placeholder="987654321" required>
          </div>
        </div>

        <div class="field">
          <label for="f-correo">Correo electrónico</label>
          <input type="email" id="f-correo" placeholder="tucorreo@ejemplo.com" required>
        </div>

        <div class="field">
          <label for="f-direccion">Dirección de envío</label>
          <input type="text" id="f-direccion" placeholder="Av. Ejemplo 123, Lima" required>
        </div>

        <button type="submit" class="btn add-btn">Generar boleta</button>
      </form>

      <p id="checkout-msg" class="checkout-msg"></p>
    </div>

    <aside class="cart-summary">
      <h3>Resumen</h3>
      <div id="checkout-items" class="checkout-items"></div>
      <hr>
      <div class="sum-row total">
        <span>Total</span>
        <span id="cart-total">S/ 0.00</span>
      </div>
      <a class="continue-link" href="carrito.php">← Volver al carrito</a>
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
<script>
  (function () {
    var T = window.TiendaCart;
    var cart = T ? T.getCart() : [];

    /* Resumen del carrito */
    var box = document.getElementById('checkout-items');
    if (box) {
      if (cart.length === 0) {
        box.innerHTML = '<p style="color:#9b9b9b;font-size:13px;">Tu carrito está vacío.</p>';
      } else {
        box.innerHTML = cart.map(function (i) {
          return '<div class="co-line">' +
            '<span>' + i.cantidad + '× ' + i.nombre + ' <em>(' + i.talla + ' · ' + i.color + ')</em></span>' +
            '<span>' + T.money(i.precio * i.cantidad) + '</span>' +
          '</div>';
        }).join('');
      }
    }

    /* Total */
    var totEl = document.getElementById('cart-total');
    if (totEl && T) totEl.textContent = T.money(T.total());

    /* Enviar el formulario: guardar en MySQL y luego mostrar la boleta */
    var form = document.getElementById('checkout-form');
    if (form) {
      form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        var msg = document.getElementById('checkout-msg');
        var btn = form.querySelector('button[type="submit"]');

        if (!cart.length) {
          msg.textContent = 'Tu carrito está vacío.'; msg.style.color = '#e50010'; return;
        }

        var nombre    = document.getElementById('f-nombre').value.trim();
        var dni       = document.getElementById('f-dni').value.trim();
        var telefono  = document.getElementById('f-telefono').value.trim();
        var correo    = document.getElementById('f-correo').value.trim();
        var direccion = document.getElementById('f-direccion').value.trim();

        if (!nombre || !telefono || !correo || !direccion) {
          msg.textContent = 'Completa todos los campos.'; msg.style.color = '#e50010'; return;
        }
        if (!/^\d{8}$/.test(dni)) {
          msg.textContent = 'El DNI debe tener 8 dígitos.'; msg.style.color = '#e50010'; return;
        }

        var datos = {
          fecha: new Date().toISOString(),
          cliente: { nombre: nombre, dni: dni, telefono: telefono, correo: correo, direccion: direccion },
          items: cart,
          total: T.total()
        };

        if (btn) { btn.disabled = true; btn.textContent = 'Guardando…'; }
        msg.style.color = '#9b9b9b';
        msg.textContent = 'Registrando tu compra…';

        fetch('guardar_pedido.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(datos)
        })
        .then(function (r) {
          return r.json().then(function (j) { return { estado: r.status, json: j }; });
        })
        .then(function (res) {
          if (!res.json.ok) throw new Error(res.json.error || 'No se pudo guardar.');

          var pedido = {
            id: res.json.id,
            numero: res.json.numero,
            canal: 'web',
            fecha: datos.fecha,
            cliente: datos.cliente,
            items: datos.items,
            total: datos.total
          };
          localStorage.setItem('tienda_pedido', JSON.stringify(pedido));

          /* Vaciar el carrito y ver la boleta */
          T.saveCart([]);
          window.location = 'boleta.php';
        })
        .catch(function (err) {
          if (btn) { btn.disabled = false; btn.textContent = 'Generar boleta'; }
          msg.style.color = '#e50010';
          msg.textContent = 'No se pudo registrar la compra: ' + err.message;
        });
      });
    }
  })();
</script>
</body>
</html>
