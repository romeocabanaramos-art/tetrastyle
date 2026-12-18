<?php
/**
 * Registrar una venta hecha en la tienda (solo empleados).
 * Los datos se guardan en MySQL: ventas + venta_items.
 */
require __DIR__ . '/auth.php';
require_once __DIR__ . '/../conexion.php';
require __DIR__ . '/../ventas_lib.php';

$tituloPagina = 'Registrar venta';

/* ---------- Catálogo para el formulario ---------- */
$productos = $pdo->query(
    "SELECT id, nombre, precio FROM productos WHERE activo = 1 ORDER BY nombre"
)->fetchAll(PDO::FETCH_ASSOC);

$coloresPorProducto = [];
foreach ($pdo->query("SELECT producto_id, nombre FROM colores ORDER BY nombre") as $c) {
    $coloresPorProducto[(int)$c['producto_id']][] = $c['nombre'];
}
$tallasPorProducto = [];
foreach ($pdo->query("SELECT producto_id, talla FROM tallas ORDER BY id") as $t) {
    $tallasPorProducto[(int)$t['producto_id']][] = $t['talla'];
}

$jsProductos  = [];
$idsValidos   = [];
$nombresPorId = [];
foreach ($productos as $p) {
    $id = (int)$p['id'];
    $idsValidos[$id]   = true;
    $nombresPorId[$id] = $p['nombre'];
    $jsProductos[] = [
        'id'      => $id,
        'nombre'  => $p['nombre'],
        'precio'  => (float)$p['precio'],
        'colores' => $coloresPorProducto[$id] ?? [],
        'tallas'  => $tallasPorProducto[$id] ?? [],
    ];
}
$jsonProductos = json_encode($jsProductos, JSON_UNESCAPED_UNICODE);

/* ---------- Guardar la venta ---------- */
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cliente   = trim($_POST['cliente_nombre'] ?? '');
    $dni       = mb_substr(trim($_POST['cliente_dni'] ?? ''), 0, 20);
    $telefono  = mb_substr(trim($_POST['cliente_telefono'] ?? ''), 0, 30);
    $correo    = mb_substr(trim($_POST['cliente_correo'] ?? ''), 0, 120);
    $direccion = mb_substr(trim($_POST['cliente_direccion'] ?? ''), 0, 255);

    $postItems = $_POST['item_producto'] ?? [];
    $items     = [];
    $total     = 0.0;

    if ($cliente === '') {
        $error = 'Escribe el nombre del cliente.';
    } elseif (filter_var($correo, FILTER_VALIDATE_EMAIL) === false && $correo !== '') {
        $error = 'El correo electrónico no es válido.';
    } elseif (!is_array($postItems) || count($postItems) < 1) {
        $error = 'Agrega al menos una prenda a la venta.';
    } else {
        foreach ($postItems as $i => $pidRaw) {
            $pid = (int)$pidRaw;
            if (!isset($idsValidos[$pid])) {
                $error = 'Una de las prendas seleccionadas no existe.';
                break;
            }

            $cantidad = (int)($_POST['item_cantidad'][$i] ?? 0);
            if ($cantidad < 1)   $cantidad = 1;
            if ($cantidad > 99999) $cantidad = 99999;

            $precio = (float)($_POST['item_precio'][$i] ?? 0);
            if ($precio < 0)     $precio = 0;
            if ($precio > 99999) $precio = 99999;

            $color = mb_substr(trim($_POST['item_color'][$i] ?? ''), 0, 40);
            $talla = mb_substr(trim($_POST['item_talla'][$i] ?? ''), 0, 10);

            $subtotal = round($cantidad * $precio, 2);
            $total   += $subtotal;

            $items[] = [
                'producto_id' => $pid,
                'nombre'      => $nombresPorId[$pid] ?? '',
                'color'       => $color,
                'talla'       => $talla,
                'cantidad'    => $cantidad,
                'precio'      => $precio,
                'subtotal'    => $subtotal,
            ];
        }
    }

    if ($error === '') {
        try {
            $venta = guardarVenta($pdo, [
                'canal'            => 'tienda',
                'empleado_id'      => $EMPLEADO['id'],
                'cliente_nombre'   => $cliente,
                'cliente_dni'      => $dni,
                'cliente_telefono' => $telefono,
                'cliente_correo'   => $correo,
                'cliente_direccion'=> $direccion,
                'total'            => $total,
            ], $items);

            header('Location: ver_venta.php?id=' . $venta['id']);
            exit;
        } catch (Throwable $ex) {
            $error = 'No se pudo guardar la venta: ' . $ex->getMessage();
        }
    }
}

require __DIR__ . '/_header.php';
?>

<main class="section">
  <nav class="breadcrumb no-print"><a href="index.php">Panel</a><span>/</span><span>Registrar venta</span></nav>

  <h1 class="page-title">Registrar venta</h1>
  <p class="panel-note">Elige las prendas, ingresa los datos del cliente y guarda. La venta queda en MySQL.</p>

  <?php if ($error !== ''): ?>
    <div class="login-err">⚠️ <?= e($error) ?></div>
  <?php endif; ?>

  <?php if (!$productos): ?>
    <div class="panel-card"><p class="vacio">No hay productos activos. Agrega uno desde "Agregar producto".</p></div>
  <?php else: ?>

  <form method="post" id="form-venta">
    <div class="panel-cols">

      <!-- ---------- Prendas ---------- -->
      <section class="panel-card">
        <h2>1 · Prendas vendidas</h2>
        <p class="panel-note">Puedes agregar varias prendas a la misma venta.</p>

        <div class="tabla-responsive">
          <table class="tabla" id="items-table">
            <thead>
              <tr>
                <th>Prenda</th><th>Color</th><th>Talla</th>
                <th>Cant.</th><th>Precio S/</th><th></th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td>
                  <select name="item_producto[]" class="item-sel" data-producto required>
                    <?php foreach ($productos as $p): ?>
                      <option value="<?= (int)$p['id'] ?>"><?= e($p['nombre']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td><select name="item_color[]" class="item-sel" data-color></select></td>
                <td><select name="item_talla[]" class="item-sel" data-talla></select></td>
                <td><input name="item_cantidad[]" class="item-input" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="5" value="1" required></td>
                <td><input name="item_precio[]" class="item-input" type="number" min="0" max="99999" step="0.01"
                           value="<?= e(number_format((float)$productos[0]['precio'], 2, '.', '')) ?>" required></td>
                <td><button type="button" class="btn-del" data-quitar title="Quitar prenda">✕</button></td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="panel-actions">
          <button type="button" class="btn btn-ghost" id="agregar-item">+ Agregar prenda</button>
        </div>

        <div class="resumen-venta">
          <div class="sum-row"><span>Total de la venta</span><strong id="total-venta">S/ 0.00</strong></div>
        </div>
        <p class="demo-note">Escribe la cantidad directamente en el recuadro. El precio se puede editar (por ejemplo, para aplicar un descuento).</p>
      </section>

      <!-- ---------- Cliente ---------- -->
      <section class="panel-card">
        <h2>2 · Datos del cliente</h2>
        <p class="panel-note">Solo se pide nombre. Los demás datos son opcionales.</p>

        <div class="field">
          <label for="cliente_nombre">Nombre completo *</label>
          <input id="cliente_nombre" name="cliente_nombre" required maxlength="120"
                 placeholder="Ej: María Pérez" value="<?= e($_POST['cliente_nombre'] ?? '') ?>">
        </div>
        <div class="field-row">
          <div class="field">
            <label for="cliente_dni">DNI</label>
            <input id="cliente_dni" name="cliente_dni" maxlength="20"
                   value="<?= e($_POST['cliente_dni'] ?? '') ?>">
          </div>
          <div class="field">
            <label for="cliente_telefono">Teléfono</label>
            <input id="cliente_telefono" name="cliente_telefono" maxlength="30"
                   value="<?= e($_POST['cliente_telefono'] ?? '') ?>">
          </div>
        </div>
        <div class="field">
          <label for="cliente_correo">Correo electrónico</label>
          <input id="cliente_correo" name="cliente_correo" type="email" maxlength="120"
                 value="<?= e($_POST['cliente_correo'] ?? '') ?>">
        </div>
        <div class="field">
          <label for="cliente_direccion">Dirección de envío</label>
          <input id="cliente_direccion" name="cliente_direccion" maxlength="255"
                 value="<?= e($_POST['cliente_direccion'] ?? '') ?>">
        </div>

        <div class="panel-actions">
          <button class="btn" type="submit">Guardar venta</button>
          <a class="btn btn-ghost" href="index.php">Cancelar</a>
        </div>
        <p class="demo-note">Después de guardar se genera una boleta de demostración imprimible.</p>
      </section>

    </div>
  </form>
  <?php endif; ?>
</main>

<script>
(function () {
  'use strict';

  var PRODUCTOS = <?= $jsonProductos ?>;
  var tbody = document.querySelector('#items-table tbody');
  if (!tbody || !PRODUCTOS.length) return;

  function porId(id) {
    for (var i = 0; i < PRODUCTOS.length; i++) {
      if (PRODUCTOS[i].id === Number(id)) return PRODUCTOS[i];
    }
    return PRODUCTOS[0];
  }

  function llenarSelect(sel, valores, labels, vacio) {
    sel.innerHTML = '';
    var op0 = document.createElement('option');
    op0.value = '';
    op0.textContent = vacio;
    sel.appendChild(op0);
    valores.forEach(function (valor, i) {
      var op = document.createElement('option');
      op.value = valor;
      op.textContent = labels ? labels[i] : valor;
      sel.appendChild(op);
    });
  }

  function actualizarFila(fila, idProducto) {
    var prod = porId(idProducto);
    llenarSelect(fila.querySelector('[data-color]'), prod.colores, null, 'Sin color');
    llenarSelect(fila.querySelector('[data-talla]'), prod.tallas, null, 'Sin talla');
    fila.querySelector('[name="item_precio[]"]').value = Number(prod.precio).toFixed(2);
  }

  function recalcular() {
    var total = 0;
    tbody.querySelectorAll('tr').forEach(function (fila) {
      var cant = Number(fila.querySelector('[name="item_cantidad[]"]').value) || 0;
      var pre  = Number(fila.querySelector('[name="item_precio[]"]').value) || 0;
      total += cant * pre;
    });
    document.getElementById('total-venta').textContent = 'S/ ' + total.toFixed(2);
  }

  function escuchar(fila) {
    fila.querySelector('[data-producto]').addEventListener('change', function () {
      actualizarFila(fila, this.value);
      recalcular();
    });
    fila.querySelectorAll('input').forEach(function (inp) {
      inp.addEventListener('input', recalcular);
    });
    fila.querySelector('[data-quitar]').addEventListener('click', function () {
      if (tbody.querySelectorAll('tr').length > 1) {
        fila.remove();
        recalcular();
      }
    });
  }

  /* Inicializar la primera fila */
  var primera = tbody.querySelector('tr');
  if (primera) {
    actualizarFila(primera, primera.querySelector('[data-producto]').value);
    escuchar(primera);
  }

  document.getElementById('agregar-item').addEventListener('click', function () {
    var fila = document.createElement('tr');
    fila.innerHTML =
      '<td><select name="item_producto[]" class="item-sel" data-producto required></select></td>' +
      '<td><select name="item_color[]" class="item-sel" data-color></select></td>' +
      '<td><select name="item_talla[]" class="item-sel" data-talla></select></td>' +
      '<td><input name="item_cantidad[]" class="item-input" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="5" value="1" required></td>' +
      '<td><input name="item_precio[]" class="item-input" type="number" min="0" max="99999" step="0.01" value="0" required></td>' +
      '<td><button type="button" class="btn-del" data-quitar title="Quitar prenda">✕</button></td>';

    var selProducto = fila.querySelector('[data-producto]');
    PRODUCTOS.forEach(function (p) {
      var op = document.createElement('option');
      op.value = p.id;
      op.textContent = p.nombre;
      selProducto.appendChild(op);
    });

    tbody.appendChild(fila);
    actualizarFila(fila, selProducto.value);
    escuchar(fila);
    recalcular();
    fila.scrollIntoView({ behavior: 'smooth', block: 'center' });
  });

  recalcular();
})();
</script>

<?php require __DIR__ . '/_footer.php'; ?>
