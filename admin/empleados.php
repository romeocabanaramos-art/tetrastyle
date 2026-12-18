<?php
/** Gestión de empleados y permisos (solo administrador). */
require __DIR__ . '/auth.php';
require_once __DIR__ . '/../conexion.php';

if (!$EMPLEADO['es_admin']) {
    negar_acceso('Sin acceso');
}

$tituloPagina = 'Empleados';
$mensaje = '';
$error   = '';
$accion  = $_POST['accion'] ?? '';

$valores = [
    'nombre'       => '',
    'usuario'      => '',
    'activo'       => 1,
    'es_admin'     => 0,
    'puede_agregar_productos' => 0,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'crear') {
    $valores = [
        'nombre'       => trim($_POST['nombre'] ?? ''),
        'usuario'      => trim($_POST['usuario'] ?? ''),
        'activo'       => isset($_POST['activo']) ? 1 : 0,
        'es_admin'     => isset($_POST['es_admin']) ? 1 : 0,
        'puede_agregar_productos' => isset($_POST['puede_agregar_productos']) ? 1 : 0,
    ];
    $clave  = $_POST['clave'] ?? '';
    $clave2 = $_POST['clave2'] ?? '';

    $longitudNombre = function_exists('mb_strlen')
        ? mb_strlen($valores['nombre'], 'UTF-8')
        : strlen($valores['nombre']);

    if ($valores['nombre'] === '' || $longitudNombre > 100) {
        $error = 'Escribe un nombre de hasta 100 caracteres.';
    } elseif (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $valores['usuario'])) {
        $error = 'El usuario debe tener de 3 a 50 caracteres: letras, números, punto, guion o guion bajo.';
    } elseif (strlen($clave) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres.';
    } elseif ($clave !== $clave2) {
        $error = 'Las contraseñas no coinciden.';
    } else {
        $st = $pdo->prepare('SELECT COUNT(*) FROM empleados WHERE usuario = ?');
        $st->execute([$valores['usuario']]);
        if ((int)$st->fetchColumn() > 0) {
            $error = 'Ya existe un empleado con ese usuario. Elige otro.';
        } else {
            $esAdmin = (int)$valores['es_admin'];
            $puede   = $esAdmin === 1 ? 1 : (int)$valores['puede_agregar_productos'];

            try {
                $hash = password_hash($clave, PASSWORD_DEFAULT);
                $ins = $pdo->prepare(
                    'INSERT INTO empleados
                        (usuario, pass_hash, nombre, activo, es_admin, puede_agregar_productos)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $ins->execute([
                    $valores['usuario'],
                    $hash,
                    $valores['nombre'],
                    (int)$valores['activo'],
                    $esAdmin,
                    $puede,
                ]);

                $mensaje = 'Empleado creado: ' . $valores['nombre'] . ' (' . $valores['usuario'] . ').';
                $valores = [
                    'nombre'       => '',
                    'usuario'      => '',
                    'activo'       => 1,
                    'es_admin'     => 0,
                    'puede_agregar_productos' => 0,
                ];
            } catch (PDOException $ex) {
                $error = 'No se pudo crear el empleado. Intenta de nuevo.';
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'permisos') {
    $marcados = $_POST['puede_agregar'] ?? [];

    try {
        $pdo->beginTransaction();
        $pdo->exec('UPDATE empleados SET puede_agregar_productos = 0 WHERE es_admin = 0');
        $st = $pdo->prepare('UPDATE empleados SET puede_agregar_productos = 1 WHERE id = ? AND es_admin = 0');
        foreach ($marcados as $id) {
            $st->execute([(int)$id]);
        }
        $pdo->commit();
        $mensaje = 'Permisos actualizados. El cambio se aplica en el próximo clic del empleado.';
    } catch (Exception $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = 'No se pudieron guardar los permisos. Intenta de nuevo.';
    }
}

$empleados = $pdo->query(
    'SELECT id, nombre, usuario, activo, es_admin, puede_agregar_productos
     FROM empleados ORDER BY id'
)->fetchAll();

require __DIR__ . '/_header.php';
?>
<main class="section">
  <nav class="breadcrumb no-print"><a href="index.php">Panel</a><span>/</span><span>Empleados</span></nav>

  <div class="admin-box">
    <h1 class="page-title">Empleados</h1>
    <p class="ayuda">Crea empleados y controla quién puede usar la opción “Agregar producto”.</p>

    <?php if ($mensaje !== ''): ?>
      <div class="admin-ok">✅ <?= e($mensaje) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
      <div class="admin-err">⚠️ <?= e($error) ?></div>
    <?php endif; ?>

    <form class="admin-card" method="post" autocomplete="off">
      <input type="hidden" name="accion" value="crear">
      <h3>1 · Crear empleado</h3>
      <div class="field">
        <label for="nombre">Nombre completo</label>
        <input id="nombre" name="nombre" required maxlength="100"
               placeholder="Ej: Juan Pérez" value="<?= e($valores['nombre']) ?>">
      </div>
      <div class="field-row">
        <div class="field">
          <label for="usuario">Usuario</label>
          <input id="usuario" name="usuario" required maxlength="50"
                 pattern="[A-Za-z0-9._-]{3,50}" title="Letras, números, punto, guion o guion bajo"
                 placeholder="Ej: juan" value="<?= e($valores['usuario']) ?>" autocomplete="off">
        </div>
        <div class="field">
          <label for="clave">Contraseña</label>
          <input id="clave" name="clave" type="password" required minlength="6"
                 autocomplete="new-password">
        </div>
      </div>
      <div class="field-row">
        <div class="field">
          <label for="clave2">Confirmar contraseña</label>
          <input id="clave2" name="clave2" type="password" required minlength="6"
                 autocomplete="new-password">
        </div>
        <div class="field">
          <label>Acceso</label>
          <label style="display:flex;align-items:center;gap:8px;margin-top:10px;font-size:13px;">
            <input type="checkbox" name="activo" value="1" <?= $valores['activo'] ? 'checked' : '' ?>>
            Cuenta activa
          </label>
          <label style="display:flex;align-items:center;gap:8px;margin-top:8px;font-size:13px;">
            <input type="checkbox" name="puede_agregar_productos" value="1"
                   <?= $valores['puede_agregar_productos'] ? 'checked' : '' ?>>
            Puede agregar productos
          </label>
          <label style="display:flex;align-items:center;gap:8px;margin-top:8px;font-size:13px;">
            <input type="checkbox" name="es_admin" value="1" <?= $valores['es_admin'] ? 'checked' : '' ?>>
            Es administrador
          </label>
          <p class="ayuda" style="margin-top:8px;">Si marcas “Es administrador”, tendrá acceso completo.</p>
        </div>
      </div>

      <div class="admin-actions">
        <button class="btn" type="submit">Crear empleado</button>
      </div>
    </form>

    <section class="panel-card" style="margin-top:24px;">
      <h2>Permisos de empleados</h2>
      <p class="panel-note">Marca quién puede ver y usar “Agregar producto”. El administrador siempre tiene acceso.</p>
      <form method="post">
        <input type="hidden" name="accion" value="permisos">
        <div class="tabla-responsive">
          <table class="tabla">
            <thead>
              <tr><th>Empleado</th><th>Usuario</th><th>Tipo</th><th>Estado</th><th>Puede agregar productos</th></tr>
            </thead>
            <tbody>
              <?php foreach ($empleados as $emp): ?>
                <tr>
                  <td><?= e($emp['nombre']) ?></td>
                  <td><?= e($emp['usuario']) ?></td>
                  <td><?= (int)$emp['es_admin'] ? 'Administrador' : 'Empleado' ?></td>
                  <td><?= (int)$emp['activo'] ? 'Activo' : 'Inactivo' ?></td>
                  <td>
                    <?php if ((int)$emp['es_admin']): ?>
                      <span>Sí (admin)</span>
                    <?php else: ?>
                      <input type="checkbox" name="puede_agregar[]" value="<?= (int)$emp['id'] ?>"
                             <?= (int)$emp['puede_agregar_productos'] ? 'checked' : '' ?>>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="panel-actions">
          <button class="btn" type="submit">Guardar permisos</button>
          <a class="btn btn-ghost" href="index.php">Volver al panel</a>
        </div>
      </form>
    </section>
  </div>
</main>

<?php require __DIR__ . '/_footer.php'; ?>
