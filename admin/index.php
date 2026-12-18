<?php
/** Panel principal del empleado. */
require __DIR__ . '/auth.php';
require_once __DIR__ . '/../conexion.php';

$tituloPagina = 'Panel de empleados';

$categorias       = $pdo->query("SELECT id, nombre FROM categorias ORDER BY id")->fetchAll();
$productosActivos = (int)$pdo->query("SELECT COUNT(*) FROM productos WHERE activo = 1")->fetchColumn();
$ventasHoy        = (int)$pdo->query("SELECT COUNT(*) FROM ventas WHERE DATE(fecha) = CURDATE()")->fetchColumn();
$totalHoy         = $pdo->query("SELECT COALESCE(SUM(total), 0) FROM ventas WHERE DATE(fecha) = CURDATE()")->fetchColumn();
$ventasWeb        = (int)$pdo->query("SELECT COUNT(*) FROM ventas WHERE canal = 'web'")->fetchColumn();

$ultimas = $pdo->query(
    "SELECT v.id, v.numero, v.fecha, v.cliente_nombre, v.total, v.canal, e.nombre AS empleado
     FROM ventas v
     LEFT JOIN empleados e ON e.id = v.empleado_id
     ORDER BY v.id DESC
     LIMIT 8"
)->fetchAll();

require __DIR__ . '/_header.php';
?>

<main class="section">
  <nav class="breadcrumb no-print"><a href="../index.php">Tienda</a><span>/</span><span>Panel</span></nav>

  <h1 class="page-title">Hola, <?= e($EMPLEADO['nombre']) ?></h1>
  <p class="panel-note">Desde aquí registras las ventas que se hacen en la tienda.</p>

  <div class="panel-grid">
    <div class="stat"><span>Ventas de hoy</span><strong><?= $ventasHoy ?></strong></div>
    <div class="stat"><span>Total cobrado hoy</span><strong><?= e(money($totalHoy)) ?></strong></div>
    <div class="stat"><span>Ventas online</span><strong><?= $ventasWeb ?></strong></div>
    <div class="stat"><span>Productos activos</span><strong><?= $productosActivos ?></strong></div>
  </div>

  <div class="panel-cols">
    <?php if ($EMPLEADO['es_admin']): ?>
    <section class="panel-card">
      <h2>Acciones rápidas</h2>
      <p class="panel-note">Elige qué quieres hacer.</p>
      <div class="panel-actions">
        <a class="btn" href="ventas.php">+ Registrar venta</a>
        <a class="btn btn-ghost" href="agregar.php">+ Agregar producto</a>
        <a class="btn btn-ghost" href="empleados.php">+ Empleados</a>
        <a class="btn btn-ghost" href="cuadros.php">+ Editar cuadros</a>
      </div>

      <h3>Agregar producto por categoría</h3>
      <div class="cat-actions">
        <?php foreach ($categorias as $c): ?>
          <a class="btn btn-ghost btn-cat" href="agregar.php?cat=<?= (int)$c['id'] ?>">
            + <?= e($c['nombre']) ?>
          </a>
        <?php endforeach; ?>
      </div>

      <h3>Boleta de demostración</h3>
      <p class="panel-note">Los tickets son de ejemplo, con datos genéricos. No tienen validez para SUNAT.</p>
    </section>
    <?php endif; ?>

    <section class="panel-card">
      <h2>Últimas ventas</h2>
      <p class="panel-note">Haz clic en una venta para ver o imprimir su boleta.</p>
      <?php if (!$ultimas): ?>
        <p class="vacio">Todavía no hay ventas registradas.</p>
      <?php else: ?>
        <div class="tabla-responsive">
          <table class="tabla">
            <thead>
              <tr><th>N°</th><th>Fecha</th><th>Cliente</th><th>Canal</th><th class="num">Total</th></tr>
            </thead>
            <tbody>
              <?php foreach ($ultimas as $v): ?>
                <tr>
                  <td><a href="ver_venta.php?id=<?= (int)$v['id'] ?>"><?= e($v['numero']) ?></a></td>
                  <td><?= e(date('d/m/Y H:i', strtotime($v['fecha']))) ?></td>
                  <td><?= e($v['cliente_nombre']) ?></td>
                  <td><?= $v['canal'] === 'web' ? 'Online' : 'Mostrador' ?></td>
                  <td class="num"><?= e(money($v['total'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
      <div class="panel-actions"><a class="btn btn-ghost" href="ventas.php">Registrar otra venta</a></div>
    </section>
  </div>
</main>

<?php require __DIR__ . '/_footer.php'; ?>
