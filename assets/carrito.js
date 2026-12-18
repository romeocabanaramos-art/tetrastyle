/* =========================================================
   Tienda · Carrito (se guarda en el navegador)
   ---------------------------------------------------------
   Guarda una lista de prendas: { id, nombre, precio, img,
   talla, color, cantidad }.  Lo usan producto.php y carrito.php.
   ========================================================= */
(function () {
  'use strict';

  var KEY = 'tienda_carrito';

  /* ---------- Datos ---------- */
  function getCart() {
    try { return JSON.parse(localStorage.getItem(KEY)) || []; }
    catch (e) { return []; }
  }
  function saveCart(c) {
    try { localStorage.setItem(KEY, JSON.stringify(c)); } catch (e) {}
    updateBadge();
  }
  function count() {
    return getCart().reduce(function (n, i) { return n + (i.cantidad || 0); }, 0);
  }
  function total() {
    return getCart().reduce(function (s, i) { return s + (i.precio || 0) * (i.cantidad || 0); }, 0);
  }
  function money(v) { return 'S/ ' + Number(v || 0).toFixed(2); }

  function updateBadge() {
    var n = count();
    document.querySelectorAll('.cart-count').forEach(function (el) { el.textContent = n; });
  }

  /* ---------- Panel "Producto agregado" (estilo Falabella) ---------- */
  function mostrarPanel(item) {
    var panel = document.getElementById('cart-panel');
    if (!panel) return;
    var img  = panel.querySelector('.cp-img');
    var txt  = panel.querySelector('.cp-txt');
    var cant = panel.querySelector('.cp-cant');
    if (img)  img.src = item.img;
    if (txt)  txt.textContent = item.nombre;
    if (cant) cant.textContent = item.cantidad + ' x ' + money(item.precio) +
                                 ' · Talla ' + item.talla + ' · ' + item.color;
    panel.classList.add('show');
    clearTimeout(panel._t);
    panel._t = setTimeout(function () { panel.classList.remove('show'); }, 7000);
  }
  function cerrarPanel() {
    var panel = document.getElementById('cart-panel');
    if (panel) panel.classList.remove('show');
  }

  /* ---------- Ficha de producto: "Añadir a la cesta" ---------- */
  var addBtn = document.getElementById('add-to-cart');
  if (addBtn) {
    addBtn.addEventListener('click', function () {
      var msg   = document.getElementById('cart-msg');
      var size  = document.querySelector('.size-btn.active');
      var color = document.querySelector('.swatch.active');

      if (!size) {
        if (msg) { msg.textContent = 'Elige una talla, por favor.'; msg.style.color = '#e50010'; }
        return;
      }

      var item = {
        id:       addBtn.dataset.id,
        nombre:   addBtn.dataset.nombre,
        precio:   parseFloat(addBtn.dataset.precio),
        img:      addBtn.dataset.img,
        talla:    size.textContent.trim(),
        color:    color ? (color.dataset.nombre || color.title || '') : '',
        cantidad: 1
      };

      var cart = getCart();
      var found = cart.find(function (x) {
        return x.id === item.id && x.talla === item.talla && x.color === item.color;
      });
      if (found) { found.cantidad += 1; } else { cart.push(item); }
      saveCart(cart);

      if (msg) { msg.textContent = ''; }
      mostrarPanel(found || item);
    });
  }

  var seguir = document.getElementById('cp-seguir');
  if (seguir) seguir.addEventListener('click', cerrarPanel);

  /* ---------- Página del carrito ---------- */
  function renderCart() {
    var cont = document.getElementById('cart-items');
    if (!cont) return;

    var cart    = getCart();
    var empty   = document.getElementById('cart-empty');
    var summary = document.getElementById('cart-summary');

    if (cart.length === 0) {
      if (empty)   empty.style.display = '';
      if (summary) summary.style.display = 'none';
      cont.innerHTML = '';
      return;
    }
    if (empty)   empty.style.display = 'none';
    if (summary) summary.style.display = '';

    cont.innerHTML = cart.map(function (item, i) {
      return '<div class="ci">' +
        '<div class="ci-img"><img src="' + item.img + '" alt=""></div>' +
        '<div class="ci-info">' +
          '<div class="ci-name">' + item.nombre + '</div>' +
          '<div class="ci-meta">Talla ' + item.talla + ' · ' + item.color + '</div>' +
          '<div class="ci-qty">' +
            '<button type="button" data-accion="menos" data-i="' + i + '">−</button>' +
            '<span>' + item.cantidad + '</span>' +
            '<button type="button" data-accion="mas" data-i="' + i + '">+</button>' +
          '</div>' +
        '</div>' +
        '<div class="ci-right">' +
          '<div class="ci-price">' + money(item.precio * item.cantidad) + '</div>' +
          '<button type="button" class="ci-del" data-accion="quitar" data-i="' + i + '">Quitar</button>' +
        '</div>' +
      '</div>';
    }).join('');

    var t = money(total());
    ['cart-total', 'cart-total-2'].forEach(function (id) {
      var el = document.getElementById(id);
      if (el) el.textContent = t;
    });

    cont.querySelectorAll('button[data-accion]').forEach(function (b) {
      b.addEventListener('click', function () {
        var i = parseInt(b.dataset.i, 10);
        var c = getCart();
        if (b.dataset.accion === 'mas')    c[i].cantidad += 1;
        if (b.dataset.accion === 'menos')  c[i].cantidad = Math.max(1, c[i].cantidad - 1);
        if (b.dataset.accion === 'quitar') c.splice(i, 1);
        saveCart(c);
        renderCart();
      });
    });
  }

  window.TiendaCart = { getCart: getCart, saveCart: saveCart, count: count, total: total, money: money, render: renderCart };

  /* ---------- Al cargar la página ---------- */
  updateBadge();
  if (document.getElementById('cart-page')) renderCart();
})();
