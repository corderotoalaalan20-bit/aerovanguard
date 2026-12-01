<?php
declare(strict_types=1);
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

if (is_logged_in()) {
    header('Location: ' . (is_admin() ? 'admin.php' : 'index.php'));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Token de seguridad inválido. Recarga la página e intenta de nuevo.';
    } else {
        $email = trim(strtolower($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        $pdo = get_db();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'specialty' => $user['specialty'],
                'role' => $user['role'],
            ];
            $redirect = $_GET['redirect'] ?? ($user['role'] === 'admin' ? 'admin.php' : 'index.php');
            header('Location: ' . ($redirect === 'admin.php' ? 'admin.php' : 'index.php'));
            exit;
        }
        $error = 'Correo o contraseña incorrectos.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión — AeroVanguard</title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="auth-body">
    <main class="auth-card">
        <a href="index.php" class="auth-brand">✈ AeroVanguard</a>
        <h1>Iniciar Sesión</h1>
        <p class="auth-sub">Accede a tu cuenta de piloto, ingeniero o administrador.</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" class="auth-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <label>
                Correo electrónico
                <input type="email" name="email" required placeholder="tu@correo.com" value="<?= e($_POST['email'] ?? '') ?>">
            </label>

            <label>
                Contraseña
                <input type="password" name="password" required placeholder="••••••••">
            </label>

            <button type="submit" class="btn btn-primary btn-block">Entrar al Portal</button>
        </form>

        <div class="demo-creds">
            <strong>Cuenta Admin para pruebas en XAMPP:</strong><br>
            Correo: <code>admin@aerovanguard.com</code><br>
            Clave: <code>AdminAero2026!</code>
        </div>

        <p class="auth-footer">
            ¿No tienes cuenta? <a href="register.php">Crear cuenta nueva</a> · <a href="index.php">Volver al inicio</a>
        </p>
    </main>
</body>
</html>
