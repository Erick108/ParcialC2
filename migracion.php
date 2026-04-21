<?php
// Migración: separar pedidos en encabezado + líneas de detalle
// Ejecutar UNA sola vez después de setup.php

require_once 'config/db.php';

// Verificar si ya fue migrado
$ya_migrado = $conn->query("SHOW COLUMNS FROM pedidos LIKE 'producto_id'")->num_rows === 0;
if ($ya_migrado) {
    echo "<p style='font-family:sans-serif;color:orange;'>⚠ La migración ya fue aplicada anteriormente.</p>";
    echo "<p style='font-family:sans-serif;'><a href='index.php'>Ir al inicio</a></p>";
    exit;
}

$conn->query("SET FOREIGN_KEY_CHECKS = 0");

// 1. Crear tabla pedido_items
$conn->query("
    CREATE TABLE IF NOT EXISTS pedido_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        pedido_id INT NOT NULL,
        producto_id INT NOT NULL,
        cantidad INT NOT NULL,
        FOREIGN KEY (pedido_id) REFERENCES pedidos(id) ON DELETE CASCADE,
        FOREIGN KEY (producto_id) REFERENCES productos(id)
    ) ENGINE=InnoDB
");

// 2. Migrar datos existentes
$conn->query("
    INSERT INTO pedido_items (pedido_id, producto_id, cantidad)
    SELECT id, producto_id, cantidad FROM pedidos
    WHERE producto_id IS NOT NULL
");

// 3. Eliminar FK constraint antes de borrar la columna
// El nombre del constraint lo busca dinámicamente para no depender de un nombre fijo
$fk_res = $conn->query("
    SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = 'despensa_don_juan'
      AND TABLE_NAME   = 'pedidos'
      AND COLUMN_NAME  = 'producto_id'
      AND REFERENCED_TABLE_NAME IS NOT NULL
    LIMIT 1
");
if ($fk_res && $fk_row = $fk_res->fetch_assoc()) {
    $conn->query("ALTER TABLE pedidos DROP FOREIGN KEY `{$fk_row['CONSTRAINT_NAME']}`");
}

$conn->query("ALTER TABLE pedidos DROP COLUMN producto_id");
$conn->query("ALTER TABLE pedidos DROP COLUMN cantidad");

$conn->query("SET FOREIGN_KEY_CHECKS = 1");

echo "<h2 style='font-family:sans-serif;color:green;'>✔ Migración completada correctamente.</h2>";
echo "<p style='font-family:sans-serif;'><a href='index.php'>Ir al inicio</a></p>";
