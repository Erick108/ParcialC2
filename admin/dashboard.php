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

$msg_error = '';
$msg_exito = '';

// Eliminar producto
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_producto_id'])) {
    $del_id = (int)$_POST['eliminar_producto_id'];

    $check = $conn->prepare("SELECT COUNT(*) AS c FROM pedido_items WHERE producto_id = ?");
    $check->bind_param('i', $del_id);
    $check->execute();
    $tiene_pedidos = (int)$check->get_result()->fetch_assoc()['c'];
    $check->close();

    if ($tiene_pedidos > 0) {
        $msg_error = "No se puede eliminar este producto porque tiene $tiene_pedidos pedido(s) asociado(s).";
    } else {
        $stmt = $conn->prepare("DELETE FROM productos WHERE id = ?");
        $stmt->bind_param('i', $del_id);
        $stmt->execute();
        $msg_exito = 'Producto eliminado correctamente.';
        $stmt->close();
    }
}

// Estadísticas
$total_productos = $conn->query("SELECT COUNT(*) AS c FROM productos")->fetch_assoc()['c'];
$total_pedidos   = $conn->query("SELECT COUNT(*) AS c FROM pedidos")->fetch_assoc()['c'];
$pendientes      = $conn->query("SELECT COUNT(*) AS c FROM pedidos WHERE estado = 'Pendiente'")->fetch_assoc()['c'];

// Todos los productos
$productos = [];
$res = $conn->query("SELECT * FROM productos ORDER BY categoria, nombre");
while ($fila = $res->fetch_assoc()) { $productos[] = $fila; }

// Pedidos con sus items agrupados
$pedidos = [];
$res2 = $conn->query("
    SELECT p.id, p.cliente_nombre, p.cliente_email, p.metodo_pago,
           p.estado, p.notas, p.fecha_pedido,
           GROUP_CONCAT(pr.nombre, ' ×', pi.cantidad ORDER BY pr.nombre SEPARATOR ' | ') AS productos_lista,
           SUM(pr.precio * pi.cantidad) AS total
    FROM pedidos p
    JOIN pedido_items pi ON pi.pedido_id = p.id
    JOIN productos pr ON pr.id = pi.producto_id
    GROUP BY p.id
    ORDER BY p.fecha_pedido DESC
");
while ($fila = $res2->fetch_assoc()) { $pedidos[] = $fila; }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administración — Despensa Don Juan</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .btn-danger { background:#e53935; color:#fff; border:none; }
        .btn-danger:hover { background:#b71c1c; }
        .productos-lista { font-size:.85rem; color:#444; line-height:1.6; }
    </style>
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
        <a href="../index.php">Ver Catálogo</a>
        <a href="../logout.php" class="btn-nav-danger">Cerrar Sesión</a>
    </nav>
</header>

<main>
    <div class="page-header">
        <h2>👋 Bienvenido, <?= htmlspecialchars($_SESSION['usuario_nombre']) ?></h2>
    </div>

    <?php if ($msg_exito): ?><div class="alert alert-success">✔ <?= htmlspecialchars($msg_exito) ?></div><?php endif; ?>
    <?php if ($msg_error): ?><div class="alert alert-error">⚠ <?= htmlspecialchars($msg_error) ?></div><?php endif; ?>

    <!-- Estadísticas -->
    <div class="stats">
        <div class="stat-card">
            <div class="stat-num"><?= $total_productos ?></div>
            <div class="stat-label">Productos registrados</div>
        </div>
        <div class="stat-card">
            <div class="stat-num"><?= $total_pedidos ?></div>
            <div class="stat-label">Pedidos totales</div>
        </div>
        <div class="stat-card">
            <div class="stat-num"><?= $pendientes ?></div>
            <div class="stat-label">Pedidos pendientes</div>
        </div>
    </div>

    <!-- Tabla de productos -->
    <div class="card">
        <div class="page-header">
            <h3>📦 Productos</h3>
            <a href="agregar_producto.php" class="btn btn-primary btn-small">+ Nuevo Producto</a>
        </div>
        <div class="tabla-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>#</th><th>Nombre</th><th>Categoría</th>
                        <th>Precio</th><th>Stock</th><th>Disponible</th><th>Descripción</th><th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($productos as $p): ?>
                        <tr>
                            <td><?= (int)$p['id'] ?></td>
                            <td><strong><?= htmlspecialchars($p['nombre']) ?></strong></td>
                            <td><?= htmlspecialchars($p['categoria']) ?></td>
                            <td>$<?= number_format((float)$p['precio'], 2) ?></td>
                            <td><?= (int)$p['stock'] ?></td>
                            <td>
                                <?= $p['disponible']
                                    ? '<span class="badge badge-verde">Sí</span>'
                                    : '<span class="badge badge-rojo">No</span>' ?>
                            </td>
                            <td><?= $p['descripcion'] ? htmlspecialchars($p['descripcion']) : '<em style="color:#aaa;">—</em>' ?></td>
                            <td>
                                <form method="POST" action="dashboard.php"
                                      onsubmit="return confirm('¿Eliminar «<?= htmlspecialchars($p['nombre'], ENT_QUOTES) ?>»? Esta acción no se puede deshacer.')">
                                    <input type="hidden" name="eliminar_producto_id" value="<?= (int)$p['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-small">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tabla de pedidos -->
    <div class="card">
        <div class="page-header">
            <h3>🧾 Pedidos de Clientes</h3>
            <a href="agregar_pedido.php" class="btn btn-naranja btn-small">+ Nuevo Pedido</a>
        </div>
        <div class="tabla-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>#</th><th>Cliente</th><th>Correo</th>
                        <th>Productos</th><th>Total</th>
                        <th>Pago</th><th>Estado</th><th>Notas</th><th>Fecha</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pedidos as $p):
                        $clase = match($p['estado']) {
                            'Entregado' => 'badge-verde',
                            'Procesado' => 'badge-azul',
                            default     => 'badge-amarillo',
                        };
                    ?>
                        <tr>
                            <td><?= (int)$p['id'] ?></td>
                            <td><?= htmlspecialchars($p['cliente_nombre']) ?></td>
                            <td><?= htmlspecialchars($p['cliente_email']) ?></td>
                            <td class="productos-lista">
                                <?= nl2br(htmlspecialchars(str_replace(' | ', "\n", $p['productos_lista']))) ?>
                            </td>
                            <td><strong>$<?= number_format((float)$p['total'], 2) ?></strong></td>
                            <td><?= htmlspecialchars($p['metodo_pago']) ?></td>
                            <td><span class="badge <?= $clase ?>"><?= htmlspecialchars($p['estado']) ?></span></td>
                            <td><?= $p['notas'] ? htmlspecialchars($p['notas']) : '<em style="color:#aaa;">—</em>' ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($p['fecha_pedido'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<footer>
    &copy; <?= date('Y') ?> La Despensa de Don Juan — Zona Oriental, El Salvador
</footer>

</body>
</html>
