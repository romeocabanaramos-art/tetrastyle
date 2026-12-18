<?php
/**
 * Panel simple para agregar productos sin tocar código ni SQL.
 * Se abre con: http://localhost/tienda/admin/agregar.php
 */
require __DIR__ . '/auth.php';
require_once __DIR__ . '/../conexion.php';

if (!$EMPLEADO['es_admin'] && !$EMPLEADO['puede_agregar_productos']) {
    negar_acceso('Sin acceso');
}

$tituloPagina = 'Agregar producto';

$categorias = $pdo->query("SELECT id, nombre FROM categorias ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
$subcategorias = $pdo->query(
    "SELECT s.id, s.nombre, s.categoria_id FROM subcategorias s ORDER BY s.categoria_id, s.orden, s.nombre"
)->fetchAll(PDO::FETCH_ASSOC);
$catInicial = (int)($_GET['cat'] ?? 0);   // viene de los atajos del panel

/* Fotos que ya existen en la carpeta (para el autocompletado) */
$imgDir = __DIR__ . '/../assets/img';
$fotos = [];
foreach (scandir($imgDir) as $f) {
    if (preg_match('/\.(jpg|jpeg|png|webp|avif)$/i', $f)) $fotos[] = $f;
}
sort($fotos, SORT_STRING | SORT_FLAG_CASE);

$mensaje = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre      = trim($_POST['nombre'] ?? '');
    $categoria   = (int)($_POST['categoria_id'] ?? 0);
    $precio      = (float)($_POST['precio'] ?? 0);
    $antesRaw    = trim($_POST['precio_antes'] ?? '');
    $precioAntes = $antesRaw !== '' ? (float)$antesRaw : null;
    $imgTexto    = trim($_POST['img'] ?? '');

    if ($nombre === '') {
        $error = 'Escribe el nombre del producto.';
    } elseif ($categoria < 1) {
        $error = 'Elige una categoría.';
    } elseif ($precio <= 0) {
        $error = 'El precio debe ser mayor que 0.';
    } else {
        /* --- La subcategoría debe pertenecer a la categoría elegida --- */
        $subcategoria = (int)($_POST['subcategoria_id'] ?? 0);
        if ($subcategoria > 0) {
            $stSub = $pdo->prepare("SELECT id FROM subcategorias WHERE id = ? AND categoria_id = ?");
            $stSub->execute([$subcategoria, $categoria]);
            if (!$stSub->fetchColumn()) {
                $error = 'La subcategoría no corresponde a la categoría elegida.';
            }
        }

        /* --- Subida de foto (opcional) --- */
        if (!empty($_FILES['foto']['name']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
            $permitidas = ['jpg', 'jpeg', 'png', 'webp', 'avif'];

            if (!in_array($ext, $permitidas, true)) {
                $error = 'Formato no permitido. Usa jpg, png, webp o avif.';
            } else {
                $base = pathinfo($_FILES['foto']['name'], PATHINFO_FILENAME);
                $base = strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '_', $base));
                if ($base === '') $base = 'foto';

                $nombreArchivo = $base . '.' . $ext;
                $destino = $imgDir . '/' . $nombreArchivo;
                $n = 2;
                while (file_exists($destino)) {
                    $nombreArchivo = $base . '_' . $n . '.' . $ext;
                    $destino = $imgDir . '/' . $nombreArchivo;
                    $n++;
                }

                if (move_uploaded_file($_FILES['foto']['tmp_name'], $destino)) {
                    $imgTexto = 'assets/img/' . $nombreArchivo;
                } else {
                    $error = 'No se pudo guardar la foto. Revisa permisos de la carpeta.';
                }
            }
        }

        if ($error === '' && $imgTexto === '') {
            $error = 'Elige una foto (súbela o selecciona una existente).';
        }

        if ($error === '' && !file_exists(__DIR__ . '/../' . $imgTexto)) {
            $error = 'No encontré la foto: ' . $imgTexto;
        }

        if ($error === '') {
            try {
                $pdo->beginTransaction();

                $st = $pdo->prepare(
                    "INSERT INTO productos (nombre, categoria_id, subcategoria_id, precio, precio_antes, img, activo)
                     VALUES (?, ?, ?, ?, ?, ?, 1)"
                );
                $st->execute([$nombre, $categoria, $subcategoria > 0 ? $subcategoria : null, $precio, $precioAntes, $imgTexto]);
                $idNuevo = (int)$pdo->lastInsertId();

                /* --- Tallas: separadas por comas --- */
                $tallasRaw = trim($_POST['tallas'] ?? '');
                if ($tallasRaw !== '') {
                    $stt = $pdo->prepare("INSERT INTO tallas (producto_id, talla) VALUES (?, ?)");
                    foreach (explode(',', $tallasRaw) as $t) {
                        $t = trim($t);
                        if ($t !== '') $stt->execute([$idNuevo, mb_substr($t, 0, 10)]);
                    }
                }

                $pdo->commit();
                $mensaje = "Producto agregado correctamente (ID {$idNuevo}).";
            } catch (Exception $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = 'Error al guardar: ' . $ex->getMessage();
            }
        }
    }
}
?>
<?php require __DIR__ . '/_header.php'; ?>

<main class="section">
  <nav class="breadcrumb no-print"><a href="index.php">Panel</a><span>/</span><span>Agregar producto</span></nav>

  <div class="admin-box">
    <h1 class="page-title">Agregar producto</h1>
    <p class="ayuda">Llena el formulario y el producto aparece en la tienda al instante. No hay que editar archivos.</p>

    <?php if ($mensaje !== ''): ?>
      <div class="admin-ok">
        ✅ <?= e($mensaje) ?>
        <a href="../index.php#catalogo" style="text-decoration:underline;">Ver en la tienda</a>
      </div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
      <div class="admin-err">⚠️ <?= e($error) ?></div>
    <?php endif; ?>

    <form class="admin-card checkout-form" method="post" enctype="multipart/form-data">

      <h3>1 · Datos del producto</h3>
      <div class="field">
        <label for="nombre">Nombre</label>
        <input id="nombre" name="nombre" required maxlength="120"
               placeholder="Ej: Camiseta de lino" value="<?= e($_POST['nombre'] ?? '') ?>">
      </div>
      <div class="field-row">
        <div class="field">
          <label for="categoria_id">Categoría</label>
          <select id="categoria_id" name="categoria_id" class="field-input">
            <?php foreach ($categorias as $c): ?>
              <option value="<?= (int)$c['id'] ?>" <?= ((int)($_POST['categoria_id'] ?? $catInicial) === (int)$c['id']) ? 'selected' : '' ?>>
                <?= e($c['nombre']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="precio">Precio (S/)</label>
          <input id="precio" name="precio" type="number" step="0.01" min="0.01" required
                 placeholder="39.90" value="<?= e($_POST['precio'] ?? '') ?>">
        </div>
      </div>
      <div class="field">
        <label for="subcategoria_id">Subcategoría (según la categoría elegida)</label>
        <select id="subcategoria_id" name="subcategoria_id" class="field-input">
          <option value="">Sin subcategoría</option>
          <?php foreach ($subcategorias as $s): ?>
            <option value="<?= (int)$s['id'] ?>" data-cat="<?= (int)$s['categoria_id'] ?>"
              <?= ((int)($_POST['subcategoria_id'] ?? 0) === (int)$s['id']) ? 'selected' : '' ?>>
              <?= e($s['nombre']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <p class="ayuda">Ejemplo: en Mujer puedes elegir Camisetas y overside, Baggys o Vestidos.</p>
      </div>
      <div class="field">
        <label for="precio_antes">Precio anterior (solo si está rebajado)</label>
        <input id="precio_antes" name="precio_antes" type="number" step="0.01" min="0"
               placeholder="Dejar vacío si no está rebajado" value="<?= e($_POST['precio_antes'] ?? '') ?>">
      </div>

      <h3>2 · Foto del producto</h3>
      <div class="field">
        <label for="foto">Subir foto nueva (opcional)</label>
        <input id="foto" name="foto" type="file" accept=".jpg,.jpeg,.png,.webp,.avif"
               style="color:var(--text); font-size:13px;">
      </div>
      <div class="field">
        <label for="img">O elegir una foto que ya esté en la carpeta</label>
        <input id="img" name="img" list="lista-fotos" autocomplete="off"
               placeholder="assets/img/nombre.webp" value="<?= e($_POST['img'] ?? '') ?>">
        <datalist id="lista-fotos">
          <?php foreach ($fotos as $f): ?>
            <option value="assets/img/<?= e($f) ?>"></option>
          <?php endforeach; ?>
        </datalist>
      </div>
      <p class="ayuda">Si subes una foto nueva, se guarda sola en <code>assets/img</code> y se usa automáticamente.</p>

      <h3>3 · Tallas (opcional)</h3>
      <div class="field">
        <label for="tallas">Escribe las tallas separadas por comas</label>
        <input id="tallas" name="tallas" placeholder="S, M, L, XL  (o: Única)"
               value="<?= e($_POST['tallas'] ?? '') ?>">
      </div>

      <div class="admin-actions">
        <button class="btn" type="submit">Agregar producto</button>
        <a class="btn btn-ghost" href="../index.php#catalogo">Cancelar</a>
      </div>
    </form>
  </div>
</main>

<script>
(function () {
  var cat = document.getElementById('categoria_id');
  var sub = document.getElementById('subcategoria_id');
  if (!cat || !sub) return;
  function filtrar() {
    Array.prototype.slice.call(sub.options).forEach(function (op, i) {
      if (i === 0) return;
      var ocultar = op.dataset.cat !== cat.value;
      op.hidden = ocultar;
      op.disabled = ocultar;
      if (ocultar && op.selected) sub.value = '';
    });
  }
  cat.addEventListener('change', filtrar);
  filtrar();
})();
</script>

<?php require __DIR__ . '/_footer.php'; ?>
