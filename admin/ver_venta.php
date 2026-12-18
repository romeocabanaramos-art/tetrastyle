<?php
/** Boleta imprimible de una venta registrada por un empleado. */
require __DIR__ . '/auth.php';
require_once __DIR__ . '/../conexion.php';

$tituloPagina = 'Boleta de venta';

/* Datos de la tienda para el ticket (de ejemplo) */
$TIENDA = [
    'nombre'    => 'TetraStyle',
    'ruc'       => '20123456789',
    'direccion' => 'Av. Ejemplo 123, Lima - Perú',
    'telefono'  => '(01) 123-4567',
];

$id = (int)($_GET['id'] ?? 0);

$st = $pdo->prepare(
    "SELECT v.*, e.nombre AS empleado
     FROM ventas v LEFT JOIN empleados e ON e.id = v.empleado_id
     WHERE v.id = ? LIMIT 1"
);
$st->execute([$id]);
$venta = $st->fetch();

if ($venta) {
    $stI = $pdo->prepare("SELECT nombre, color, talla, cantidad, precio_unitario, subtotal
                          FROM venta_items WHERE venta_id = ? ORDER BY id");
    $stI->execute([$id]);
    $items = $stI->fetchAll(PDO::FETCH_ASSOC);
} else {
    $items = [];
}

require __DIR__ . '/_header.php';
?>

<main class="section">
  <nav class="breadcrumb no-print">
    <a href="index.php">Panel</a><span>/</span>
    <a href="ventas.php">Registrar venta</a><span>/</span>
    <span>Boleta</span>
  </nav>

  <?php if (!$venta): ?>
    <div class="panel-card">
      <h2>No se encontró la venta</h2>
      <p class="vacio">El registro no existe o fue eliminado.</p>
      <div class="panel-actions"><a class="btn" href="index.php">Volver al panel</a></div>
    </div>
  <?php else: ?>

    <h1 class="page-title no-print">Venta <?= e($venta['numero']) ?></h1>

    <div id="boleta-wrap">
      <div class="boleta" id="boleta">
        <h2><?= e($TIENDA['nombre']) ?></h2>
        <div class="b-center">RUC: <?= e($TIENDA['ruc']) ?></div>
        <div class="b-center"><?= e($TIENDA['direccion']) ?></div>
        <div class="b-center">Tel: <?= e($TIENDA['telefono']) ?></div>
        <hr>

        <div class="b-center"><strong>BOLETA DE VENTA</strong></div>
        <div class="b-row"><span>N°</span><span><?= e($venta['numero']) ?></span></div>
        <div class="b-row"><span>Fecha</span><span><?= e(date('d/m/Y H:i', strtotime($venta['fecha']))) ?></span></div>
        <div class="b-row"><span>Canal</span><span><?= $venta['canal'] === 'web' ? 'Tienda online' : 'Mostrador' ?></span></div>
        <?php if ($venta['canal'] === 'web'): ?>
          <div class="b-row"><span>Registrado</span><span>Automáticamente</span></div>
        <?php else: ?>
          <div class="b-row"><span>Atendido por</span><span><?= e($venta['empleado']) ?></span></div>
        <?php endif; ?>
        <hr>

        <div class="b-row"><span>Cliente</span><span><?= e($venta['cliente_nombre']) ?></span></div>
        <?php if ($venta['cliente_dni'] !== ''): ?>
          <div class="b-row"><span>DNI</span><span><?= e($venta['cliente_dni']) ?></span></div>
        <?php endif; ?>
        <?php if ($venta['cliente_telefono'] !== ''): ?>
          <div class="b-row"><span>Teléfono</span><span><?= e($venta['cliente_telefono']) ?></span></div>
        <?php endif; ?>
        <?php if ($venta['cliente_correo'] !== ''): ?>
          <div class="b-row"><span>Correo</span><span><?= e($venta['cliente_correo']) ?></span></div>
        <?php endif; ?>
        <?php if ($venta['cliente_direccion'] !== ''): ?>
          <div class="b-row"><span>Dirección</span><span><?= e($venta['cliente_direccion']) ?></span></div>
        <?php endif; ?>
        <hr>

        <?php foreach ($items as $it): ?>
          <div class="b-item">
            <div class="b-row">
              <span><?= (int)$it['cantidad'] ?>× <?= e($it['nombre']) ?></span>
              <span><?= e(money($it['subtotal'])) ?></span>
            </div>
            <div class="b-detail">
              Talla <?= e($it['talla'] !== '' ? $it['talla'] : '—') ?>
              · Color <?= e($it['color'] !== '' ? $it['color'] : '—') ?>
              · <?= e(money($it['precio_unitario'])) ?> c/u
            </div>
          </div>
        <?php endforeach; ?>
        <hr>

        <div class="b-total"><span>TOTAL</span><span><?= e(money($venta['total'])) ?></span></div>
        <hr>
        <div class="b-center">¡Gracias por tu compra!</div>
        <div class="b-center" style="margin-top:12px;font-size:11px;">Documento de demostración · Sin validez para SUNAT</div>
      </div>

      <div class="boleta-actions no-print">
        <button class="btn" type="button" onclick="window.print()">🖨️ Imprimir boleta</button>
        <a class="btn btn-ghost" href="ventas.php">Nueva venta</a>
        <a class="btn btn-ghost" href="index.php">Volver al panel</a>
      </div>
    </div>

  <?php endif; ?>
</main>

<?php require __DIR__ . '/_footer.php'; ?>
