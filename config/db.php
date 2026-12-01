<?php
declare(strict_types=1);

/**
 * Conexión inteligente multi-entorno:
 * 1) Heroku Postgres: detecta automáticamente la variable de entorno DATABASE_URL.
 * 2) XAMPP MySQL (opcional): si existe config/env.local.php con DB_DRIVER='mysql'.
 * 3) XAMPP SQLite (por defecto): funciona al instante en local sin configurar phpMyAdmin.
 */

if (file_exists(__DIR__ . '/env.local.php')) {
    require_once __DIR__ . '/env.local.php';
}

function get_db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $databaseUrl = getenv('DATABASE_URL');

    if ($databaseUrl && str_starts_with($databaseUrl, 'postgres')) {
        $parts = parse_url($databaseUrl);
        $host = $parts['host'] ?? '127.0.0.1';
        $port = $parts['port'] ?? 5432;
        $user = $parts['user'] ?? '';
        $pass = $parts['pass'] ?? '';
        $dbName = ltrim($parts['path'] ?? '', '/');
        $dsn = "pgsql:host={$host};port={$port};dbname={$dbName};sslmode=require";
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    } elseif (defined('DB_DRIVER') && DB_DRIVER === 'mysql') {
        $host = defined('DB_HOST') ? DB_HOST : '127.0.0.1';
        $dbName = defined('DB_NAME') ? DB_NAME : 'aerovanguard';
        $user = defined('DB_USER') ? DB_USER : 'root';
        $pass = defined('DB_PASS') ? DB_PASS : '';
        $dsn = "mysql:host={$host};dbname={$dbName};charset=utf8mb4";
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    } else {
        $dataDir = dirname(__DIR__) . '/data';
        if (!is_dir($dataDir)) {
            mkdir($dataDir, 0775, true);
        }
        $dbPath = $dataDir . '/aerovanguard.sqlite';
        $pdo = new PDO('sqlite:' . $dbPath, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }

    init_schema_and_seed($pdo);
    return $pdo;
}

function init_schema_and_seed(PDO $pdo): void {
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    $pk = match ($driver) {
        'pgsql' => 'SERIAL PRIMARY KEY',
        'mysql' => 'INT AUTO_INCREMENT PRIMARY KEY',
        default => 'INTEGER PRIMARY KEY AUTOINCREMENT',
    };

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id {$pk},
            name VARCHAR(120) NOT NULL,
            email VARCHAR(160) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            specialty VARCHAR(120) DEFAULT 'Entusiasta de la Aviación',
            role VARCHAR(20) NOT NULL DEFAULT 'user',
            created_at VARCHAR(40) NOT NULL
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS site_content (
            content_key VARCHAR(100) PRIMARY KEY,
            section_group VARCHAR(60) NOT NULL,
            label VARCHAR(160) NOT NULL,
            content_type VARCHAR(20) NOT NULL DEFAULT 'text',
            content_value TEXT NOT NULL
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS carousel_slides (
            id {$pk},
            badge VARCHAR(80) NOT NULL,
            title VARCHAR(200) NOT NULL,
            subtitle TEXT NOT NULL,
            image_url TEXT NOT NULL,
            cta_text VARCHAR(80) DEFAULT 'Explorar',
            cta_link VARCHAR(160) DEFAULT '#anatomia-exterior',
            sort_order INT NOT NULL DEFAULT 0
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS menu_items (
            id {$pk},
            label VARCHAR(80) NOT NULL,
            href VARCHAR(160) NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_visible INT NOT NULL DEFAULT 1
        )
    ");

    // Seed usuarios por defecto si está vacío
    $userCount = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    if ($userCount === 0) {
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, specialty, role, created_at) VALUES (?, ?, ?, ?, ?, ?)");
        $now = date('Y-m-d H:i:s');
        $stmt->execute([
            'Administrador AeroVanguard',
            'admin@aerovanguard.com',
            password_hash('AdminAero2026!', PASSWORD_DEFAULT),
            'Ingeniero Aeronáutico Jefe',
            'admin',
            $now,
        ]);
        $stmt->execute([
            'Cap. Sofía Mendoza',
            'piloto@aerovanguard.com',
            password_hash('Piloto2026!', PASSWORD_DEFAULT),
            'Piloto Comercial ATPL',
            'user',
            $now,
        ]);
    }

    // Seed menú dinámico
    $menuCount = (int)$pdo->query("SELECT COUNT(*) FROM menu_items")->fetchColumn();
    if ($menuCount === 0) {
        $items = [
            ['Inicio', '#inicio', 1],
            ['Pilotos', '#pilotos', 2],
            ['Ingeniería', '#ingenieros', 3],
            ['Anatomía Exterior', '#anatomia-exterior', 4],
            ['Anatomía Interior', '#anatomia-interior', 5],
            ['Tablas Técnicas', '#tablas-tecnicas', 6],
            ['Checklists', '#listas-tecnicas', 7],
        ];
        $stmt = $pdo->prepare("INSERT INTO menu_items (label, href, sort_order, is_visible) VALUES (?, ?, ?, 1)");
        foreach ($items as $it) {
            $stmt->execute($it);
        }
    }

    // Seed carrusel 4K
    $slideCount = (int)$pdo->query("SELECT COUNT(*) FROM carousel_slides")->fetchColumn();
    if ($slideCount === 0) {
        $slides = [
            [
                'AERODINÁMICA Y VUELO COMERCIAL',
                'Domina la Ingeniería y Operación de Aeronaves Modernas',
                'Explora cómo se compone un avión comercial por fuera y por dentro: desde la sustentación en las alas hasta los sistemas hidráulicos, aviónica y turbinas turbofán.',
                'assets/img/avion-vuelo.jpg',
                'Ver Anatomía Exterior',
                '#anatomia-exterior',
                1,
            ],
            [
                'CABINA DE MANDO (GLASS COCKPIT)',
                'Pilotos Profesionales y Sistemas de Navegación EFIS',
                'Conoce la operación en cabina, pantallas PFD/ND, gestión de vuelo FMS, piloto automático y protocolos CRM que garantizan la seguridad aérea.',
                'assets/img/cabina-pilotos.jpg',
                'Sección de Pilotos',
                '#pilotos',
                2,
            ],
            [
                'INGENIERÍA AERONÁUTICA Y PROPULSIÓN',
                'Motores Turbofán de Alto Índice de Derivación',
                'Descubre el trabajo de los ingenieros aeronáuticos en mantenimiento MRO, inspección de álabes de titanio, materiales compuestos y certificación.',
                'assets/img/ingenieros-turbina.jpg',
                'Ver Ingeniería',
                '#ingenieros',
                3,
            ],
            [
                'ESTRUCTURA EXTERIOR COMPLETA',
                'Cada Superficie de Control y Componente Externo',
                'Radomo, fuselaje presurizado, flaps, slats, alerones, spoilers, winglets, empenaje y tren de aterrizaje retráctil explicados al detalle.',
                'assets/img/avion-exterior.jpg',
                'Explorar Exterior',
                '#anatomia-exterior',
                4,
            ],
            [
                'CORTE INTERNO Y SISTEMAS',
                'Anatomía Interna: Cuadernas, Tanques, Aviónica y APU',
                'Adéntrate en la estructura semimonocasco, la bahía de aviónica, las bodegas de carga, los tanques integrales en alas y la unidad auxiliar APU.',
                'assets/img/avion-corte-interno.jpg',
                'Explorar Interior',
                '#anatomia-interior',
                5,
            ],
        ];
        $stmt = $pdo->prepare("INSERT INTO carousel_slides (badge, title, subtitle, image_url, cta_text, cta_link, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)");
        foreach ($slides as $s) {
            $stmt->execute($s);
        }
    }

    // Seed contenidos editables (textos e imágenes de secciones)
    $contentCount = (int)$pdo->query("SELECT COUNT(*) FROM site_content")->fetchColumn();
    if ($contentCount === 0) {
        $defaults = [
            ['site_name', 'general', 'Nombre del Sitio', 'text', 'AeroVanguard'],
            ['site_tagline', 'general', 'Subtítulo del Portal', 'text', 'Portal Técnico de Aviación, Pilotos e Ingeniería Aeronáutica'],
            ['notice_banner', 'general', 'Cuadro de Aviso Técnico Superior', 'textarea', 'Guía técnica integral: arquitectura exterior, sistemas internos por capítulo ATA, operación de cabina y mantenimiento aeronáutico. Todo el contenido e imágenes son editables desde el Panel de Administrador.'],

            ['pilots_title', 'pilotos', 'Título Sección Pilotos', 'text', 'Pilotos Profesionales y Operación en Cabina'],
            ['pilots_intro', 'pilotos', 'Texto Principal Pilotos', 'textarea', 'El piloto comercial coordina la seguridad integral del vuelo, integrando aerodinámica aplicada, meteorología, navegación instrumental (IFR), gestión de recursos de cabina (CRM) y toma de decisiones bajo estándares internacionales OACI.'],
            ['pilots_box_title', 'pilotos', 'Cuadro de Texto Pilotos (Título)', 'text', 'Principio de Control en 3 Ejes'],
            ['pilots_box_body', 'pilotos', 'Cuadro de Texto Pilotos (Contenido)', 'textarea', 'El control de la aeronave se ejecuta alrededor de tres ejes que convergen en el centro de gravedad: Alabeo (Roll) controlado por los alerones, Cabeceo (Pitch) controlado por el timón de profundidad, y Guiñada (Yaw) controlada por el timón de dirección.'],
            ['pilots_image', 'pilotos', 'Imagen Sección Pilotos', 'image', 'assets/img/cabina-pilotos.jpg'],

            ['engineers_title', 'ingenieros', 'Título Sección Ingenieros', 'text', 'Ingeniería Aeronáutica, Estructuras y Propulsión'],
            ['engineers_intro', 'ingenieros', 'Texto Principal Ingenieros', 'textarea', 'Los ingenieros aeronáuticos diseñan, simulan, certifican y mantienen cada subsistema del avión: desde la aerodinámica transónica y compuestos de fibra de carbono hasta los ciclos termodinámicos Brayton de los motores turbofán y la redundancia de sistemas fly-by-wire.'],
            ['engineers_box_title', 'ingenieros', 'Cuadro de Texto Ingeniería (Título)', 'text', 'Ecuación Fundamental de Sustentación'],
            ['engineers_box_body', 'ingenieros', 'Cuadro de Texto Ingeniería (Contenido)', 'textarea', 'L = ½ · ρ · v² · S · CL — Donde ρ es la densidad del aire, v la velocidad relativa del flujo, S la superficie alar y CL el coeficiente de sustentación determinado por el perfil aerodinámico y el ángulo de ataque.'],
            ['engineers_image', 'ingenieros', 'Imagen Sección Ingenieros', 'image', 'assets/img/ingenieros-turbina.jpg'],

            ['exterior_title', 'exterior', 'Título Anatomía Exterior', 'text', 'Cómo se Compone un Avión por Fuera'],
            ['exterior_intro', 'exterior', 'Introducción Anatomía Exterior', 'textarea', 'Cada milímetro exterior de un avión comercial responde a criterios de eficiencia aerodinámica, resistencia estructural y control en todas las fases del vuelo: rodaje, despegue, crucero y aterrizaje.'],
            ['exterior_image', 'exterior', 'Imagen Principal Exterior', 'image', 'assets/img/avion-exterior.jpg'],

            ['interior_title', 'interior', 'Título Anatomía Interior', 'text', 'Cómo se Compone un Avión por Dentro'],
            ['interior_intro', 'interior', 'Introducción Anatomía Interior', 'textarea', 'Debajo del revestimiento de aluminio-litio y fibra de carbono late una red redundante de estructuras semimonocasco, sistemas hidráulicos de alta presión, generación eléctrica, presurización ambiental y computadoras de vuelo.'],
            ['interior_image', 'interior', 'Imagen Principal Interior (Corte)', 'image', 'assets/img/avion-corte-interno.jpg'],

            ['footer_text', 'general', 'Texto de Pie de Página', 'text', 'AeroVanguard · Portal Académico y Profesional de Aviación · Listo para XAMPP, GitHub y Heroku.'],
        ];
        $stmt = $pdo->prepare("INSERT INTO site_content (content_key, section_group, label, content_type, content_value) VALUES (?, ?, ?, ?, ?)");
        foreach ($defaults as $row) {
            $stmt->execute($row);
        }
    }

    // Tablas técnicas editables desde el Panel de Administrador
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS aircraft_models (
            id {$pk},
            model VARCHAR(140) NOT NULL,
            category VARCHAR(120) NOT NULL,
            wingspan VARCHAR(60) NOT NULL,
            length_m VARCHAR(60) NOT NULL,
            max_range VARCHAR(60) NOT NULL,
            mtow VARCHAR(60) NOT NULL,
            engines VARCHAR(160) NOT NULL,
            sort_order INT NOT NULL DEFAULT 0
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS ata_systems (
            id {$pk},
            ata_code VARCHAR(40) NOT NULL,
            system_name VARCHAR(140) NOT NULL,
            components TEXT NOT NULL,
            critical_function TEXT NOT NULL,
            sort_order INT NOT NULL DEFAULT 0
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS aviation_roles (
            id {$pk},
            profile_name VARCHAR(140) NOT NULL,
            scope VARCHAR(120) NOT NULL,
            requirements TEXT NOT NULL,
            responsibility TEXT NOT NULL,
            sort_order INT NOT NULL DEFAULT 0
        )
    ");

    if ((int)$pdo->query("SELECT COUNT(*) FROM aircraft_models")->fetchColumn() === 0) {
        $rows = [
            ['Airbus A320neo', 'Pasillo único', '35.80 m', '37.57 m', '6,300 km', '79.0 t', 'CFM LEAP-1A / PW1100G', 1],
            ['Boeing 737 MAX 8', 'Pasillo único', '35.92 m', '39.52 m', '6,570 km', '82.2 t', 'CFM LEAP-1B', 2],
            ['Boeing 787-9 Dreamliner', 'Cuerpo ancho (CFRP)', '60.12 m', '62.81 m', '14,010 km', '254.0 t', 'GEnx-1B / Trent 1000', 3],
            ['Airbus A350-900', 'Cuerpo ancho (CFRP)', '64.75 m', '66.80 m', '15,372 km', '280.0 t', 'Rolls-Royce Trent XWB', 4],
        ];
        $st = $pdo->prepare("INSERT INTO aircraft_models (model, category, wingspan, length_m, max_range, mtow, engines, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($rows as $r) {
            $st->execute($r);
        }
    }

    if ((int)$pdo->query("SELECT COUNT(*) FROM ata_systems")->fetchColumn() === 0) {
        $rows = [
            ['ATA 21', 'Aire Acondicionado y Presurización', 'Packs, válvulas outflow, filtros HEPA', 'Mantener oxígeno, temperatura y presión habitable en crucero', 1],
            ['ATA 24', 'Energía Eléctrica', 'Generadores IDG, buses AC/DC, baterías, RAT', 'Alimentar aviónica, iluminación, bombas y controles fly-by-wire', 2],
            ['ATA 27', 'Controles de Vuelo', 'Alerones, elevadores, timón, flaps, slats, spoilers', 'Controlar alabeo, cabeceo, guiñada y perfil de sustentación', 3],
            ['ATA 28', 'Combustible', 'Tanques integrales alares, bombas, crossfeed, NGS', 'Almacenar, equilibrar y suministrar Jet A-1 a los motores', 4],
            ['ATA 29', 'Energía Hidráulica', '3 circuitos independientes (3000–5000 PSI), PTU', 'Accionar superficies pesadas, tren de aterrizaje y frenos', 5],
            ['ATA 32', 'Tren de Aterrizaje', 'Amortiguadores oleoneumáticos, frenos de carbono, antiskid', 'Soportar impacto, dirección en pista y desaceleración segura', 6],
            ['ATA 34', 'Navegación y Aviónica', 'IRS, GPS, VOR/ILS, TCAS, GPWS, radar meteorológico', 'Posicionamiento preciso, alerta de tráfico y terreno', 7],
            ['ATA 49', 'Unidad de Potencia Auxiliar (APU)', 'Turbina trasera, generador auxiliar, sangrado neumático', 'Autonomía eléctrica/neumática en tierra y arranque de motores', 8],
            ['ATA 71–72', 'Planta Motriz (Motores)', 'Fan, compresores, cámara combustión, turbinas, FADEC', 'Generar empuje principal, potencia eléctrica y aire neumático', 9],
        ];
        $st = $pdo->prepare("INSERT INTO ata_systems (ata_code, system_name, components, critical_function, sort_order) VALUES (?, ?, ?, ?, ?)");
        foreach ($rows as $r) {
            $st->execute($r);
        }
    }

    if ((int)$pdo->query("SELECT COUNT(*) FROM aviation_roles")->fetchColumn() === 0) {
        $rows = [
            ['PPL (Piloto Privado)', 'Aviación General', 'Teoría aeronáutica + mín. 40–45 h de vuelo', 'Vuelo no remunerado en aeronaves monomotor/visual (VFR)', 1],
            ['CPL (Piloto Comercial)', 'Operación Comercial', 'Habilitación IFR, multimotor y ~200 h de vuelo', 'Primer oficial en aerolíneas, vuelos chárter o carga', 2],
            ['ATPL (Transporte de Línea Aérea)', 'Aerolíneas Comerciales', '1,500 h totales + exámenes teóricos y de simulador', 'Comandante / Capitán de aeronaves comerciales multipiloto', 3],
            ['Ingeniero Aeronáutico / MRO', 'Diseño y Mantenimiento', 'Grado en Ingeniería + licencia de mantenimiento/certificación', 'Diseño estructural, aerodinámica, aviónica y liberación a servicio', 4],
        ];
        $st = $pdo->prepare("INSERT INTO aviation_roles (profile_name, scope, requirements, responsibility, sort_order) VALUES (?, ?, ?, ?, ?)");
        foreach ($rows as $r) {
            $st->execute($r);
        }
    }
}

function get_all_content(PDO $pdo): array {
    $rows = $pdo->query("SELECT content_key, content_value FROM site_content")->fetchAll();
    $map = [];
    foreach ($rows as $r) {
        $map[$r['content_key']] = $r['content_value'];
    }
    return $map;
}