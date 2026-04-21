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

$productos_lista = [];
$res = $conn->query("SELECT id, nombre, categoria, precio FROM productos WHERE disponible = 1 ORDER BY categoria, nombre");
while ($fila = $res->fetch_assoc()) {
    $productos_lista[] = $fila;
}

$errores    = [];
$exito      = false;
$datos      = ['cliente_nombre' => '', 'cliente_email' => '', 'metodo_pago' => '', 'estado' => 'Pendiente', 'notas' => ''];
$items_post = [['producto_id' => 0, 'cantidad' => 1]];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cliente_nombre = trim($_POST['cliente_nombre'] ?? '');
    $cliente_email  = trim($_POST['cliente_email'] ?? '');
    $metodo_pago    = trim($_POST['metodo_pago'] ?? '');
    $estado         = trim($_POST['estado'] ?? '');
    $notas          = trim($_POST['notas'] ?? '') ?: null;
    $productos_ids  = $_POST['producto_id'] ?? [];
    $cantidades     = $_POST['cantidad'] ?? [];

    $datos = compact('cliente_nombre', 'cliente_email', 'metodo_pago', 'estado');
    $datos['notas'] = $_POST['notas'] ?? '';

    $items_post = [];
    foreach ($productos_ids as $i => $pid) {
        $items_post[] = ['producto_id' => (int)$pid, 'cantidad' => (int)($cantidades[$i] ?? 1)];
    }

    if ($cliente_nombre === '') $errores[] = 'El nombre del cliente es obligatorio.';
    elseif (strlen($cliente_nombre) > 100) $errores[] = 'El nombre no debe superar 100 caracteres.';

    if ($cliente_email === '') $errores[] = 'El correo es obligatorio.';
    elseif (!filter_var($cliente_email, FILTER_VALIDATE_EMAIL)) $errores[] = 'El correo no tiene un formato válido.';

    $metodos_validos = ['Efectivo', 'Tarjeta de crédito', 'Tarjeta de débito', 'Transferencia bancaria'];
    if (!in_array($metodo_pago, $metodos_validos)) $errores[] = 'Seleccione un método de pago válido.';

    $estados_validos = ['Pendiente', 'Procesado', 'Entregado'];
    if (!in_array($estado, $estados_validos)) $errores[] = 'Seleccione un estado válido.';

    if (empty($productos_ids)) {
        $errores[] = 'Debe agregar al menos un producto al pedido.';
    } else {
        $ids_vistos = [];
        foreach ($productos_ids as $i => $pid) {
            $pid = (int)$pid;
            $qty = (int)($cantidades[$i] ?? 0);
            if ($pid <= 0) { $errores[] = "Fila " . ($i + 1) . ": seleccione un producto."; continue; }
            if (in_array($pid, $ids_vistos)) { $errores[] = "Tiene el mismo producto seleccionado más de una vez."; break; }
            if ($qty < 1) $errores[] = "Fila " . ($i + 1) . ": la cantidad debe ser mayor a cero.";
            $check = $conn->prepare("SELECT nombre, stock FROM productos WHERE id = ? AND disponible = 1");
            $check->bind_param('i', $pid);
            $check->execute();
            $prod = $check->get_result()->fetch_assoc();
            $check->close();
            if (!$prod) {
                $errores[] = "Fila " . ($i + 1) . ": producto no válido o no disponible.";
            } elseif ($qty > $prod['stock']) {
                $errores[] = "«{$prod['nombre']}»: solo hay {$prod['stock']} unidad(es) en stock.";
            }
            $ids_vistos[] = $pid;
        }
    }

    if (empty($errores)) {
        $stmt = $conn->prepare("
            INSERT INTO pedidos (cliente_nombre, cliente_email, metodo_pago, estado, notas)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->bind_param('sssss', $cliente_nombre, $cliente_email, $metodo_pago, $estado, $notas);
        $stmt->execute();
        $pedido_id = $stmt->insert_id;
        $stmt->close();

        $stmt_item  = $conn->prepare("INSERT INTO pedido_items (pedido_id, producto_id, cantidad) VALUES (?, ?, ?)");
        $stmt_stock = $conn->prepare("UPDATE productos SET stock = stock - ? WHERE id = ?");
        foreach ($productos_ids as $i => $pid) {
            $pid = (int)$pid;
            $qty = (int)($cantidades[$i] ?? 1);
            $stmt_item->bind_param('iii', $pedido_id, $pid, $qty);
            $stmt_item->execute();
            $stmt_stock->bind_param('ii', $qty, $pid);
            $stmt_stock->execute();
        }
        $stmt_item->close();
        $stmt_stock->close();

        $exito = true;
        $datos = ['cliente_nombre' => '', 'cliente_email' => '', 'metodo_pago' => '', 'estado' => 'Pendiente', 'notas' => ''];
        $items_post = [['producto_id' => 0, 'cantidad' => 1]];
    }
}

$productos_json = json_encode(array_values(array_map(fn($p) => [
    'id'        => (int)$p['id'],
    'nombre'    => $p['nombre'],
    'categoria' => $p['categoria'],
    'precio'    => (float)$p['precio'],
], $productos_lista)));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Pedido — Despensa Don Juan</title>
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .items-table { width:100%; border-collapse:collapse; margin-bottom:1rem; }
        .items-table th { background:#f1f8e9; color:#2e7d32; padding:.6rem 1rem; text-align:left; font-size:.85rem; font-weight:600; border-bottom:2px solid #c8e6c9; }
        .items-table td { padding:.5rem .75rem; vertical-align:middle; }
        .items-table tr { border-bottom:1px solid #e8f5e9; }
        .items-table select { margin:0; }
        .items-table input[type="number"] { width:80px; margin:0; }
        .btn-quitar { background:#ffebee; color:#c62828; border:1px solid #ef9a9a; border-radius:6px; padding:.3rem .7rem; cursor:pointer; font-size:.9rem; font-weight:700; transition:background .2s; }
        .btn-quitar:hover { background:#ffcdd2; }
        .total-box { background:#f1f8e9; border:1px solid #c8e6c9; border-radius:8px; padding:1rem 1.5rem; margin:1rem 0; }
        .total-box .total-num { font-size:1.4rem; font-weight:700; color:#2e7d32; }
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
        <a href="dashboard.php">← Dashboard</a>
        <a href="../logout.php" class="btn-nav-danger">Cerrar Sesión</a>
    </nav>
</header>

<main>
    <div class="page-header">
        <h2>🧾 Registrar Nuevo Pedido</h2>
    </div>

    <?php if ($exito): ?>
        <div class="alert alert-success">✔ Pedido registrado correctamente.</div>
    <?php endif; ?>
    <?php if (!empty($errores)): ?>
        <div class="alert alert-error">
            <?php foreach ($errores as $e): ?>
                <div>• <?= htmlspecialchars($e) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (empty($productos_lista)): ?>
        <div class="alert alert-info">No hay productos disponibles. <a href="agregar_producto.php">Agregar producto</a>.</div>
    <?php else: ?>
    <div class="card">
        <form method="POST" action="agregar_pedido.php" novalidate>
            <div class="form-grid" style="margin-bottom:1.5rem;">
                <div class="form-group">
                    <label for="cliente_nombre">Nombre del cliente *</label>
                    <input type="text" id="cliente_nombre" name="cliente_nombre" maxlength="100"
                           value="<?= htmlspecialchars($datos['cliente_nombre']) ?>" placeholder="Juan Pérez" required>
                </div>
                <div class="form-group">
                    <label for="cliente_email">Correo del cliente *</label>
                    <input type="email" id="cliente_email" name="cliente_email" maxlength="150"
                           value="<?= htmlspecialchars($datos['cliente_email']) ?>" placeholder="cliente@correo.com" required>
                </div>
            </div>

            <!-- Productos dinámicos -->
            <h4 style="color:#2e7d32;margin-bottom:.75rem;">Productos del pedido</h4>
            <div style="overflow-x:auto;">
                <table class="items-table">
                    <thead>
                        <tr>
                            <th style="width:55%;">Producto</th>
                            <th style="width:15%;">Cantidad</th>
                            <th style="width:15%;">Subtotal</th>
                            <th style="width:15%;"></th>
                        </tr>
                    </thead>
                    <tbody id="items-body"></tbody>
                </table>
            </div>

            <button type="button" onclick="agregarFila()" class="btn btn-outline btn-small" style="margin-bottom:1.5rem;">
                + Agregar otro producto
            </button>

            <div class="total-box">
                Total estimado: <span class="total-num">$<span id="total-valor">0.00</span></span>
            </div>

            <div class="form-grid">
                <div class="form-group">
                    <label for="metodo_pago">Método de pago *</label>
                    <select id="metodo_pago" name="metodo_pago" required>
                        <option value="">— Seleccione —</option>
                        <?php foreach (['Efectivo','Tarjeta de crédito','Tarjeta de débito','Transferencia bancaria'] as $m): ?>
                            <option value="<?= $m ?>" <?= $datos['metodo_pago'] === $m ? 'selected' : '' ?>><?= $m ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Estado del pedido *</label>
                    <div class="radio-group">
                        <?php foreach (['Pendiente','Procesado','Entregado'] as $e): ?>
                            <label>
                                <input type="radio" name="estado" value="<?= $e ?>"
                                       <?= $datos['estado'] === $e ? 'checked' : '' ?>> <?= $e ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="form-group full">
                    <label for="notas">Notas <span style="font-weight:400;color:#aaa;">(opcional)</span></label>
                    <textarea id="notas" name="notas" maxlength="500"
                              placeholder="Instrucciones de entrega, observaciones…"><?= htmlspecialchars($datos['notas']) ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-naranja">Registrar Pedido</button>
                <a href="dashboard.php" class="btn btn-outline">Cancelar</a>
            </div>
        </form>
    </div>

    <script>
    const PRODUCTOS = <?= $productos_json ?>;
    const ITEMS_INICIALES = <?= json_encode($items_post) ?>;

    function buildOptions(selectedId) {
        let html = '<option value="">— Seleccione un producto —</option>';
        let cat = '';
        PRODUCTOS.forEach(p => {
            if (p.categoria !== cat) { if (cat) html += '</optgroup>'; html += `<optgroup label="${esc(p.categoria)}">`;  cat = p.categoria; }
            html += `<option value="${p.id}" data-precio="${p.precio}" ${p.id === selectedId ? 'selected' : ''}>${esc(p.nombre)} — $${p.precio.toFixed(2)}</option>`;
        });
        if (cat) html += '</optgroup>';
        return html;
    }

    function esc(s) { return s.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

    function agregarFila(productoId = 0, cantidad = 1) {
        const tbody = document.getElementById('items-body');
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><select name="producto_id[]" required onchange="actualizarSubtotal(this);actualizarTotal()">${buildOptions(productoId)}</select></td>
            <td><input type="number" name="cantidad[]" min="1" value="${cantidad}" oninput="actualizarSubtotal(this.closest('tr').querySelector('select'));actualizarTotal()"></td>
            <td class="subtotal-celda" style="font-weight:600;color:#2e7d32;">$0.00</td>
            <td><button type="button" class="btn-quitar" onclick="quitarFila(this)">✕</button></td>`;
        tbody.appendChild(tr);
        actualizarSubtotal(tr.querySelector('select'));
        actualizarTotal();
    }

    function quitarFila(btn) {
        if (document.querySelectorAll('#items-body tr').length <= 1) { alert('Debe haber al menos un producto.'); return; }
        btn.closest('tr').remove();
        actualizarTotal();
    }

    function actualizarSubtotal(select) {
        const opt   = select.options[select.selectedIndex];
        const precio = parseFloat(opt?.dataset?.precio || 0);
        const fila   = select.closest('tr');
        const qty    = parseInt(fila.querySelector('input[type="number"]').value) || 0;
        fila.querySelector('.subtotal-celda').textContent = '$' + (precio * qty).toFixed(2);
    }

    function actualizarTotal() {
        let total = 0;
        document.querySelectorAll('#items-body tr').forEach(tr => {
            const opt   = tr.querySelector('select').options[tr.querySelector('select').selectedIndex];
            const precio = parseFloat(opt?.dataset?.precio || 0);
            const qty    = parseInt(tr.querySelector('input[type="number"]').value) || 0;
            total += precio * qty;
        });
        document.getElementById('total-valor').textContent = total.toFixed(2);
    }

    ITEMS_INICIALES.forEach(item => agregarFila(item.producto_id, item.cantidad));
    </script>
    <?php endif; ?>
</main>

<footer>
    &copy; <?= date('Y') ?> La Despensa de Don Juan — Zona Oriental, El Salvador
</footer>
</body>
</html>
