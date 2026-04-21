<?php
session_start();
require_once 'config/db.php';

$resultado = $conn->query("
    SELECT id, nombre, categoria, precio, stock, disponible, descripcion
    FROM productos
    ORDER BY categoria ASC, nombre ASC
");

$productos = [];
if ($resultado) {
    while ($fila = $resultado->fetch_assoc()) {
        $productos[] = $fila;
    }
}

$logueado = isset($_SESSION['usuario_id']);
$es_admin = $logueado && $_SESSION['usuario_rol'] === 'admin';
$es_cliente = $logueado && $_SESSION['usuario_rol'] === 'cliente';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>La Despensa de Don Juan — Catálogo</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header>
    <a href="index.php" class="brand">
        <span class="logo-icon">🛒</span>
        <div>
            <h1>La Despensa de Don Juan</h1>
            <span>Sistema de Compras en Línea</span>
        </div>
    </a>
    <nav>
        <?php if ($es_admin): ?>
            <a href="admin/dashboard.php">Panel Admin</a>
            <a href="logout.php" class="btn-nav-danger">Cerrar Sesión</a>
        <?php elseif ($es_cliente): ?>
            <a href="mis_pedidos.php">Mis Pedidos</a>
            <a href="hacer_pedido.php" class="btn-nav-primary">+ Comprar</a>
            <a href="logout.php" class="btn-nav-danger">Cerrar Sesión</a>
        <?php else: ?>
            <a href="registro.php">Crear cuenta</a>
            <a href="login.php" class="btn-nav-primary">Iniciar Sesión</a>
        <?php endif; ?>
    </nav>
</header>

<main>
    <div class="hero">
        <h2>Bienvenido a La Despensa de Don Juan</h2>
        <p>Tu tienda de confianza en la Zona Oriental de El Salvador. Productos frescos y de calidad.</p>
    </div>

    <?php if (!$logueado): ?>
        <div class="alert alert-info">
            ¿Quieres comprar?
            <a href="registro.php" style="color:#0d47a1;font-weight:600;">Crear cuenta gratis</a>
            o
            <a href="login.php" style="color:#0d47a1;font-weight:600;">iniciar sesión</a>
            para realizar pedidos.
        </div>
    <?php elseif ($es_cliente): ?>
        <div class="alert alert-success">
            👋 Hola, <strong><?= htmlspecialchars($_SESSION['usuario_nombre']) ?></strong>.
            Haz clic en <strong>Comprar</strong> en cualquier producto para realizar tu pedido.
        </div>
    <?php endif; ?>

    <div class="card">
        <h3>📦 Catálogo de Productos</h3>

        <?php if (empty($productos)): ?>
            <p style="color:#777;">No hay productos registrados aún.</p>
        <?php else: ?>
            <div class="tabla-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Producto</th>
                            <th>Categoría</th>
                            <th>Precio</th>
                            <th>Stock</th>
                            <th>Estado</th>
                            <th>Descripción</th>
                            <?php if ($es_cliente): ?><th>Acción</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($productos as $p): ?>
                            <tr>
                                <td><?= (int)$p['id'] ?></td>
                                <td><strong><?= htmlspecialchars($p['nombre']) ?></strong></td>
                                <td><?= htmlspecialchars($p['categoria']) ?></td>
                                <td>$<?= number_format((float)$p['precio'], 2) ?></td>
                                <td><?= (int)$p['stock'] ?> uds.</td>
                                <td>
                                    <?php if ($p['disponible']): ?>
                                        <span class="badge badge-verde">Disponible</span>
                                    <?php else: ?>
                                        <span class="badge badge-rojo">Agotado</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= $p['descripcion'] ? htmlspecialchars($p['descripcion']) : '<em style="color:#aaa;">—</em>' ?></td>
                                <?php if ($es_cliente): ?>
                                    <td>
                                        <?php if ($p['disponible']): ?>
                                            <a href="hacer_pedido.php?producto_id=<?= (int)$p['id'] ?>"
                                               class="btn btn-naranja btn-small">
                                                Comprar
                                            </a>
                                        <?php else: ?>
                                            <span style="color:#aaa;font-size:.82rem;">No disponible</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</main>

<footer>
    &copy; <?= date('Y') ?> La Despensa de Don Juan — Zona Oriental, El Salvador
</footer>

</body>
</html>
