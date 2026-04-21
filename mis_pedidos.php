<?php
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SESSION['usuario_rol'] === 'admin') {
    header('Location: admin/dashboard.php');
    exit;
}

require_once 'config/db.php';

$u = $conn->prepare("SELECT email FROM usuarios WHERE id = ?");
$u->bind_param('i', $_SESSION['usuario_id']);
$u->execute();
$usuario = $u->get_result()->fetch_assoc();
$u->close();

$msg_exito = '';
$msg_error = '';

// Cancelar pedido
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancelar_pedido_id'])) {
    $cancelar_id = (int)$_POST['cancelar_pedido_id'];

    // Verificar que el pedido pertenece a este cliente y está Pendiente
    $check = $conn->prepare("SELECT id FROM pedidos WHERE id = ? AND cliente_email = ? AND estado = 'Pendiente'");
    $check->bind_param('is', $cancelar_id, $usuario['email']);
    $check->execute();
    $es_suyo = $check->get_result()->num_rows > 0;
    $check->close();

    if (!$es_suyo) {
        $msg_error = 'No se puede cancelar este pedido.';
    } else {
        // Devolver stock de cada item
        $items = $conn->prepare("SELECT producto_id, cantidad FROM pedido_items WHERE pedido_id = ?");
        $items->bind_param('i', $cancelar_id);
        $items->execute();
        $res_items = $items->get_result();

        $upd = $conn->prepare("UPDATE productos SET stock = stock + ? WHERE id = ?");
        while ($item = $res_items->fetch_assoc()) {
            $upd->bind_param('ii', $item['cantidad'], $item['producto_id']);
            $upd->execute();
        }
        $upd->close();
        $items->close();

        // Marcar pedido como Cancelado
        $stmt = $conn->prepare("UPDATE pedidos SET estado = 'Cancelado' WHERE id = ?");
        $stmt->bind_param('i', $cancelar_id);
        $stmt->execute();
        $stmt->close();

        $msg_exito = "Pedido #$cancelar_id cancelado. El stock ha sido restaurado.";
    }
}

// Obtener pedidos del cliente
$pedidos = [];
$stmt = $conn->prepare("
    SELECT p.id, p.metodo_pago, p.estado, p.notas, p.fecha_pedido,
           GROUP_CONCAT(pr.nombre, ' ×', pi.cantidad ORDER BY pr.nombre SEPARATOR ' | ') AS productos_lista,
           SUM(pr.precio * pi.cantidad) AS total
    FROM pedidos p
    JOIN pedido_items pi ON pi.pedido_id = p.id
    JOIN productos pr ON pr.id = pi.producto_id
    WHERE p.cliente_email = ?
    GROUP BY p.id
    ORDER BY p.fecha_pedido DESC
");
$stmt->bind_param('s', $usuario['email']);
$stmt->execute();
$res = $stmt->get_result();
while ($fila = $res->fetch_assoc()) { $pedidos[] = $fila; }
$stmt->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Pedidos — La Despensa de Don Juan</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .productos-lista { font-size:.88rem; color:#444; line-height:1.7; }
        .badge-gris { background:#f5f5f5; color:#757575; }
        .btn-cancelar {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #ef9a9a;
            border-radius: 6px;
            padding: .3rem .8rem;
            font-size: .82rem;
            font-weight: 600;
            cursor: pointer;
            transition: background .2s;
            white-space: nowrap;
        }
        .btn-cancelar:hover { background: #ffcdd2; }
    </style>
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
        <a href="index.php">Catálogo</a>
        <a href="hacer_pedido.php" class="btn-nav-primary">+ Nuevo Pedido</a>
        <a href="logout.php" class="btn-nav-danger">Cerrar Sesión</a>
    </nav>
</header>

<main>
    <div class="page-header">
        <h2>📋 Mis Pedidos</h2>
        <span style="color:#777;font-size:.9rem;"><?= htmlspecialchars($_SESSION['usuario_nombre']) ?></span>
    </div>

    <?php if ($msg_exito): ?>
        <div class="alert alert-success">✔ <?= htmlspecialchars($msg_exito) ?></div>
    <?php endif; ?>
    <?php if ($msg_error): ?>
        <div class="alert alert-error">⚠ <?= htmlspecialchars($msg_error) ?></div>
    <?php endif; ?>

    <?php if (empty($pedidos)): ?>
        <div class="card" style="text-align:center;padding:3rem;">
            <p style="color:#777;font-size:1.1rem;margin-bottom:1.5rem;">
                Aún no has realizado ningún pedido.
            </p>
            <a href="hacer_pedido.php" class="btn btn-naranja">Hacer mi primer pedido</a>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="tabla-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Productos</th>
                            <th>Total</th>
                            <th>Pago</th>
                            <th>Estado</th>
                            <th>Notas</th>
                            <th>Fecha</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pedidos as $p):
                            $clase = match($p['estado']) {
                                'Entregado' => 'badge-verde',
                                'Procesado' => 'badge-azul',
                                'Cancelado' => 'badge-gris',
                                default     => 'badge-amarillo',
                            };
                        ?>
                            <tr>
                                <td><?= (int)$p['id'] ?></td>
                                <td class="productos-lista">
                                    <?= nl2br(htmlspecialchars(str_replace(' | ', "\n", $p['productos_lista']))) ?>
                                </td>
                                <td><strong>$<?= number_format((float)$p['total'], 2) ?></strong></td>
                                <td><?= htmlspecialchars($p['metodo_pago']) ?></td>
                                <td><span class="badge <?= $clase ?>"><?= htmlspecialchars($p['estado']) ?></span></td>
                                <td><?= $p['notas'] ? htmlspecialchars($p['notas']) : '<em style="color:#aaa;">—</em>' ?></td>
                                <td><?= date('d/m/Y H:i', strtotime($p['fecha_pedido'])) ?></td>
                                <td>
                                    <?php if ($p['estado'] === 'Pendiente'): ?>
                                        <form method="POST" action="mis_pedidos.php"
                                              onsubmit="return confirm('¿Cancelar el pedido #<?= (int)$p['id'] ?>? El stock será restaurado.')">
                                            <input type="hidden" name="cancelar_pedido_id" value="<?= (int)$p['id'] ?>">
                                            <button type="submit" class="btn-cancelar">Cancelar</button>
                                        </form>
                                    <?php else: ?>
                                        <span style="color:#ccc;font-size:.8rem;">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div style="text-align:right;margin-top:1rem;">
            <a href="hacer_pedido.php" class="btn btn-naranja">+ Hacer otro pedido</a>
        </div>
    <?php endif; ?>
</main>

<footer>
    &copy; <?= date('Y') ?> La Despensa de Don Juan — Zona Oriental, El Salvador
</footer>

</body>
</html>
