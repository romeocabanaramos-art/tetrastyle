<?php
/**
 * Catálogo · Sin pestaña "Todas".
 * Mujer, Hombre y Niños se muestran en cuatro cuadros.
 * Al presionar un cuadro se abre un listado de esa prenda y similares.
 * Accesorios se deja con la cuadrícula sencilla.
 */

require __DIR__ . '/conexion.php';

function money($v) { return 'S/ ' . number_format((float)$v, 2); }
function e($v)     { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

/** Quitar acentos y pasar a minúsculas para comparar nombres. */
function normaliza($texto)
{
    $texto = mb_strtolower((string)$texto, 'UTF-8');
    return str_replace(
        ['á', 'é', 'í', 'ó', 'ú', 'ñ'],
        ['a', 'e', 'i', 'o', 'u', 'n'],
        $texto
    );
}

/** Palabras del cuadro + sinónimos de las prendas ya conocidas. */
function palabrasCuadro($nombre)
{
    $n = normaliza($nombre);
    $mapa = [
        'camisas'            => ['camisa', 'camiseta', 'polo', 'blusa', 'top', 'overside'],
        'pantalones y jeans' => ['pantalon', 'pantalones', 'jean', 'jeans', 'baggy', 'vaquero', 'short'],
        'zapatillas'         => ['zapatilla', 'zapatillas', 'asics', 'sneaker', 'tenis'],
        'vestidos'           => ['vestido', 'vestidos', 'midi', 'dress'],
    ];
    if (isset($mapa[$n])) {
        return $mapa[$n];
    }

    /* Para cuadros nuevos creados desde el admin: se usa el propio nombre. */
    $palabras = preg_split('/[^a-z0-9]+/', $n, -1, PREG_SPLIT_NO_EMPTY);
    $salida = [];
    foreach ($palabras as $w) {
        if (in_array($w, ['y', 'de', 'del', 'la', 'el', 'los', 'las'], true)) continue;
        $salida[] = $w;
        if (substr($w, -1) === 's') $salida[] = substr($w, 0, -1);
    }
    return $salida;
}

/** ¿El producto coincide con el cuadro por nombre o es "parecido"? */
function esParecido($nombreProducto, $nombreCuadro)
{
    $prod = normaliza($nombreProducto);
    foreach (palabrasCuadro($nombreCuadro) as $palabra) {
        if ($palabra !== '' && strpos($prod, $palabra) !== false) {
            return true;
        }
    }
    return false;
}

/* ---------- Categorías (sin "Todas") ---------- */
$categoriasBD = $pdo->query("SELECT id, nombre FROM categorias ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
$nombrePorCat = array_column($categoriasBD, 'nombre', 'id');
$categorias   = array_column($categoriasBD, 'nombre');

$catInicial = isset($_GET['cat']) && in_array($_GET['cat'], $categorias, true)
    ? $_GET['cat']
    : ($categorias[0] ?? '');
$subInicial = isset($_GET['sub']) ? (string)$_GET['sub'] : '';
$modoCuadro = isset($_GET['cuadro']) && $subInicial !== '' && $catInicial !== 'Accesorios';

$catIdActivo = null;
foreach ($categoriasBD as $c) {
    if ($c['nombre'] === $catInicial) {
        $catIdActivo = (int)$c['id'];
        break;
    }
}

/* ---------- Cuadros (subcategorías), sin Accesorios ---------- */
$subsPorCat = [];
foreach ($pdo->query("SELECT id, categoria_id, nombre FROM subcategorias ORDER BY categoria_id, orden, nombre") as $s) {
    if (($nombrePorCat[(int)$s['categoria_id']] ?? '') === 'Accesorios') continue;
    $subsPorCat[(int)$s['categoria_id']][] = [
        'id'     => (int)$s['id'],
        'nombre' => $s['nombre'],
    ];
}

/* ---------- Productos ---------- */
$filas = $pdo->query(
    "SELECT p.id, p.nombre, c.nombre AS genero, s.nombre AS sub, p.precio, p.precio_antes, p.img
     FROM productos p
     JOIN categorias c ON c.id = p.categoria_id
     LEFT JOIN subcategorias s ON s.id = p.subcategoria_id
     WHERE p.activo = 1
     ORDER BY p.id"
)->fetchAll();

$stmtColores = $pdo->prepare("SELECT nombre, hex FROM colores WHERE producto_id = ? ORDER BY id");
$stmtTallas  = $pdo->prepare("SELECT talla FROM tallas  WHERE producto_id = ? ORDER BY id");

$productos = [];
foreach ($filas as $f) {
    $stmtColores->execute([$f['id']]);
    $colores = array_map(fn($c) => [$c['nombre'], $c['hex']], $stmtColores->fetchAll());

    $stmtTallas->execute([$f['id']]);
    $tallas = $stmtTallas->fetchAll(PDO::FETCH_COLUMN);

    $p = [
        'id'      => (int)$f['id'],
        'nombre'  => $f['nombre'],
        'genero'  => $f['genero'],
        'sub'     => $f['sub'] ?? '',
        'precio'  => (float)$f['precio'],
        'antes'   => $f['precio_antes'] !== null ? (float)$f['precio_antes'] : null,
        'colores' => $colores,
        'tallas'  => $tallas,
        'img'     => $f['img'],
    ];
    $productos[] = $p;
}

/* Resultados del cuadro: asignados a él + parecidos por nombre. */
$resultados = [];
if ($modoCuadro) {
    foreach ($productos as $p) {
        if ($p['genero'] !== $catInicial) continue;
        if ($p['sub'] === $subInicial || esParecido($p['nombre'], $subInicial)) {
            $resultados[] = $p;
        }
    }
}

/** Tarjeta reusable. */
function tarjetaProducto($p)
{
    ?>
    <article class="card"
             data-cat="<?= e($p['genero']) ?>"
             data-sub="<?= e($p['sub']) ?>"
             data-name="<?= e(mb_strtolower($p['nombre'])) ?>">
      <a class="card-link" href="producto.php?id=<?= (int)$p['id'] ?>">
        <div class="photo">
          <img src="<?= e($p['img']) ?>" alt="<?= e($p['nombre']) ?>" loading="lazy">
          <?php if ($p['antes']): ?><span class="tag">Rebajado</span><?php endif; ?>
        </div>
        <div class="info">
          <div class="name"><?= e($p['nombre']) ?></div>
          <div class="price">
            <?php if ($p['antes']): ?><span class="old"><?= money($p['antes']) ?></span><?php endif; ?>
            <span class="<?= $p['antes'] ? 'sale' : '' ?>"><?= money($p['precio']) ?></span>
          </div>
          <div class="dots">
            <?php foreach ($p['colores'] as $col): ?>
              <span class="dot" style="background:<?= e($col[1]) ?>" title="<?= e($col[0]) ?>"></span>
            <?php endforeach; ?>
          </div>
          <div class="sizes">Tallas: <?= e(implode(' · ', $p['tallas'])) ?></div>
        </div>
      </a>
    </article>
    <?php
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tienda · Novedades</title>
<link rel="stylesheet" href="assets/hm.css?v=<?= @filemtime(__DIR__ . '/assets/hm.css') ?>">
</head>
<body data-modo="<?= $modoCuadro ? 'cuadro' : 'catalogo' ?>">

<div class="topbar">Envío gratis en compras desde S/ 99 · Devoluciones en 30 días</div>

<header class="header">
  <div class="header-inner">
    <div class="logo">TetraStyle</div>
    <nav class="nav">
      <?php foreach ($categorias as $n): ?>
        <a href="index.php?cat=<?= urlencode($n) ?>#catalogo"
           class="<?= $n === $catInicial ? 'active' : '' ?>"
           data-nav="<?= e($n) ?>"><?= e($n) ?></a>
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

<?php if (!$modoCuadro): ?>
  <?php foreach ($subsPorCat as $catId => $subs): ?>
    <?php $nombreCat = $nombrePorCat[$catId] ?? ''; ?>
    <nav class="subnav" data-catpadre="<?= e($nombreCat) ?>" <?= $catInicial === $nombreCat ? '' : 'hidden' ?>>
      <div class="subnav-inner">
        <span class="subnav-label"><?= e($nombreCat) ?></span>
        <a href="index.php?cat=<?= urlencode($nombreCat) ?>#catalogo" data-sub="">Todo <?= e($nombreCat) ?></a>
        <?php foreach ($subs as $s): ?>
          <a href="index.php?cat=<?= urlencode($nombreCat) ?>&sub=<?= urlencode($s['nombre']) ?>&cuadro=1#catalogo"
             data-sub="<?= e($s['nombre']) ?>"><?= e($s['nombre']) ?></a>
        <?php endforeach; ?>
      </div>
    </nav>
  <?php endforeach; ?>
<?php endif; ?>

<section class="hero">
  <div class="hero-box">
    <h1>TetraStyle</h1>
    <p>Prendas para mujer, hombre y niños · Tallas y colores disponibles</p>
  </div>
</section>

<main class="section" id="catalogo">
  <?php if ($modoCuadro): ?>
    <nav class="breadcrumb no-print">
      <a href="../index.php">Tienda</a><span>/</span>
      <a href="index.php?cat=<?= urlencode($catInicial) ?>#catalogo"><?= e($catInicial) ?></a><span>/</span>
      <span><?= e($subInicial) ?></span>
    </nav>

    <h2 class="page-title"><?= e($subInicial) ?></h2>
    <p class="panel-note">
      <?= count($resultados) ?> <?= count($resultados) === 1 ? 'prenda encontrada' : 'prendas encontradas' ?>.
      Incluye las prendas de este cuadro y otras parecidas por su nombre.
    </p>

    <div class="grid" id="grid">
      <?php if (!$resultados): ?>
        <p class="vacio">No hay prendas para este cuadro todavía.</p>
      <?php else: ?>
        <?php foreach ($resultados as $p) tarjetaProducto($p); ?>
      <?php endif; ?>
    </div>

    <div class="cuadro-volver">
      <a class="btn btn-ghost" href="index.php?cat=<?= urlencode($catInicial) ?>#catalogo">← Volver a <?= e($catInicial) ?></a>
    </div>

  <?php elseif ($catInicial === 'Accesorios'): ?>
    <h2 class="page-title">Accesorios</h2>
    <div class="grid" id="grid">
      <?php foreach ($productos as $p): ?>
        <?php if ($p['genero'] === 'Accesorios') tarjetaProducto($p); ?>
      <?php endforeach; ?>
    </div>

  <?php else: ?>
    <h2 class="page-title"><?= e($catInicial) ?></h2>
    <p class="panel-note">Presiona un cuadro para ver todas sus prendas y las parecidas.</p>

    <div class="cuadros" id="grid">
      <?php $subs = $subsPorCat[(int)$catIdActivo] ?? []; ?>
      <?php foreach ($subs as $s): ?>
        <?php
          $hrefCuadro = 'index.php?cat=' . urlencode($catInicial)
                      . '&sub=' . urlencode($s['nombre']) . '&cuadro=1#catalogo';
        ?>
        <section class="cuadro" role="button" tabindex="0"
                 data-sub="<?= e($s['nombre']) ?>"
                 data-href="<?= e($hrefCuadro) ?>">
          <div class="cuadro-titulo">
            <h3><?= e($s['nombre']) ?></h3>
          </div>
          <div class="cuadro-cta">
            <a class="cuadro-ir" href="<?= e($hrefCuadro) ?>">Ver prendas →</a>
          </div>
        </section>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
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

<script src="assets/hm.js?v=<?= @filemtime(__DIR__ . '/assets/hm.js') ?>"></script>
<script src="assets/carrito.js?v=<?= @filemtime(__DIR__ . '/assets/carrito.js') ?>"></script>
</body>
</html>
