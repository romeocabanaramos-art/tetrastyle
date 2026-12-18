<?php
/** Administrar los cuadros (subcategorías) de Mujer, Hombre y Niños. */
require __DIR__ . '/auth.php';
require_once __DIR__ . '/../conexion.php';

if (!$EMPLEADO['es_admin']) {
    negar_acceso('Sin acceso');
}

$tituloPagina = 'Cuadros de la tienda';
$mensaje = '';
$error   = '';

/* Accesorios se excluye a propósito: no se toca. */
$categorias = $pdo->query(
    "SELECT id, nombre FROM categorias WHERE nombre <> 'Accesorios' ORDER BY id"
)->fetchAll(PDO::FETCH_ASSOC);
$idsPermitidos = array_map('intval', array_column($categorias, 'id'));
$nombrePorId   = array_column($categorias, 'nombre', 'id');

function texto_valido($texto, $max)
{
    $n = function_exists('mb_strlen') ? mb_strlen($texto, 'UTF-8') : strlen($texto);
    return $texto !== '' && $n <= $max;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $catId  = (int)($_POST['categoria_id'] ?? 0);
    $panoramaValido = in_array($catId, $idsPermitidos, true);

    if ($accion === 'agregar') {
        $nombre = trim($_POST['nombre'] ?? '');
        $orden  = (int)($_POST['orden'] ?? 0);

        if (!$panoramaValido) {
            $error = 'Categoría no válida.';
        } elseif (!texto_valido($nombre, 60)) {
            $error = 'Escribe un nombre de hasta 60 caracteres.';
        } else {
            $st = $pdo->prepare(
                'SELECT COUNT(*) FROM subcategorias WHERE categoria_id = ? AND nombre = ?'
            );
            $st->execute([$catId, $nombre]);
            if ((int)$st->fetchColumn() > 0) {
                $error = 'Ese cuadro ya existe en esta categoría.';
            } else {
                $ins = $pdo->prepare(
                    'INSERT INTO subcategorias (categoria_id, nombre, orden) VALUES (?, ?, ?)'
                );
                $ins->execute([$catId, $nombre, $orden]);
                $mensaje = 'Cuadro “' . $nombre . '” agregado a ' . $nombrePorId[$catId] . '.';
            }
        }
    } elseif ($accion === 'editar') {
        $id     = (int)($_POST['id'] ?? 0);
        $nombre = trim($_POST['nombre'] ?? '');
        $orden  = (int)($_POST['orden'] ?? 0);

        $st = $pdo->prepare('SELECT categoria_id FROM subcategorias WHERE id = ?');
        $st->execute([$id]);
        $nuevaCat = (int)$st->fetchColumn();

        if ($nuevaCat === 0 || !in_array($nuevaCat, $idsPermitidos, true)) {
            $error = 'Cuadro no válido.';
        } elseif (!texto_valido($nombre, 60)) {
            $error = 'Escribe un nombre de hasta 60 caracteres.';
        } else {
            $st = $pdo->prepare(
                'SELECT COUNT(*) FROM subcategorias
                 WHERE categoria_id = ? AND nombre = ? AND id <> ?'
            );
            $st->execute([$nuevaCat, $nombre, $id]);
            if ((int)$st->fetchColumn() > 0) {
                $error = 'Ya existe otro cuadro con ese nombre en esta categoría.';
            } else {
                $upd = $pdo->prepare(
                    'UPDATE subcategorias SET nombre = ?, orden = ? WHERE id = ?'
                );
                $upd->execute([$nombre, $orden, $id]);
                $mensaje = 'Cuadro actualizado a “' . $nombre . '”.';
            }
        }
    } elseif ($accion === 'eliminar') {
        $id = (int)($_POST['id'] ?? 0);
        $st = $pdo->prepare('SELECT categoria_id FROM subcategorias WHERE id = ?');
        $st->execute([$id]);
        $pertenece = (int)$st->fetchColumn();

        if ($pertenece === 0 || !in_array($pertenece, $idsPermitidos, true)) {
            $error = 'Cuadro no válido.';
        } else {
            $st = $pdo->prepare('SELECT COUNT(*) FROM productos WHERE subcategoria_id = ?');
            $st->execute([$id]);
            if ((int)$st->fetchColumn() > 0) {
                $error = 'No se puede eliminar: ese cuadro todavía tiene productos.';
            } else {
                $del = $pdo->prepare('DELETE FROM subcategorias WHERE id = ?');
                $del->execute([$id]);
                $mensaje = 'Cuadro eliminado.';
            }
        }
    }
}

/* Volver a leer después de cualquier cambio */
$subs = [];
if ($idsPermitidos) {
    $in = implode(',', array_fill(0, count($idsPermitidos), '?'));
    $st = $pdo->prepare(
        "SELECT id, categoria_id, nombre, orden FROM subcategorias
         WHERE categoria_id IN ($in) ORDER BY categoria_id, orden, id"
    );
    $st->execute($idsPermitidos);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $s) {
        $subs[(int)$s['categoria_id']][] = $s;
    }
}

require __DIR__ . '/_header.php';
?>
<main class="section">
  <nav class="breadcrumb no-print"><a href="index.php">Panel</a><span>/</span><span>Cuadros de la tienda</span></nav>

  <h1 class="page-title">Cuadros de la tienda</h1>
  <p class="panel-note">Aquí editas los nombres y agregas más cuadros en Mujer, Hombre y Niños. Accesorios no se modifica.</p>

  <?php if ($mensaje !== ''): ?>
    <div class="admin-ok">✅ <?= e($mensaje) ?></div>
  <?php endif; ?>
  <?php if ($error !== ''): ?>
    <div class="admin-err">⚠️ <?= e($error) ?></div>
  <?php endif; ?>

  <?php foreach ($categorias as $cat): ?>
    <?php $catId = (int)$cat['id']; ?>
    <section class="panel-card" style="margin-bottom:22px;">
      <h2><?= e($cat['nombre']) ?></h2>
      <p class="panel-note">Los cuadros aparecen en este orden en la tienda.</p>

      <form method="post">
        <input type="hidden" name="accion" value="editar">
        <div class="tabla-responsive">
          <table class="tabla">
            <thead>
              <tr><th>Nombre del cuadro</th><th>Orden</th><th>Productos</th><th>Guardar</th><th>Quitar</th></tr>
            </thead>
            <tbody>
              <?php foreach ($subs[$catId] ?? [] as $s): ?>
                <?php
                  $st = $pdo->prepare('SELECT COUNT(*) FROM productos WHERE subcategoria_id = ?');
                  $st->execute([(int)$s['id']]);
                  $total = (int)$st->fetchColumn();
                ?>
                <tr>
                  <td>
                    <input class="item-input" type="text" name="nombre" required maxlength="60"
                           value="<?= e($s['nombre']) ?>">
                  </td>
                  <td style="width:90px;">
                    <input class="item-input" type="number" name="orden" min="0" max="99"
                           value="<?= (int)$s['orden'] ?>">
                  </td>
                  <td><?= $total ?></td>
                  <td>
                    <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                    <input type="hidden" name="categoria_id" value="<?= $catId ?>">
                    <button class="btn" type="submit">Guardar</button>
                  </td>
                  <td>
                    <button class="btn-del" type="submit" form="del-<?= (int)$s['id'] ?>"
                            onclick="return confirm('¿Quitar este cuadro? Solo se puede si no tiene productos.');">
                      Quitar
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </form>

      <?php foreach ($subs[$catId] ?? [] as $s): ?>
        <form id="del-<?= (int)$s['id'] ?>" method="post" style="display:none;">
          <input type="hidden" name="accion" value="eliminar">
          <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
          <input type="hidden" name="categoria_id" value="<?= $catId ?>">
        </form>
      <?php endforeach; ?>

      <h3>Agregar otro cuadro</h3>
      <form method="post">
        <input type="hidden" name="accion" value="agregar">
        <input type="hidden" name="categoria_id" value="<?= $catId ?>">
        <div class="field-row">
          <div class="field">
            <label>Nombre del cuadro</label>
            <input class="item-input" type="text" name="nombre" required maxlength="60"
                   placeholder="Ej: Chaquetas">
          </div>
          <div class="field">
            <label>Orden</label>
            <input class="item-input" type="number" name="orden" min="0" max="99" value="9">
          </div>
        </div>
        <div class="admin-actions">
          <button class="btn" type="submit">+ Agregar cuadro</button>
        </div>
      </form>
    </section>
  <?php endforeach; ?>

  <div class="admin-actions">
    <a class="btn btn-ghost" href="../index.php#catalogo">Ver la tienda</a>
    <a class="btn btn-ghost" href="index.php">Volver al panel</a>
  </div>
</main>

<?php require __DIR__ . '/_footer.php'; ?>
