<?php
/**
 * Funciones compartidas para guardar ventas.
 * La usan: admin/ventas.php (mostrador) y guardar_pedido.php (tienda online).
 */

/** Devuelve el siguiente número de venta del día, por ejemplo V-261125-0001. */
function numeroVentaNuevo(PDO $pdo)
{
    $st = $pdo->prepare('SELECT COUNT(*) FROM ventas WHERE numero = ?');
    $base = 'V-' . date('ymd') . '-';
    $sec = 1;

    do {
        $numero = $base . str_pad((string)$sec, 4, '0', STR_PAD_LEFT);
        $st->execute([$numero]);
        $existe = (int)$st->fetchColumn() > 0;
        $sec++;
    } while ($existe && $sec < 10000);

    return $numero;
}

/**
 * Guarda una venta y sus items en una transacción.
 *
 * $cabecera = [
 *   'canal' => 'tienda'|'web', 'empleado_id' => int|null,
 *   'cliente_nombre', 'cliente_dni', 'cliente_telefono',
 *   'cliente_correo', 'cliente_direccion', 'total'
 * ]
 * $items = [ ['producto_id','nombre','color','talla','cantidad','precio','subtotal'], ... ]
 *
 * Devuelve ['id' => int, 'numero' => string].
 */
function guardarVenta(PDO $pdo, array $cabecera, array $items)
{
    $pdo->beginTransaction();

    try {
        $numero = numeroVentaNuevo($pdo);
        $total  = round((float)($cabecera['total'] ?? 0), 2);

        $st = $pdo->prepare(
            "INSERT INTO ventas
             (numero, fecha, canal, empleado_id, cliente_nombre, cliente_dni,
              cliente_telefono, cliente_correo, cliente_direccion, subtotal, total)
             VALUES (?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $st->execute([
            $numero,
            $cabecera['canal'] ?? 'tienda',
            $cabecera['empleado_id'] ?? null,
            $cabecera['cliente_nombre'] ?? '',
            $cabecera['cliente_dni'] ?? '',
            $cabecera['cliente_telefono'] ?? '',
            $cabecera['cliente_correo'] ?? '',
            $cabecera['cliente_direccion'] ?? '',
            $total,
            $total,
        ]);
        $idVenta = (int)$pdo->lastInsertId();

        $stI = $pdo->prepare(
            "INSERT INTO venta_items
             (venta_id, producto_id, nombre, color, talla, cantidad, precio_unitario, subtotal)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        foreach ($items as $it) {
            $stI->execute([
                $idVenta,
                $it['producto_id'],
                $it['nombre'],
                $it['color'] ?? '',
                $it['talla'] ?? '',
                $it['cantidad'],
                $it['precio'],
                $it['subtotal'],
            ]);
        }

        $pdo->commit();

        return ['id' => $idVenta, 'numero' => $numero];
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    }
}
