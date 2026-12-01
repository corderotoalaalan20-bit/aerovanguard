<?php
declare(strict_types=1);
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Token de seguridad inválido. Intenta nuevamente.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim(strtolower($_POST['email'] ?? ''));
        $specialty = trim($_POST['specialty'] ?? 'Estudiante de Ingeniería');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (strlen($name) < 2) {
            $error = 'Ingresa tu nombre completo.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Ingresa un correo electrónico válido.';
        } elseif (strlen($password) < 6) {
            $error = 'La contraseña debe tener al menos 6 caracteres.';
        } elseif ($password !== $confirm) {
            $error = 'Las contraseñas no coinciden.';
        } else {
            try {
                $pdo = get_db();
                $exists = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $exists->execute([$email]);
                if ($exists->fetch()) {
                    $error = 'Ya existe una cuenta registrada con ese correo.';
                } else {
                    $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, specialty, role, created_at) VALUES (?, ?, ?, ?, 'user', ?)");
                    $stmt->execute([
                        $name,
                        $email,
                        password_hash($password, PASSWORD_DEFAULT),
                        $specialty,
                        date('Y-m-d H:i:s'),
                    ]);
                    $idStmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                    $idStmt->execute([$email]);
                    $newId = (int)$idStmt->fetchColumn();

                    session_regenerate_id(true);
                    $_SESSION['user'] = [
                        'id' => $newId,
                        'name' => $name,
                        'email' => $email,
                        'specialty' => $specialty,
                        'role' => 'user',
                    ];
                    header('Location: index.php');
                    exit;
                }
            } catch (Throwable $ex) {
                $error = 'No se pudo completar el registro: ' . $ex->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear Cuenta — AeroVanguard</title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="auth-body">
    <main class="auth-card">
        <a href="index.php" class="auth-brand">✈ AeroVanguard</a>
        <h1>Crear Cuenta</h1>
        <p class="auth-sub">Únete a la comunidad de pilotos e ingenieros aeronáuticos.</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" class="auth-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <label>
                Nombre completo
                <input type="text" name="name" required placeholder="Ej. Alan Cordero" value="<?= e($_POST['name'] ?? '') ?>">
            </label>

            <label>
                Correo electrónico
                <input type="email" name="email" required placeholder="tu@correo.com" value="<?= e($_POST['email'] ?? '') ?>">
            </label>

            <label>
                Especialidad / Perfil
                <select name="specialty">
                    <option value="Piloto Comercial / Estudiante">Piloto Comercial / Estudiante</option>
                    <option value="Ingeniero Aeronáutico">Ingeniero Aeronáutico</option>
                    <option value="Técnico MRO / Aviónica">Técnico MRO / Aviónica</option>
                    <option value="Estudiante de Ingeniería" selected>Estudiante de Ingeniería</option>
                    <option value="Entusiasta de la Aviación">Entusiasta de la Aviación</option>
                </select>
            </label>

            <label>
                Contraseña (mín. 6 caracteres)
                <input type="password" name="password" required minlength="6" placeholder="••••••••">
            </label>

            <label>
                Confirmar contraseña
                <input type="password" name="confirm_password" required minlength="6" placeholder="••••••••">
            </label>

            <button type="submit" class="btn btn-primary btn-block">Registrarme</button>
        </form>

        <p class="auth-footer">
            ¿Ya tienes cuenta? <a href="login.php">Iniciar sesión</a> · <a href="index.php">Volver al inicio</a>
        </p>
    </main>
</body>
</html>