<?php
/**
 * Ficha de producto · estilo H&M
 * ------------------------------------------------------------------
 * Se abre con:  producto.php?id=1
 * Lee el producto (y sus colores/tallas) de la base de datos.
 */

require __DIR__ . '/conexion.php';

function money($v) { return 'S/ ' . number_format((float)$v, 2); }
function e($v)     { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

/* ---------- Producto ---------- */
$stmt = $pdo->prepare(
    "SELECT p.id, p.nombre, p.precio, p.precio_antes, p.img,
            c.nombre AS genero, c.id AS categoria_id
     FROM productos p
     JOIN categorias c ON c.id = p.categoria_id
     WHERE p.id = ? AND p.activo = 1"
);
$stmt->execute([$id]);
$p = $stmt->fetch();

$noEncontrado = false;

if (!$p) {
    http_response_code(404);
    $noEncontrado = true;
} else {
    /* ---------- Colores (cada uno puede tener su propia foto) ---------- */
    $st = $pdo->prepare("SELECT nombre, hex, img FROM colores WHERE producto_id = ? ORDER BY id");
    $st->execute([$id]);
    $colores = $st->fetchAll();

    /* ---------- Tallas ---------- */
    $st = $pdo->prepare("SELECT talla FROM tallas WHERE producto_id = ? ORDER BY id");
    $st->execute([$id]);
    $tallas = $st->fetchAll(PDO::FETCH_COLUMN);

    /* ---------- Relacionados (misma categoría) ---------- */
    $st = $pdo->prepare(
        "SELECT id, nombre, precio, precio_antes, img
         FROM productos
         WHERE categoria_id = ? AND id <> ? AND activo = 1
         ORDER BY RAND() LIMIT 4"
    );
    $st->execute([$p['categoria_id'], $id]);
    $relacionados = $st->fetchAll();
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $noEncontrado ? 'Producto no encontrado' : e($p['nombre']) ?> · Tienda</title>
<link rel="stylesheet" href="assets/hm.css?v=<?= @filemtime(__DIR__ . '/assets/hm.css') ?>">
</head>
<body>

<div class="topbar">Envío gratis en compras desde S/ 99 · Devoluciones en 30 días</div>

<header class="header">
  <div class="header-inner">
    <a class="logo" href="index.php">TetraStyle</a>
    <nav class="nav">
      <?php foreach (['Todas','Mujer','Hombre','Niños','Accesorios'] as $n): ?>
        <a href="index.php?cat=<?= urlencode($n) ?>#catalogo" data-nav="<?= e($n) ?>"><?= e($n) ?></a>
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

<?php if ($noEncontrado): ?>

  <main class="section" style="padding:80px 20px;text-align:center;">
    <h1 style="text-transform:uppercase;letter-spacing:1px;">Producto no encontrado</h1>
    <p style="color:#9b9b9b;">La prenda que buscas no existe o ya no está disponible.</p>
    <a class="btn" href="index.php">Volver al catálogo</a>
  </main>

<?php else: ?>

  <main class="section">
    <nav class="breadcrumb">
      <a href="index.php">Inicio</a>
      <span>/</span>
      <a href="index.php#catalogo"><?= e($p['genero']) ?></a>
      <span>/</span>
      <span><?= e($p['nombre']) ?></span>
    </nav>

    <div class="product">
      <div class="gallery">
        <img id="main-img" src="<?= e($p['img']) ?>" alt="<?= e($p['nombre']) ?>">
      </div>

      <div class="details">
        <div class="gender"><?= e($p['genero']) ?></div>
        <h1><?= e($p['nombre']) ?></h1>

        <div class="price">
          <?php if ($p['precio_antes']): ?>
            <span class="old"><?= money($p['precio_antes']) ?></span>
            <span class="sale"><?= money($p['precio']) ?></span>
            <span class="tag">Rebajado</span>
          <?php else: ?>
            <span><?= money($p['precio']) ?></span>
          <?php endif; ?>
        </div>

        <?php if ($colores): ?>
          <div class="opt">
            <div class="opt-title">Color: <span id="color-name"><?= e($colores[0]['nombre']) ?></span></div>
            <div class="swatches">
              <?php foreach ($colores as $i => $col): ?>
                <button class="swatch <?= $i === 0 ? 'active' : '' ?>"
                        style="background:<?= e($col['hex']) ?>"
                        data-nombre="<?= e($col['nombre']) ?>"
                        data-img="<?= e($col['img']) ?>"
                        title="<?= e($col['nombre']) ?>"></button>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <?php if ($tallas): ?>
          <div class="opt">
            <div class="opt-title">Talla:</div>
            <div class="sizes-selector">
              <?php foreach ($tallas as $t): ?>
                <button class="size-btn"><?= e($t) ?></button>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <button class="btn add-btn" id="add-to-cart"
                data-id="<?= (int)$p['id'] ?>"
                data-nombre="<?= e($p['nombre']) ?>"
                data-precio="<?= e($p['precio']) ?>"
                data-img="<?= e($p['img']) ?>">Añadir a la cesta</button>
        <p class="cart-msg" id="cart-msg"></p>

        <div class="info-box">
          <details open>
            <summary>Envío y devoluciones</summary>
            <p>Envío gratis en compras desde S/ 99. Devoluciones dentro de 30 días.</p>
          </details>
          <details>
            <summary>Guía de tallas</summary>
            <p>Consulta la tabla de tallas para encontrar tu medida ideal.</p>
          </details>
        </div>
      </div>
    </div>

    <?php if ($relacionados): ?>
      <section class="related">
        <h2>También te puede gustar</h2>
        <div class="grid">
          <?php foreach ($relacionados as $r): ?>
            <a class="card" href="producto.php?id=<?= (int)$r['id'] ?>">
              <div class="photo">
                <img src="<?= e($r['img']) ?>" alt="<?= e($r['nombre']) ?>" loading="lazy">
                <?php if ($r['precio_antes']): ?><span class="tag">Rebajado</span><?php endif; ?>
              </div>
              <div class="info">
                <div class="name"><?= e($r['nombre']) ?></div>
                <div class="price">
                  <?php if ($r['precio_antes']): ?><span class="old"><?= money($r['precio_antes']) ?></span><?php endif; ?>
                  <span class="<?= $r['precio_antes'] ? 'sale' : '' ?>"><?= money($r['precio']) ?></span>
                </div>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>
  </main>

<?php endif; ?>

<footer class="footer">
  <div class="footer-inner">
    <div><h4>Tienda</h4><ul><li>Mujer</li><li>Hombre</li><li>Niños</li><li>Accesorios</li></ul></div>
    <div><h4>Ayuda</h4><ul><li>Envíos</li><li>Devoluciones</li><li>Guía de tallas</li><li>Contacto</li></ul></div>
    <div><h4>Sobre nosotros</h4><ul><li>Nuestras tiendas</li><li>Trabaja con nosotros</li><li>Sostenibilidad</li></ul></div>
    <div><h4>Legal</h4><ul><li>Términos y condiciones</li><li>Privacidad</li><li>Cookies</li></ul></div>
  </div>
  <div class="footer-bottom">Demo · Diseño de ejemplo inspirado en tiendas de moda. Sin relación con marcas reales.</div>
</footer>

<!-- Panel "Producto agregado" (estilo Falabella) -->
<div class="cart-panel" id="cart-panel">
  <div class="cp-head">✓ Producto agregado a tu carro</div>
  <div class="cp-body">
    <div class="cp-img-wrap"><img class="cp-img" src="" alt=""></div>
    <div class="cp-info">
      <div class="cp-txt"></div>
      <div class="cp-cant"></div>
    </div>
  </div>
  <div class="cp-actions">
    <button type="button" class="btn btn-ghost" id="cp-seguir">Seguir comprando</button>
    <a class="btn" href="carrito.php">Ir al carro</a>
  </div>
</div>

<script src="assets/hm.js?v=<?= @filemtime(__DIR__ . '/assets/hm.js') ?>"></script>
<script src="assets/carrito.js?v=<?= @filemtime(__DIR__ . '/assets/carrito.js') ?>"></script>
</body>
</html>
