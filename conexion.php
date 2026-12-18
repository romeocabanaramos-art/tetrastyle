<?php
/**
 * Conexión a la base de datos (MySQL / MariaDB) usando PDO.
 * ---------------------------------------------------------
 * Este archivo se incluye con  require __DIR__ . '/conexion.php';
 * desde index.php y producto.php. Aquí van los datos de acceso a MySQL.
 */

$DB_HOST = '127.0.0.1';      // el servidor (tu propia PC)
$DB_NAME = 'tienda_moda';    // la base de datos que creamos
$DB_USER = 'root';           // usuario de XAMPP
$DB_PASS = '';               // en XAMPP, root no tiene contraseña

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // avisa si hay errores
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // devuelve arrays con nombres
        ]
    );
} catch (PDOException $e) {
    die('No se pudo conectar a la base de datos. '
      . 'Revisa que MySQL esté encendido en el Panel de XAMPP.');
}
