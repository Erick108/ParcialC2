<?php
// Script de configuración inicial — ejecutar UNA sola vez
$host = 'localhost';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass);
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

$sql_create_db = "CREATE DATABASE IF NOT EXISTS despensa_don_juan CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
$conn->query($sql_create_db);
$conn->select_db('despensa_don_juan');

// Tabla usuarios
$conn->query("
    CREATE TABLE IF NOT EXISTS usuarios (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(100) NOT NULL,
        email VARCHAR(150) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        rol ENUM('admin','cliente') NOT NULL DEFAULT 'cliente',
        creado_en DATETIME DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB
");

// Tabla productos
$conn->query("
    CREATE TABLE IF NOT EXISTS productos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(150) NOT NULL,
        categoria VARCHAR(100) NOT NULL,
        precio DECIMAL(10,2) NOT NULL,
        stock INT NOT NULL DEFAULT 0,
        disponible TINYINT(1) NOT NULL DEFAULT 1,
        descripcion TEXT NULL
    ) ENGINE=InnoDB
");

// Tabla pedidos (con FK a productos)
$conn->query("
    CREATE TABLE IF NOT EXISTS pedidos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        cliente_nombre VARCHAR(100) NOT NULL,
        cliente_email VARCHAR(150) NOT NULL,
        producto_id INT NOT NULL,
        cantidad INT NOT NULL,
        metodo_pago VARCHAR(50) NOT NULL,
        estado VARCHAR(50) NOT NULL DEFAULT 'Pendiente',
        notas TEXT NULL,
        fecha_pedido DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (producto_id) REFERENCES productos(id)
    ) ENGINE=InnoDB
");

// Usuario administrador
$hash = password_hash('admin123', PASSWORD_DEFAULT);
$stmt = $conn->prepare("INSERT IGNORE INTO usuarios (nombre, email, password, rol) VALUES (?, ?, ?, 'admin')");
$stmt->bind_param('sss', $nombre, $email, $hash);
$nombre = 'Administrador'; $email = 'admin@despensa.com';
$stmt->execute();
$stmt->close();

// 6 productos de ejemplo
$productos = [
    ['Arroz Diana 5lb',      'Granos y Cereales',  2.50, 100, 1, 'Arroz blanco de grano largo, ideal para el hogar.'],
    ['Leche Delmy 1L',       'Lácteos',            1.25,  50, 1, 'Leche entera pasteurizada, bolsa de 1 litro.'],
    ['Pollo entero (kg)',     'Carnes',             4.80,  25, 1, null],
    ['Manzanas rojas (kg)',   'Frutas y Verduras',  3.00,  30, 1, 'Manzanas frescas importadas.'],
    ['Detergente Fab 800g',   'Limpieza',           1.75,  80, 1, null],
    ['Mantequilla Sula 225g', 'Lácteos',            2.00,  40, 0, 'Temporalmente agotado.'],
];

$stmt = $conn->prepare("INSERT IGNORE INTO productos (nombre, categoria, precio, stock, disponible, descripcion) VALUES (?, ?, ?, ?, ?, ?)");
foreach ($productos as $p) {
    $stmt->bind_param('ssdiss', $p[0], $p[1], $p[2], $p[3], $p[4], $p[5]);
    $stmt->execute();
}
$stmt->close();

// 5 pedidos de ejemplo
$pedidos = [
    ['Juan Pérez',     'jperez@gmail.com',     1, 2, 'Efectivo',      'Entregado',  null],
    ['María López',    'mlopez@hotmail.com',   2, 5, 'Tarjeta',       'Procesado',  'Entregar por la tarde.'],
    ['Carlos Martínez','carlos@gmail.com',     3, 1, 'Efectivo',      'Pendiente',  null],
    ['Ana García',     'anagarcia@yahoo.com',  4, 3, 'Transferencia', 'Entregado',  'Dejar con el portero.'],
    ['Pedro Ramírez',  'pedro@gmail.com',      5, 2, 'Efectivo',      'Procesado',  null],
];

$stmt = $conn->prepare("INSERT IGNORE INTO pedidos (cliente_nombre, cliente_email, producto_id, cantidad, metodo_pago, estado, notas) VALUES (?, ?, ?, ?, ?, ?, ?)");
foreach ($pedidos as $p) {
    $stmt->bind_param('ssiisss', $p[0], $p[1], $p[2], $p[3], $p[4], $p[5], $p[6]);
    $stmt->execute();
}
$stmt->close();

$conn->close();
echo "<h2 style='font-family:sans-serif;color:green;'>✔ Base de datos configurada correctamente.</h2>";
echo "<p style='font-family:sans-serif;'>Usuario admin: <strong>admin@despensa.com</strong> / Contraseña: <strong>admin123</strong></p>";
echo "<p style='font-family:sans-serif;'><a href='index.php'>Ir al inicio</a></p>";
