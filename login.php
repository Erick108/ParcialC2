<?php
session_start();

if (isset($_SESSION['usuario_id'])) {
    header('Location: admin/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Por favor complete todos los campos.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'El correo electrónico no tiene un formato válido.';
    } else {
        require_once 'config/db.php';

        $stmt = $conn->prepare("SELECT id, nombre, password, rol FROM usuarios WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $usuario   = $resultado->fetch_assoc();
        $stmt->close();

        if ($usuario && password_verify($password, $usuario['password'])) {
            $_SESSION['usuario_id']     = $usuario['id'];
            $_SESSION['usuario_nombre'] = $usuario['nombre'];
            $_SESSION['usuario_rol']    = $usuario['rol'];
            header('Location: admin/dashboard.php');
            exit;
        } else {
            $error = 'Correo o contraseña incorrectos.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión — La Despensa de Don Juan</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header>
    <a href="index.php" class="brand">
        <span class="logo-icon">🛒</span>
        <div>
            <h1>La Despensa de Don Juan</h1>
            <span>Sistema de Compras</span>
        </div>
    </a>
    <nav>
        <a href="index.php">Ver Productos</a>
    </nav>
</header>

<main>
    <div class="login-wrap">
        <div class="login-box">
            <h2>🔐 Iniciar Sesión</h2>

            <?php if ($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php" novalidate>
                <div class="form-group" style="margin-bottom:1rem;">
                    <label for="email">Correo electrónico</label>
                    <input type="email" id="email" name="email"
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                           placeholder="ejemplo@correo.com" required>
                </div>
                <div class="form-group" style="margin-bottom:1.5rem;">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password"
                           placeholder="••••••••" required>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;">
                    Ingresar
                </button>
            </form>

            <p style="text-align:center;margin-top:1.2rem;font-size:.85rem;color:#777;">
                <a href="index.php" style="color:#2e7d32;">← Volver al catálogo</a>
            </p>
        </div>
    </div>
</main>

<footer>
    &copy; <?= date('Y') ?> La Despensa de Don Juan — Zona Oriental, El Salvador
</footer>

</body>
</html>
