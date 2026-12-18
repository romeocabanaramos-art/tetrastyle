<?php
/**
 * Protección de las páginas de empleados.
 * Incluir ARRIBA de cada página privada:
 *   require __DIR__ . '/auth.php';
 */
require_once __DIR__ . '/funciones.php';
require_once __DIR__ . '/../conexion.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['empleado_id'])) {
    header('Location: login.php');
    exit;
}

/* Los permisos se leen de la BD en cada página, no quedan guardados en la sesión. */
$st = $pdo->prepare(
    'SELECT id, usuario, nombre, activo, es_admin, puede_agregar_productos
     FROM empleados WHERE id = ? LIMIT 1'
);
$st->execute([(int)$_SESSION['empleado_id']]);
$emp = $st->fetch();

if (!$emp || !(int)$emp['activo']) {
    session_destroy();
    header('Location: login.php');
    exit;
}

$EMPLEADO = [
    'id'                      => (int)$emp['id'],
    'usuario'                 => $emp['usuario'],
    'nombre'                  => $emp['nombre'],
    'es_admin'                => (int)$emp['es_admin'] === 1,
    'puede_agregar_productos' => (int)$emp['puede_agregar_productos'] === 1,
];
