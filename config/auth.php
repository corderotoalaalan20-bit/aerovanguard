<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): bool {
    $token = $_POST['csrf_token'] ?? '';
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool {
    return !empty($_SESSION['user']);
}

function is_admin(): bool {
    return isset($_SESSION['user']['role']) && $_SESSION['user']['role'] === 'admin';
}

function require_admin(): void {
    if (!is_logged_in()) {
        header('Location: login.php?redirect=admin.php');
        exit;
    }
    if (!is_admin()) {
        http_response_code(403);
        echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Acceso Restringido</title><link rel="stylesheet" href="assets/css/styles.css"></head><body class="auth-body"><div class="auth-card"><h1>Acceso Restringido</h1><p>Tu cuenta no tiene permisos de administrador para editar el portal.</p><a class="btn btn-primary" href="index.php">Volver al inicio</a></div></body></html>';
        exit;
    }
}

/**
 * Procesa subida de imagen de forma segura.
 * - En Heroku (cuando existe DATABASE_URL): guarda como Data URI para persistir en Postgres
 *   sin perderse cuando el dyno se reinicia.
 * - En local (XAMPP): guarda en uploads/ y devuelve ruta relativa.
 */
function handle_image_upload(array $file): ?string {
    if (empty($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('La imagen supera el límite permitido de 5 MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($allowed[$mime])) {
        throw new RuntimeException('Formato no soportado. Usa JPG, PNG o WEBP.');
    }

    // Si corre en Heroku con DATABASE_URL, persistimos en base de datos vía Data URI
    if (getenv('DATABASE_URL')) {
        $raw = file_get_contents($file['tmp_name']);
        if ($raw === false) {
            throw new RuntimeException('No se pudo leer el archivo subido.');
        }
        return 'data:' . $mime . ';base64,' . base64_encode($raw);
    }

    $uploadDir = dirname(__DIR__) . '/uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }
    $filename = 'img_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    $target = $uploadDir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        throw new RuntimeException('No se pudo guardar la imagen en la carpeta uploads/.');
    }
    return 'uploads/' . $filename;
}
