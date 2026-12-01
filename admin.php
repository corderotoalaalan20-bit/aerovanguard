<?php
declare(strict_types=1);
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

require_admin();
$pdo = get_db();

$flash = '';
$error = '';
$activeTab = $_GET['tab'] ?? 'content';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Token CSRF inválido. Recarga la página.';
    } else {
        $action = $_POST['action'] ?? '';
        try {
            if ($action === 'update_content') {
                $activeTab = 'content';
                $stmt = $pdo->prepare("UPDATE site_content SET content_value = ? WHERE content_key = ?");
                foreach ($_POST['content'] ?? [] as $key => $val) {
                    $stmt->execute([trim((string)$val), (string)$key]);
                }
                // Procesar archivos subidos para claves de tipo imagen
                if (!empty($_FILES['content_files']['name'])) {
                    foreach ($_FILES['content_files']['name'] as $key => $origName) {
                        if (!empty($origName)) {
                            $fileArr = [
                                'name' => $_FILES['content_files']['name'][$key],
                                'type' => $_FILES['content_files']['type'][$key],
                                'tmp_name' => $_FILES['content_files']['tmp_name'][$key],
                                'error' => $_FILES['content_files']['error'][$key],
                                'size' => $_FILES['content_files']['size'][$key],
                            ];
                            $saved = handle_image_upload($fileArr);
                            if ($saved) {
                                $stmt->execute([$saved, (string)$key]);
                            }
                        }
                    }
                }
                $flash = 'Textos e imágenes del sitio actualizados correctamente.';
            } elseif ($action === 'save_slide') {
                $activeTab = 'carousel';
                $id = (int)($_POST['slide_id'] ?? 0);
                $badge = trim($_POST['badge'] ?? 'AVIACIÓN');
                $title = trim($_POST['title'] ?? '');
                $subtitle = trim($_POST['subtitle'] ?? '');
                $imageUrl = trim($_POST['image_url'] ?? 'assets/img/avion-vuelo.jpg');
                $ctaText = trim($_POST['cta_text'] ?? 'Explorar');
                $ctaLink = trim($_POST['cta_link'] ?? '#anatomia-exterior');
                $sortOrder = (int)($_POST['sort_order'] ?? 0);

                if (!empty($_FILES['slide_file']['name'])) {
                    $uploaded = handle_image_upload($_FILES['slide_file']);
                    if ($uploaded) {
                        $imageUrl = $uploaded;
                    }
                }

                if ($id > 0) {
                    $stmt = $pdo->prepare("UPDATE carousel_slides SET badge=?, title=?, subtitle=?, image_url=?, cta_text=?, cta_link=?, sort_order=? WHERE id=?");
                    $stmt->execute([$badge, $title, $subtitle, $imageUrl, $ctaText, $ctaLink, $sortOrder, $id]);
                    $flash = 'Diapositiva del carrusel actualizada.';
                } else {
                    $stmt = $pdo->prepare("INSERT INTO carousel_slides (badge, title, subtitle, image_url, cta_text, cta_link, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$badge, $title, $subtitle, $imageUrl, $ctaText, $ctaLink, $sortOrder]);
                    $flash = 'Nueva diapositiva agregada al carrusel.';
                }
            } elseif ($action === 'delete_slide') {
                $activeTab = 'carousel';
                $id = (int)($_POST['slide_id'] ?? 0);
                $stmt = $pdo->prepare("DELETE FROM carousel_slides WHERE id = ?");
                $stmt->execute([$id]);
                $flash = 'Diapositiva eliminada.';
            } elseif ($action === 'save_menu') {
                $activeTab = 'menu';
                $id = (int)($_POST['menu_id'] ?? 0);
                $label = trim($_POST['label'] ?? '');
                $href = trim($_POST['href'] ?? '#inicio');
                $sortOrder = (int)($_POST['sort_order'] ?? 0);
                $visible = isset($_POST['is_visible']) ? 1 : 0;

                if ($id > 0) {
                    $stmt = $pdo->prepare("UPDATE menu_items SET label=?, href=?, sort_order=?, is_visible=? WHERE id=?");
                    $stmt->execute([$label, $href, $sortOrder, $visible, $id]);
                    $flash = 'Elemento del menú actualizado.';
                } else {
                    $stmt = $pdo->prepare("INSERT INTO menu_items (label, href, sort_order, is_visible) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$label, $href, $sortOrder, $visible]);
                    $flash = 'Nuevo enlace agregado al menú dinámico.';
                }
            } elseif ($action === 'delete_menu') {
                $activeTab = 'menu';
                $id = (int)($_POST['menu_id'] ?? 0);
                $stmt = $pdo->prepare("DELETE FROM menu_items WHERE id = ?");
                $stmt->execute([$id]);
                $flash = 'Elemento eliminado del menú.';
            } elseif ($action === 'save_aircraft') {
                $activeTab = 'tables';
                $id = (int)($_POST['row_id'] ?? 0);
                $vals = [
                    trim($_POST['model'] ?? ''),
                    trim($_POST['category'] ?? ''),
                    trim($_POST['wingspan'] ?? ''),
                    trim($_POST['length_m'] ?? ''),
                    trim($_POST['max_range'] ?? ''),
                    trim($_POST['mtow'] ?? ''),
                    trim($_POST['engines'] ?? ''),
                    (int)($_POST['sort_order'] ?? 0),
                ];
                if ($id > 0) {
                    $vals[] = $id;
                    $pdo->prepare("UPDATE aircraft_models SET model=?, category=?, wingspan=?, length_m=?, max_range=?, mtow=?, engines=?, sort_order=? WHERE id=?")->execute($vals);
                    $flash = 'Fila de aeronave actualizada.';
                } else {
                    $pdo->prepare("INSERT INTO aircraft_models (model, category, wingspan, length_m, max_range, mtow, engines, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")->execute($vals);
                    $flash = 'Nueva aeronave agregada a la tabla.';
                }
            } elseif ($action === 'delete_aircraft') {
                $activeTab = 'tables';
                $pdo->prepare("DELETE FROM aircraft_models WHERE id = ?")->execute([(int)($_POST['row_id'] ?? 0)]);
                $flash = 'Aeronave eliminada de la tabla.';
            } elseif ($action === 'save_ata') {
                $activeTab = 'tables';
                $id = (int)($_POST['row_id'] ?? 0);
                $vals = [
                    trim($_POST['ata_code'] ?? ''),
                    trim($_POST['system_name'] ?? ''),
                    trim($_POST['components'] ?? ''),
                    trim($_POST['critical_function'] ?? ''),
                    (int)($_POST['sort_order'] ?? 0),
                ];
                if ($id > 0) {
                    $vals[] = $id;
                    $pdo->prepare("UPDATE ata_systems SET ata_code=?, system_name=?, components=?, critical_function=?, sort_order=? WHERE id=?")->execute($vals);
                    $flash = 'Sistema ATA actualizado.';
                } else {
                    $pdo->prepare("INSERT INTO ata_systems (ata_code, system_name, components, critical_function, sort_order) VALUES (?, ?, ?, ?, ?)")->execute($vals);
                    $flash = 'Nuevo sistema ATA agregado.';
                }
            } elseif ($action === 'delete_ata') {
                $activeTab = 'tables';
                $pdo->prepare("DELETE FROM ata_systems WHERE id = ?")->execute([(int)($_POST['row_id'] ?? 0)]);
                $flash = 'Sistema ATA eliminado.';
            } elseif ($action === 'save_role_row') {
                $activeTab = 'tables';
                $id = (int)($_POST['row_id'] ?? 0);
                $vals = [
                    trim($_POST['profile_name'] ?? ''),
                    trim($_POST['scope'] ?? ''),
                    trim($_POST['requirements'] ?? ''),
                    trim($_POST['responsibility'] ?? ''),
                    (int)($_POST['sort_order'] ?? 0),
                ];
                if ($id > 0) {
                    $vals[] = $id;
                    $pdo->prepare("UPDATE aviation_roles SET profile_name=?, scope=?, requirements=?, responsibility=?, sort_order=? WHERE id=?")->execute($vals);
                    $flash = 'Licencia/rol actualizado.';
                } else {
                    $pdo->prepare("INSERT INTO aviation_roles (profile_name, scope, requirements, responsibility, sort_order) VALUES (?, ?, ?, ?, ?)")->execute($vals);
                    $flash = 'Nueva licencia/rol agregado.';
                }
            } elseif ($action === 'delete_role_row') {
                $activeTab = 'tables';
                $pdo->prepare("DELETE FROM aviation_roles WHERE id = ?")->execute([(int)($_POST['row_id'] ?? 0)]);
                $flash = 'Licencia/rol eliminado.';
            } elseif ($action === 'update_role') {
                $activeTab = 'users';
                $uid = (int)($_POST['user_id'] ?? 0);
                $role = ($_POST['role'] ?? 'user') === 'admin' ? 'admin' : 'user';
                if ($uid === (int)current_user()['id'] && $role !== 'admin') {
                    $error = 'No puedes quitarte a ti mismo el rol de administrador.';
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
                    $stmt->execute([$role, $uid]);
                    $flash = 'Rol de usuario actualizado.';
                }
            }
        } catch (Throwable $ex) {
            $error = $ex->getMessage();
        }
    }
}

$contentRows = $pdo->query("SELECT * FROM site_content ORDER BY section_group ASC, content_key ASC")->fetchAll();
$slides = $pdo->query("SELECT * FROM carousel_slides ORDER BY sort_order ASC, id ASC")->fetchAll();
$menus = $pdo->query("SELECT * FROM menu_items ORDER BY sort_order ASC, id ASC")->fetchAll();
$users = $pdo->query("SELECT id, name, email, specialty, role, created_at FROM users ORDER BY id ASC")->fetchAll();
$aircraftRows = $pdo->query("SELECT * FROM aircraft_models ORDER BY sort_order ASC, id ASC")->fetchAll();
$ataRows = $pdo->query("SELECT * FROM ata_systems ORDER BY sort_order ASC, id ASC")->fetchAll();
$roleRows = $pdo->query("SELECT * FROM aviation_roles ORDER BY sort_order ASC, id ASC")->fetchAll();
$dbEngine = strtoupper((string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administrador — AeroVanguard</title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body class="admin-body">
<header class="navbar">
    <div class="container nav-inner">
        <a href="index.php" class="brand">
            <span class="brand-icon">✈</span>
            <span><strong>AeroVanguard</strong><small>PANEL DE ADMINISTRADOR</small></span>
        </a>
        <div class="nav-auth">
            <span class="badge-env">BD Activa: <?= e($dbEngine) ?></span>
            <a href="index.php" class="btn btn-outline btn-sm">Ver Sitio Público</a>
            <a href="logout.php" class="btn btn-amber btn-sm">Cerrar Sesión</a>
        </div>
    </div>
</header>

<main class="container admin-main">
    <div class="admin-header">
        <h1>Panel de Administración</h1>
        <p>Edita textos, reemplaza o sube imágenes 4K, configura el carrusel, el menú dinámico y los usuarios.</p>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-success"><?= e($flash) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <nav class="admin-tabs">
        <a href="admin.php?tab=content" class="tab-btn <?= $activeTab === 'content' ? 'is-active' : '' ?>">Textos e Imágenes</a>
        <a href="admin.php?tab=carousel" class="tab-btn <?= $activeTab === 'carousel' ? 'is-active' : '' ?>">Carrusel</a>
        <a href="admin.php?tab=menu" class="tab-btn <?= $activeTab === 'menu' ? 'is-active' : '' ?>">Menú Dinámico</a>
        <a href="admin.php?tab=tables" class="tab-btn <?= $activeTab === 'tables' ? 'is-active' : '' ?>">Tablas Técnicas</a>
        <a href="admin.php?tab=users" class="tab-btn <?= $activeTab === 'users' ? 'is-active' : '' ?>">Usuarios (<?= count($users) ?>)</a>
    </nav>

    <?php if ($activeTab === 'content'): ?>
        <form method="POST" enctype="multipart/form-data" class="admin-panel-card">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="update_content">

            <div class="admin-grid">
                <?php foreach ($contentRows as $row): ?>
                    <div class="admin-field">
                        <label>
                            <span class="field-group"><?= e(strtoupper($row['section_group'])) ?></span>
                            <strong><?= e($row['label']) ?></strong>

                            <?php if ($row['content_type'] === 'textarea'): ?>
                                <textarea name="content[<?= e($row['content_key']) ?>]" rows="3"><?= e($row['content_value']) ?></textarea>
                            <?php elseif ($row['content_type'] === 'image'): ?>
                                <div class="img-preview-row">
                                    <img src="<?= e($row['content_value']) ?>" alt="Vista previa" class="thumb-preview">
                                    <div class="img-inputs">
                                        <input type="text" name="content[<?= e($row['content_key']) ?>]" value="<?= e($row['content_value']) ?>" placeholder="URL o ruta local de imagen">
                                        <small>O sube una nueva imagen (JPG/PNG/WEBP, máx. 5 MB):</small>
                                        <input type="file" name="content_files[<?= e($row['content_key']) ?>]" accept="image/jpeg,image/png,image/webp">
                                    </div>
                                </div>
                            <?php else: ?>
                                <input type="text" name="content[<?= e($row['content_key']) ?>]" value="<?= e($row['content_value']) ?>">
                            <?php endif; ?>
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="admin-actions">
                <button type="submit" class="btn btn-primary">Guardar Todos los Cambios</button>
            </div>
        </form>

    <?php elseif ($activeTab === 'carousel'): ?>
        <div class="admin-panel-card">
            <h2>Diapositivas Actuales del Carrusel</h2>
            <?php foreach ($slides as $s): ?>
                <form method="POST" enctype="multipart/form-data" class="slide-editor">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="save_slide">
                    <input type="hidden" name="slide_id" value="<?= (int)$s['id'] ?>">

                    <img src="<?= e($s['image_url']) ?>" alt="<?= e($s['title']) ?>" class="thumb-preview">
                    <div class="slide-fields">
                        <div class="form-row-2">
                            <label>Etiqueta (Badge)<input type="text" name="badge" value="<?= e($s['badge']) ?>" required></label>
                            <label>Orden<input type="number" name="sort_order" value="<?= (int)$s['sort_order'] ?>"></label>
                        </div>
                        <label>Título<input type="text" name="title" value="<?= e($s['title']) ?>" required></label>
                        <label>Subtítulo<textarea name="subtitle" rows="2" required><?= e($s['subtitle']) ?></textarea></label>
                        <div class="form-row-2">
                            <label>Texto Botón<input type="text" name="cta_text" value="<?= e($s['cta_text']) ?>"></label>
                            <label>Enlace Botón<input type="text" name="cta_link" value="<?= e($s['cta_link']) ?>"></label>
                        </div>
                        <label>Ruta o URL de Imagen<input type="text" name="image_url" value="<?= e($s['image_url']) ?>"></label>
                        <label>Subir nueva imagen (opcional)<input type="file" name="slide_file" accept="image/jpeg,image/png,image/webp"></label>
                        <div class="inline-btns">
                            <button type="submit" class="btn btn-primary btn-sm">Guardar Diapositiva</button>
                        </div>
                    </div>
                </form>
                <form method="POST" class="delete-inline" onsubmit="return confirm('¿Eliminar esta diapositiva del carrusel?');">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="delete_slide">
                    <input type="hidden" name="slide_id" value="<?= (int)$s['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm">Eliminar diapositiva #<?= (int)$s['id'] ?></button>
                </form>
            <?php endforeach; ?>

            <h2 class="mt-2">Agregar Nueva Diapositiva</h2>
            <form method="POST" enctype="multipart/form-data" class="slide-editor">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_slide">
                <div class="slide-fields">
                    <div class="form-row-2">
                        <label>Etiqueta<input type="text" name="badge" required placeholder="Ej. NUEVA FLOTA"></label>
                        <label>Orden<input type="number" name="sort_order" value="<?= count($slides) + 1 ?>"></label>
                    </div>
                    <label>Título<input type="text" name="title" required placeholder="Título impactante de aviación"></label>
                    <label>Subtítulo<textarea name="subtitle" rows="2" required placeholder="Descripción breve"></textarea></label>
                    <div class="form-row-2">
                        <label>Texto Botón<input type="text" name="cta_text" value="Ver más"></label>
                        <label>Enlace Botón<input type="text" name="cta_link" value="#tablas-tecnicas"></label>
                    </div>
                    <label>URL de imagen 4K (o deja vacío si subes archivo)<input type="text" name="image_url" value="assets/img/avion-vuelo.jpg"></label>
                    <label>Subir archivo de imagen<input type="file" name="slide_file" accept="image/jpeg,image/png,image/webp"></label>
                    <button type="submit" class="btn btn-amber btn-sm">Agregar al Carrusel</button>
                </div>
            </form>
        </div>

    <?php elseif ($activeTab === 'menu'): ?>
        <div class="admin-panel-card">
            <h2>Elementos del Menú Dinámico</h2>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Texto</th><th>Destino (Href)</th><th>Orden</th><th>Visible</th><th>Acciones</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($menus as $m): $fid = 'menu-form-' . (int)$m['id']; ?>
                            <tr>
                                <td><input form="<?= $fid ?>" type="text" name="label" value="<?= e($m['label']) ?>" required></td>
                                <td><input form="<?= $fid ?>" type="text" name="href" value="<?= e($m['href']) ?>" required></td>
                                <td><input form="<?= $fid ?>" type="number" name="sort_order" value="<?= (int)$m['sort_order'] ?>" style="width:72px"></td>
                                <td><input form="<?= $fid ?>" type="checkbox" name="is_visible" <?= $m['is_visible'] ? 'checked' : '' ?>></td>
                                <td class="inline-btns">
                                    <form id="<?= $fid ?>" method="POST" style="display:inline">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="save_menu">
                                        <input type="hidden" name="menu_id" value="<?= (int)$m['id'] ?>">
                                        <button type="submit" class="btn btn-primary btn-sm">Guardar</button>
                                    </form>
                                    <form method="POST" style="display:inline" onsubmit="return confirm('¿Eliminar este enlace?');">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="delete_menu">
                                        <input type="hidden" name="menu_id" value="<?= (int)$m['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Borrar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <h3 class="mt-2">Añadir Nuevo Enlace al Menú</h3>
            <form method="POST" class="form-inline-add">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_menu">
                <input type="text" name="label" required placeholder="Ej. Motores">
                <input type="text" name="href" required placeholder="Ej. #ingenieros">
                <input type="number" name="sort_order" value="<?= count($menus) + 1 ?>" style="width:80px">
                <label class="chk-inline"><input type="checkbox" name="is_visible" checked> Visible</label>
                <button type="submit" class="btn btn-amber btn-sm">Agregar</button>
            </form>
        </div>

    <?php elseif ($activeTab === 'tables'): ?>
        <div class="admin-panel-card">
            <h2>1. Tabla de Aeronaves Comerciales</h2>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Modelo</th><th>Categoría</th><th>Envergadura</th><th>Longitud</th><th>Alcance</th><th>MTOW</th><th>Motores</th><th>Acciones</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($aircraftRows as $a): $fid = 'air-' . (int)$a['id']; ?>
                            <tr>
                                <td><input form="<?= $fid ?>" type="text" name="model" value="<?= e($a['model']) ?>" required></td>
                                <td><input form="<?= $fid ?>" type="text" name="category" value="<?= e($a['category']) ?>" required></td>
                                <td><input form="<?= $fid ?>" type="text" name="wingspan" value="<?= e($a['wingspan']) ?>" required></td>
                                <td><input form="<?= $fid ?>" type="text" name="length_m" value="<?= e($a['length_m']) ?>" required></td>
                                <td><input form="<?= $fid ?>" type="text" name="max_range" value="<?= e($a['max_range']) ?>" required></td>
                                <td><input form="<?= $fid ?>" type="text" name="mtow" value="<?= e($a['mtow']) ?>" required></td>
                                <td><input form="<?= $fid ?>" type="text" name="engines" value="<?= e($a['engines']) ?>" required></td>
                                <td class="inline-btns">
                                    <form id="<?= $fid ?>" method="POST" style="display:inline">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="save_aircraft">
                                        <input type="hidden" name="row_id" value="<?= (int)$a['id'] ?>">
                                        <input type="hidden" name="sort_order" value="<?= (int)$a['sort_order'] ?>">
                                        <button type="submit" class="btn btn-primary btn-sm">Guardar</button>
                                    </form>
                                    <form method="POST" style="display:inline" onsubmit="return confirm('¿Eliminar esta aeronave?');">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="delete_aircraft">
                                        <input type="hidden" name="row_id" value="<?= (int)$a['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Borrar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <h3 class="mt-2">Agregar Aeronave</h3>
            <form method="POST" class="form-inline-add">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_aircraft">
                <input type="hidden" name="sort_order" value="<?= count($aircraftRows) + 1 ?>">
                <input type="text" name="model" required placeholder="Modelo (ej. A380-800)">
                <input type="text" name="category" required placeholder="Categoría">
                <input type="text" name="wingspan" required placeholder="Envergadura">
                <input type="text" name="length_m" required placeholder="Longitud">
                <input type="text" name="max_range" required placeholder="Alcance">
                <input type="text" name="mtow" required placeholder="MTOW">
                <input type="text" name="engines" required placeholder="Motores">
                <button type="submit" class="btn btn-amber btn-sm">Agregar</button>
            </form>

            <h2 class="mt-2">2. Tabla de Sistemas Internos (ATA)</h2>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Código ATA</th><th>Sistema</th><th>Componentes</th><th>Función Crítica</th><th>Acciones</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ataRows as $s): $fid = 'ata-' . (int)$s['id']; ?>
                            <tr>
                                <td><input form="<?= $fid ?>" type="text" name="ata_code" value="<?= e($s['ata_code']) ?>" required style="width:95px"></td>
                                <td><input form="<?= $fid ?>" type="text" name="system_name" value="<?= e($s['system_name']) ?>" required></td>
                                <td><input form="<?= $fid ?>" type="text" name="components" value="<?= e($s['components']) ?>" required></td>
                                <td><input form="<?= $fid ?>" type="text" name="critical_function" value="<?= e($s['critical_function']) ?>" required></td>
                                <td class="inline-btns">
                                    <form id="<?= $fid ?>" method="POST" style="display:inline">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="save_ata">
                                        <input type="hidden" name="row_id" value="<?= (int)$s['id'] ?>">
                                        <input type="hidden" name="sort_order" value="<?= (int)$s['sort_order'] ?>">
                                        <button type="submit" class="btn btn-primary btn-sm">Guardar</button>
                                    </form>
                                    <form method="POST" style="display:inline" onsubmit="return confirm('¿Eliminar este sistema ATA?');">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="delete_ata">
                                        <input type="hidden" name="row_id" value="<?= (int)$s['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Borrar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <h3 class="mt-2">Agregar Sistema ATA</h3>
            <form method="POST" class="form-inline-add">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_ata">
                <input type="hidden" name="sort_order" value="<?= count($ataRows) + 1 ?>">
                <input type="text" name="ata_code" required placeholder="Ej. ATA 23">
                <input type="text" name="system_name" required placeholder="Nombre del sistema">
                <input type="text" name="components" required placeholder="Componentes principales">
                <input type="text" name="critical_function" required placeholder="Función crítica">
                <button type="submit" class="btn btn-amber btn-sm">Agregar</button>
            </form>

            <h2 class="mt-2">3. Tabla de Licencias y Roles Aeronáuticos</h2>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Perfil / Licencia</th><th>Ámbito</th><th>Requisitos Clave</th><th>Responsabilidad Principal</th><th>Acciones</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($roleRows as $r): $fid = 'rol-' . (int)$r['id']; ?>
                            <tr>
                                <td><input form="<?= $fid ?>" type="text" name="profile_name" value="<?= e($r['profile_name']) ?>" required></td>
                                <td><input form="<?= $fid ?>" type="text" name="scope" value="<?= e($r['scope']) ?>" required></td>
                                <td><input form="<?= $fid ?>" type="text" name="requirements" value="<?= e($r['requirements']) ?>" required></td>
                                <td><input form="<?= $fid ?>" type="text" name="responsibility" value="<?= e($r['responsibility']) ?>" required></td>
                                <td class="inline-btns">
                                    <form id="<?= $fid ?>" method="POST" style="display:inline">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="save_role_row">
                                        <input type="hidden" name="row_id" value="<?= (int)$r['id'] ?>">
                                        <input type="hidden" name="sort_order" value="<?= (int)$r['sort_order'] ?>">
                                        <button type="submit" class="btn btn-primary btn-sm">Guardar</button>
                                    </form>
                                    <form method="POST" style="display:inline" onsubmit="return confirm('¿Eliminar esta licencia/rol?');">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="delete_role_row">
                                        <input type="hidden" name="row_id" value="<?= (int)$r['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Borrar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <h3 class="mt-2">Agregar Licencia o Rol</h3>
            <form method="POST" class="form-inline-add">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="save_role_row">
                <input type="hidden" name="sort_order" value="<?= count($roleRows) + 1 ?>">
                <input type="text" name="profile_name" required placeholder="Ej. Despachador de Vuelo">
                <input type="text" name="scope" required placeholder="Ámbito">
                <input type="text" name="requirements" required placeholder="Requisitos clave">
                <input type="text" name="responsibility" required placeholder="Responsabilidad principal">
                <button type="submit" class="btn btn-amber btn-sm">Agregar</button>
            </form>
        </div>

    <?php elseif ($activeTab === 'users'): ?>
        <div class="admin-panel-card">
            <h2>Usuarios Registrados</h2>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Nombre</th><th>Correo</th><th>Especialidad</th><th>Registro</th><th>Rol</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td><strong><?= e($u['name']) ?></strong></td>
                                <td><?= e($u['email']) ?></td>
                                <td><?= e($u['specialty']) ?></td>
                                <td><?= e($u['created_at']) ?></td>
                                <td>
                                    <form method="POST" class="inline-btns">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="action" value="update_role">
                                        <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                        <select name="role">
                                            <option value="user" <?= $u['role'] === 'user' ? 'selected' : '' ?>>Usuario</option>
                                            <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                        </select>
                                        <button type="submit" class="btn btn-primary btn-sm">Aplicar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</main>
</body>
</html>