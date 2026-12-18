<?php
/**
 * Guarda en MySQL la compra hecha desde la tienda pública (carrito + checkout).
 * Recibe JSON y devuelve JSON con el número de venta generado.
 * Los precios se toman de la base de datos (no de lo que envíe el navegador).
 */
header('Content-Type: application/json; charset=utf-8');

require __DIR__ . '/conexion.php';
require __DIR__ . '/ventas_lib.php';

function responder($ok, $datos = [], $codigo = 200)
{
    http_response_code($codigo);
    echo json_encode(array_merge(['ok' => $ok], $datos), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(false, ['error' => 'Método no permitido.'], 405);
}

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    responder(false, ['error' => 'Datos no válidos.'], 400);
}

/* ---------- Cliente ---------- */
$c = is_array($data['cliente'] ?? null) ? $data['cliente'] : [];
$nombre    = mb_substr(trim((string)($c['nombre'] ?? '')), 0, 120);
$dni       = mb_substr(trim((string)($c['dni'] ?? '')), 0, 20);
$telefono  = mb_substr(trim((string)($c['telefono'] ?? '')), 0, 30);
$correo    = mb_substr(trim((string)($c['correo'] ?? '')), 0, 120);
$direccion = mb_substr(trim((string)($c['direccion'] ?? '')), 0, 255);

if ($nombre === '' || $telefono === '' || $correo === '' || $direccion === '') {
    responder(false, ['error' => 'Faltan datos del cliente.'], 400);
}
if (!preg_match('/^\d{8}$/', $dni)) {
    responder(false, ['error' => 'El DNI debe tener 8 dígitos.'], 400);
}
if (filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
    responder(false, ['error' => 'El correo electrónico no es válido.'], 400);
}

/* ---------- Prendas ---------- */
$itemsPost = $data['items'] ?? null;
if (!is_array($itemsPost) || count($itemsPost) < 1) {
    responder(false, ['error' => 'El carrito está vacío.'], 400);
}

/* Precios y nombres reales desde MySQL */
$productos = [];
foreach ($pdo->query("SELECT id, nombre, precio FROM productos WHERE activo = 1") as $p) {
    $productos[(int)$p['id']] = $p;
}

$items = [];
$total = 0.0;

foreach ($itemsPost as $raw) {
    if (!is_array($raw)) {
        responder(false, ['error' => 'Una prenda no es válida.'], 400);
    }

    $pid = (int)($raw['id'] ?? 0);
    if (!isset($productos[$pid])) {
        responder(false, ['error' => 'Una prenda del carrito ya no está disponible.'], 400);
    }

    $cantidad = (int)($raw['cantidad'] ?? 0);
    if ($cantidad < 1)   $cantidad = 1;
    if ($cantidad > 999) $cantidad = 999;

    $color = mb_substr(trim((string)($raw['color'] ?? '')), 0, 40);
    $talla = mb_substr(trim((string)($raw['talla'] ?? '')), 0, 10);

    $precio   = (float)$productos[$pid]['precio'];
    $subtotal = round($precio * $cantidad, 2);
    $total   += $subtotal;

    $items[] = [
        'producto_id' => $pid,
        'nombre'      => $productos[$pid]['nombre'],
        'color'       => $color,
        'talla'       => $talla,
        'cantidad'    => $cantidad,
        'precio'      => $precio,
        'subtotal'    => $subtotal,
    ];
}

/* ---------- Guardar ---------- */
try {
    $venta = guardarVenta($pdo, [
        'canal'            => 'web',
        'empleado_id'      => null,
        'cliente_nombre'   => $nombre,
        'cliente_dni'      => $dni,
        'cliente_telefono' => $telefono,
        'cliente_correo'   => $correo,
        'cliente_direccion'=> $direccion,
        'total'            => $total,
    ], $items);

    responder(true, [
        'id'     => $venta['id'],
        'numero' => $venta['numero'],
        'total'  => round($total, 2),
    ]);
} catch (Throwable $ex) {
    responder(false, ['error' => 'No se pudo registrar la compra: ' . $ex->getMessage()], 500);
}
