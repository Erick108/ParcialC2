<?php
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../login.php');
    exit;
}
if ($_SESSION['usuario_rol'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

require_once '../config/db.php';

$errores  = [];
$exito    = false;
$datos    = ['nombre' => '', 'categoria' => '', 'precio' => '', 'stock' => '', 'disponible' => '1', 'descripcion' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre      = trim($_POST['nombre'] ?? '');
    $categoria   = trim($_POST['categoria'] ?? '');
    $precio      = $_POST['precio'] ?? '';
    $stock       = $_POST['stock'] ?? '';
    $disponible  = isset($_POST['disponible']) ? (int)$_POST['disponible'] : null;
    $descripcion = trim($_POST['descripcion'] ?? '') ?: null; // nullable

    $datos = compact('nombre', 'categoria', 'precio', 'stock', 'descripcion');
    $datos['disponible'] = $_POST['disponible'] ?? '';

    // Validaciones
    if ($nombre === '') {
        $errores[] = 'El nombre del producto es obligatorio.';
    } elseif (strlen($nombre) > 150) {
        $errores[] = 'El nombre no debe superar 150 caracteres.';
    }

    $categorias_validas = ['Granos y Cereales', 'Lácteos', 'Carnes', 'Frutas y Verduras', 'Limpieza', 'Bebidas', 'Panadería', 'Otros'];
    if (!in_array($categoria, $categorias_validas)) {
        $errores[] = 'Seleccione una categoría válida.';
    }

    if ($precio === '' || !is_numeric($precio) || (float)$precio <= 0) {
        $errores[] = 'El precio debe ser un número mayor a cero.';
    }

    if ($stock === '' || !ctype_digit((string)$stock) || (int)$stock < 0) {
        $errores[] = 'El stock debe ser un número entero mayor o igual a cero.';
    }

    if ($disponible === null || !in_array($disponible, [0, 1])) {
        $errores[] = 'Debe indicar si el producto está disponible.';
    }

    if (empty($errores)) {
        $stmt = $conn->prepare("
            INSERT INTO productos (nombre, categoria, precio, stock, disponible, descripcion)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $precio_f = (float)$precio;
        $stock_i  = (int)$stock;
        $stmt->bind_param('ssdiis', $nombre, $categoria, $precio_f, $stock_i, $disponible, $descripcion);

        if ($stmt->execute()) {
            $exito = true;
            $datos = ['nombre' => '', 'categoria' => '', 'precio' => '', 'stock' => '', 'disponible' => '1', 'descripcion' => ''];
        } else {
            $errores[] = 'Error al guardar el producto. Intente de nuevo.';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agregar Producto — Despensa Don Juan</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<header>
    <a href="../index.php" class="brand">
        <span class="logo-icon">🛒</span>
        <div>
            <h1>La Despensa de Don Juan</h1>
            <span>Panel de Administración</span>
        </div>
    </a>
    <nav>
        <a href="dashboard.php">← Dashboard</a>
        <a href="../logout.php" class="btn-nav-danger">Cerrar Sesión</a>
    </nav>
</header>

<main>
    <div class="page-header">
        <h2>📦 Agregar Nuevo Producto</h2>
    </div>

    <?php if ($exito): ?>
        <div class="alert alert-success">✔ Producto registrado correctamente.</div>
    <?php endif; ?>

    <?php if (!empty($errores)): ?>
        <div class="alert alert-error">
            <?php foreach ($errores as $e): ?>
                <div>• <?= htmlspecialchars($e) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <form method="POST" action="agregar_producto.php" novalidate>
            <div class="form-grid">

                <!-- Nombre -->
                <div class="form-group">
                    <label for="nombre">Nombre del producto *</label>
                    <input type="text" id="nombre" name="nombre" maxlength="150"
                           value="<?= htmlspecialchars($datos['nombre']) ?>"
                           placeholder="Ej: Arroz Diana 5lb" required>
                </div>

                <!-- Categoría (SELECT) -->
                <div class="form-group">
                    <label for="categoria">Categoría *</label>
                    <select id="categoria" name="categoria" required>
                        <option value="">— Seleccione una categoría —</option>
                        <?php
                        $cats = ['Granos y Cereales', 'Lácteos', 'Carnes', 'Frutas y Verduras', 'Limpieza', 'Bebidas', 'Panadería', 'Otros'];
                        foreach ($cats as $c):
                            $sel = $datos['categoria'] === $c ? 'selected' : '';
                        ?>
                            <option value="<?= $c ?>" <?= $sel ?>><?= $c ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Precio -->
                <div class="form-group">
                    <label for="precio">Precio ($) *</label>
                    <input type="number" id="precio" name="precio" min="0.01" step="0.01"
                           value="<?= htmlspecialchars($datos['precio']) ?>"
                           placeholder="0.00" required>
                </div>

                <!-- Stock -->
                <div class="form-group">
                    <label for="stock">Unidades en stock *</label>
                    <input type="number" id="stock" name="stock" min="0" step="1"
                           value="<?= htmlspecialchars($datos['stock']) ?>"
                           placeholder="0" required>
                </div>

                <!-- Disponible (RADIO) -->
                <div class="form-group">
                    <label>¿Disponible para venta? *</label>
                    <div class="radio-group">
                        <label>
                            <input type="radio" name="disponible" value="1"
                                   <?= $datos['disponible'] === '1' || $datos['disponible'] === 1 ? 'checked' : '' ?>>
                            Sí, disponible
                        </label>
                        <label>
                            <input type="radio" name="disponible" value="0"
                                   <?= $datos['disponible'] === '0' || $datos['disponible'] === 0 ? 'checked' : '' ?>>
                            No disponible
                        </label>
                    </div>
                </div>

                <!-- Descripción (nullable) -->
                <div class="form-group full">
                    <label for="descripcion">Descripción <span style="font-weight:400;color:#aaa;">(opcional)</span></label>
                    <textarea id="descripcion" name="descripcion" maxlength="500"
                              placeholder="Características del producto, presentación, etc."><?= htmlspecialchars($datos['descripcion']) ?></textarea>
                </div>

            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Guardar Producto</button>
                <a href="dashboard.php" class="btn btn-outline">Cancelar</a>
            </div>
        </form>
    </div>
</main>

<footer>
    &copy; <?= date('Y') ?> La Despensa de Don Juan — Zona Oriental, El Salvador
</footer>

</body>
</html>
