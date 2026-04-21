<?php
session_start();

if (isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

$errores = [];
$exito   = false;
$datos   = ['nombre' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre    = trim($_POST['nombre'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirmar = $_POST['confirmar'] ?? '';

    $datos = compact('nombre', 'email');

    if ($nombre === '') {
        $errores[] = 'El nombre es obligatorio.';
    } elseif (strlen($nombre) > 100) {
        $errores[] = 'El nombre no debe superar 100 caracteres.';
    }

    if ($email === '') {
        $errores[] = 'El correo electrónico es obligatorio.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'El correo no tiene un formato válido.';
    }

    if ($password === '') {
        $errores[] = 'La contraseña es obligatoria.';
    } elseif (strlen($password) < 6) {
        $errores[] = 'La contraseña debe tener al menos 6 caracteres.';
    }

    if ($password !== $confirmar) {
        $errores[] = 'Las contraseñas no coinciden.';
    }

    if (empty($errores)) {
        require_once 'config/db.php';

        // Verificar si el correo ya está registrado
        $check = $conn->prepare("SELECT id FROM usuarios WHERE email = ?");
        $check->bind_param('s', $email);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $errores[] = 'Este correo ya está registrado. Intente con otro.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO usuarios (nombre, email, password, rol) VALUES (?, ?, ?, 'cliente')");
            $stmt->bind_param('sss', $nombre, $email, $hash);

            if ($stmt->execute()) {
                $exito = true;
                $datos = ['nombre' => '', 'email' => ''];
            } else {
                $errores[] = 'Error al registrar la cuenta. Intente de nuevo.';
            }
            $stmt->close();
        }
        $check->close();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear cuenta — La Despensa de Don Juan</title>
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
        <a href="index.php">Ver Catálogo</a>
        <a href="login.php" class="btn-nav-primary">Iniciar Sesión</a>
    </nav>
</header>

<main>
    <div class="login-wrap">
        <div class="login-box" style="max-width:460px;">
            <h2>📝 Crear cuenta</h2>
            <p style="text-align:center;color:#777;font-size:.88rem;margin-bottom:1.4rem;">
                Regístrate para comprar en La Despensa de Don Juan
            </p>

            <?php if ($exito): ?>
                <div class="alert alert-success">
                    ✔ ¡Cuenta creada exitosamente!
                    <a href="login.php" style="color:#1b5e20;font-weight:600;">Iniciar sesión →</a>
                </div>
            <?php endif; ?>

            <?php if (!empty($errores)): ?>
                <div class="alert alert-error">
                    <?php foreach ($errores as $e): ?>
                        <div>• <?= htmlspecialchars($e) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (!$exito): ?>
            <form method="POST" action="registro.php" novalidate>
                <div class="form-group" style="margin-bottom:1rem;">
                    <label for="nombre">Nombre completo *</label>
                    <input type="text" id="nombre" name="nombre" maxlength="100"
                           value="<?= htmlspecialchars($datos['nombre']) ?>"
                           placeholder="Juan Pérez" required>
                </div>

                <div class="form-group" style="margin-bottom:1rem;">
                    <label for="email">Correo electrónico *</label>
                    <input type="email" id="email" name="email" maxlength="150"
                           value="<?= htmlspecialchars($datos['email']) ?>"
                           placeholder="ejemplo@correo.com" required>
                </div>

                <div class="form-group" style="margin-bottom:1rem;">
                    <label for="password">Contraseña * <span style="font-weight:400;color:#aaa;">(mínimo 6 caracteres)</span></label>
                    <input type="password" id="password" name="password"
                           placeholder="••••••••" required>
                </div>

                <div class="form-group" style="margin-bottom:1.5rem;">
                    <label for="confirmar">Confirmar contraseña *</label>
                    <input type="password" id="confirmar" name="confirmar"
                           placeholder="••••••••" required>
                </div>

                <button type="submit" class="btn btn-primary" style="width:100%;">
                    Crear cuenta
                </button>
            </form>
            <?php endif; ?>

            <p style="text-align:center;margin-top:1.2rem;font-size:.85rem;color:#777;">
                ¿Ya tienes cuenta?
                <a href="login.php" style="color:#2e7d32;font-weight:600;">Iniciar sesión</a>
            </p>
        </div>
    </div>
</main>

<footer>
    &copy; <?= date('Y') ?> La Despensa de Don Juan — Zona Oriental, El Salvador
</footer>

</body>
</html>
