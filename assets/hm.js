/* Tienda · interacciones del catálogo y la ficha de producto
   (El carrito se maneja en assets/carrito.js) */
(function () {
  'use strict';

  /* ============================================================
     CATÁLOGO (cuadros clicables + buscador)
     ============================================================ */
  var buscador   = document.getElementById('buscador');
  var navEnlaces = Array.prototype.slice.call(document.querySelectorAll('.nav a[data-nav]'));
  var subnavs    = Array.prototype.slice.call(document.querySelectorAll('.subnav'));
  var cuadros    = Array.prototype.slice.call(document.querySelectorAll('.cuadro'));
  var modoCuadro = document.body.dataset.modo === 'cuadro';

  if (document.getElementById('catalogo')) {
    var params = new URLSearchParams(window.location.search);
    var paramCat = params.get('cat');
    var categoriaActiva = navEnlaces.length ? navEnlaces[0].dataset.nav : '';

    if (paramCat && navEnlaces.some(function (a) { return a.dataset.nav === paramCat; })) {
      categoriaActiva = paramCat;
    }

    navEnlaces.forEach(function (a) {
      a.classList.toggle('active', a.dataset.nav === categoriaActiva);
    });

    subnavs.forEach(function (nav) {
      nav.hidden = nav.dataset.catpadre !== categoriaActiva;
    });

    /* El cuadro completo funciona como botón, salvo sobre los enlaces internos. */
    if (!modoCuadro) {
      cuadros.forEach(function (cuadro) {
        var abrir = function () {
          if (cuadro.dataset.href) window.location.href = cuadro.dataset.href;
        };
        cuadro.addEventListener('click', function (ev) {
          if (ev.target.closest && ev.target.closest('a')) return;
          abrir();
        });
        cuadro.addEventListener('keydown', function (ev) {
          if (ev.key === 'Enter' || ev.key === ' ') {
            ev.preventDefault();
            abrir();
          }
        });
      });
    }

    if (buscador) {
      buscador.addEventListener('input', function () {
        var q = buscador.value.toLowerCase().trim();
        var raiz = document.getElementById('grid') || document;
        raiz.querySelectorAll('.card').forEach(function (card) {
          card.style.display = (q === '' || card.dataset.name.indexOf(q) !== -1) ? '' : 'none';
        });
      });
    }
  }

  /* ============================================================
     FICHA DE PRODUCTO (elegir color y talla)
     ============================================================ */
  var swatches = document.querySelectorAll('.swatch');
  var sizeBtns = document.querySelectorAll('.size-btn');
  var mainImg  = document.getElementById('main-img');
  var addBtn   = document.getElementById('add-to-cart');
  var defaultImg = mainImg ? mainImg.getAttribute('src') : '';

  function elegirColor(sw) {
    if (!sw) return;
    swatches.forEach(function (x) { x.classList.remove('active'); });
    sw.classList.add('active');

    var label = document.getElementById('color-name');
    if (label) label.textContent = sw.dataset.nombre;

    var img = sw.dataset.img;
    var usar = img ? img : defaultImg;
    if (mainImg) mainImg.src = usar;
    if (addBtn)  addBtn.dataset.img = usar;
  }

  swatches.forEach(function (s) {
    s.addEventListener('click', function () { elegirColor(s); });
  });

  if (swatches.length) {
    elegirColor(document.querySelector('.swatch.active') || swatches[0]);
  }

  sizeBtns.forEach(function (b) {
    b.addEventListener('click', function () {
      sizeBtns.forEach(function (x) { x.classList.remove('active'); });
      b.classList.add('active');
    });
  });
})();
