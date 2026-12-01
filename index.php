<?php
declare(strict_types=1);
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth.php';

$pdo = get_db();
$c = get_all_content($pdo);
$slides = $pdo->query("SELECT * FROM carousel_slides ORDER BY sort_order ASC, id ASC")->fetchAll();
$menuItems = $pdo->query("SELECT * FROM menu_items WHERE is_visible = 1 ORDER BY sort_order ASC, id ASC")->fetchAll();
$aircraftRows = $pdo->query("SELECT * FROM aircraft_models ORDER BY sort_order ASC, id ASC")->fetchAll();
$ataRows = $pdo->query("SELECT * FROM ata_systems ORDER BY sort_order ASC, id ASC")->fetchAll();
$roleRows = $pdo->query("SELECT * FROM aviation_roles ORDER BY sort_order ASC, id ASC")->fetchAll();
$user = current_user();

$siteName = $c['site_name'] ?? 'AeroVanguard';
$siteTagline = $c['site_tagline'] ?? 'Portal Técnico de Aviación';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($siteName) ?> — <?= e($siteTagline) ?></title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>

<!-- MENÚ DINÁMICO SUPERIOR -->
<header class="navbar" id="topNav">
    <div class="container nav-inner">
        <a href="#inicio" class="brand">
            <img src="img/logo.jpeg" alt="Logo AeroVanguard" class="brand-logo">
            <span>
                <strong><?= e($siteName) ?></strong>
                <small>AVIATION &amp; AEROSPACE</small>
            </span>
        </a>

        <button class="nav-toggle" id="navToggle" aria-label="Abrir menú" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>

        <nav class="nav-links" id="navLinks">
            <?php foreach ($menuItems as $item): ?>
                <a href="<?= e($item['href']) ?>" class="nav-link"><?= e($item['label']) ?></a>
            <?php endforeach; ?>

            <div class="nav-auth">
                <?php if ($user): ?>
                    <span class="user-pill" title="<?= e($user['specialty']) ?>">
                        <?= e($user['name']) ?>
                    </span>
                    <?php if (is_admin()): ?>
                        <a href="admin.php" class="btn btn-amber btn-sm">Panel Admin</a>
                    <?php endif; ?>
                    <a href="logout.php" class="btn btn-outline btn-sm">Salir</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-outline btn-sm">Iniciar sesión</a>
                    <a href="register.php" class="btn btn-primary btn-sm">Crear cuenta</a>
                <?php endif; ?>
            </div>
        </nav>
    </div>
</header>

<!-- CARRUSEL DE IMÁGENES 4K -->
<section class="hero-carousel" id="inicio" aria-label="Galería destacada de aviación">
    <div class="carousel-track" id="carouselTrack">
        <?php foreach ($slides as $idx => $slide): ?>
            <article class="carousel-slide <?= $idx === 0 ? 'is-active' : '' ?>" data-index="<?= $idx ?>">
                <img src="<?= e($slide['image_url']) ?>" alt="<?= e($slide['title']) ?>" class="carousel-img">
                <div class="carousel-overlay"></div>
                <div class="container carousel-content">
                    <span class="badge"><?= e($slide['badge']) ?></span>
                    <h1><?= e($slide['title']) ?></h1>
                    <p><?= e($slide['subtitle']) ?></p>
                    <div class="carousel-actions">
                        <a href="<?= e($slide['cta_link']) ?>" class="btn btn-primary"><?= e($slide['cta_text']) ?></a>
                        <button type="button" class="btn btn-outline lightbox-trigger"
                                data-img="<?= e($slide['image_url']) ?>"
                                data-caption="<?= e($slide['title']) ?>">
                            Ver imagen completa
                        </button>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <button class="carousel-btn prev" id="carouselPrev" aria-label="Diapositiva anterior">&#10094;</button>
    <button class="carousel-btn next" id="carouselNext" aria-label="Siguiente diapositiva">&#10095;</button>

    <div class="carousel-dots" id="carouselDots">
        <?php foreach ($slides as $idx => $slide): ?>
            <button type="button" class="dot <?= $idx === 0 ? 'is-active' : '' ?>"
                    data-slide="<?= $idx ?>" aria-label="Ir a diapositiva <?= $idx + 1 ?>"></button>
        <?php endforeach; ?>
    </div>
</section>

<!-- CUADRO DE TEXTO INFORMATIVO SUPERIOR -->
<section class="notice-strip">
    <div class="container">
        <div class="callout-box callout-info">
            <div class="callout-label">BOLETÍN TÉCNICO · NOTAM DEL PORTAL</div>
            <p><?= e($c['notice_banner'] ?? '') ?></p>
        </div>
    </div>
</section>

<!-- SECCIÓN PILOTOS -->
<section class="section" id="pilotos">
    <div class="container split-grid">
        <div class="split-text">
            <span class="section-kicker">OPERACIONES DE VUELO</span>
            <h2><?= e($c['pilots_title'] ?? 'Pilotos Profesionales') ?></h2>
            <p class="lead"><?= e($c['pilots_intro'] ?? '') ?></p>

            <div class="callout-box callout-amber">
                <div class="callout-label"><?= e($c['pilots_box_title'] ?? '') ?></div>
                <p><?= e($c['pilots_box_body'] ?? '') ?></p>
            </div>

            <ul class="tech-list">
                <li><strong>Cabina Glass Cockpit (EFIS):</strong> Pantallas PFD (actitud, velocidad, altitud), ND (navegación y radar meteorológico) y ECAM/EICAS (diagnóstico de motores y sistemas).</li>
                <li><strong>Gestión de Vuelo (FMS / MCDU):</strong> Programación de ruta, cálculo de combustible, perfil vertical VNAV y velocidades críticas V1, VR y V2.</li>
                <li><strong>Fases Críticas de Operación:</strong> Planificación prevuelo, rodaje, despegue, ascenso, crucero, descenso, aproximación ILS/RNAV y aterrizaje.</li>
                <li><strong>CRM y Factores Humanos:</strong> Comunicación estandarizada, listas de verificación cruzadas (cross-check) y toma de decisiones bajo presión.</li>
            </ul>
        </div>
        <div class="split-media">
            <figure class="media-card">
                <img src="<?= e($c['pilots_image'] ?? 'assets/img/cabina-pilotos.jpg') ?>"
                     alt="Cabina de pilotos moderna"
                     class="lightbox-trigger"
                     data-img="<?= e($c['pilots_image'] ?? 'assets/img/cabina-pilotos.jpg') ?>"
                     data-caption="Cabina de mando Glass Cockpit — Operación de pilotos comerciales">
                <figcaption>Cabina de mando moderna (Glass Cockpit). Haz clic en la foto para ampliar.</figcaption>
            </figure>
        </div>
    </div>
</section>

<!-- SECCIÓN INGENIEROS AERONÁUTICOS -->
<section class="section section-alt" id="ingenieros">
    <div class="container split-grid split-reverse">
        <div class="split-media">
            <figure class="media-card">
                <img src="<?= e($c['engineers_image'] ?? 'assets/img/ingenieros-turbina.jpg') ?>"
                     alt="Ingenieros aeronáuticos inspeccionando turbina turbofán"
                     class="lightbox-trigger"
                     data-img="<?= e($c['engineers_image'] ?? 'assets/img/ingenieros-turbina.jpg') ?>"
                     data-caption="Ingenieros aeronáuticos en mantenimiento MRO de motor turbofán">
                <figcaption>Inspección MRO de motor turbofán de alto índice de derivación.</figcaption>
            </figure>
        </div>
        <div class="split-text">
            <span class="section-kicker">INGENIERÍA Y DISEÑO AEROESPACIAL</span>
            <h2><?= e($c['engineers_title'] ?? 'Ingeniería Aeronáutica') ?></h2>
            <p class="lead"><?= e($c['engineers_intro'] ?? '') ?></p>

            <div class="callout-box callout-cyan">
                <div class="callout-label"><?= e($c['engineers_box_title'] ?? '') ?></div>
                <p class="mono-highlight"><?= e($c['engineers_box_body'] ?? '') ?></p>
            </div>

            <ul class="tech-list">
                <li><strong>Aerodinámica y CFD:</strong> Optimización de perfiles supercríticos, reducción de resistencia inducida mediante winglets y análisis de flujo transónico (Mach 0.78–0.85).</li>
                <li><strong>Estructuras y Materiales Compuestos:</strong> Aleaciones aluminio-litio, titanio en zonas térmicas y polímeros reforzados con fibra de carbono (CFRP) para reducir peso y fatiga.</li>
                <li><strong>Propulsión Turbofán:</strong> Compresor de baja y alta presión, cámara de combustión anular, turbina de alta energía y relación de derivación (bypass ratio) superior a 10:1.</li>
                <li><strong>Mantenimiento MRO (Checks A, B, C y D):</strong> Ensayos no destructivos (ultrasonido, corrientes de Eddy), trazabilidad de componentes y cumplimiento EASA/FAA/AFAC.</li>
            </ul>
        </div>
    </div>
</section>

<!-- ANATOMÍA EXTERIOR DEL AVIÓN -->
<section class="section" id="anatomia-exterior">
    <div class="container">
        <div class="section-header">
            <span class="section-kicker">ESTRUCTURA EXTERNA COMPLETA</span>
            <h2><?= e($c['exterior_title'] ?? 'Cómo se Compone un Avión por Fuera') ?></h2>
            <p class="lead"><?= e($c['exterior_intro'] ?? '') ?></p>
        </div>

        <figure class="banner-media">
            <img src="<?= e($c['exterior_image'] ?? 'assets/img/avion-exterior.jpg') ?>"
                 alt="Anatomía exterior de un avión comercial"
                 class="lightbox-trigger"
                 data-img="<?= e($c['exterior_image'] ?? 'assets/img/avion-exterior.jpg') ?>"
                 data-caption="Anatomía exterior completa de una aeronave comercial bimotor">
            <figcaption>Vista exterior de tres cuartos: radomo, cabina, fuselaje, alas, góndolas turbofán, winglets, empenaje y tren de aterrizaje.</figcaption>
        </figure>

        <div class="card-grid">
            <article class="info-card">
                <span class="card-tag">01 · PROA</span>
                <h3>Radomo y Sensores Externos</h3>
                <p>Cono dieléctrico de fibra de vidrio en la nariz que protege la antena del radar meteorológico y el sistema ILS. A sus costados se ubican los <strong>tubos Pitot</strong> (velocidad aérea), tomas estáticas (altitud) y sensores de ángulo de ataque (AoA).</p>
            </article>
            <article class="info-card">
                <span class="card-tag">02 · CUERPO CENTRAL</span>
                <h3>Fuselaje Presurizado</h3>
                <p>Estructura aerodinámica tubular que aloja cabina de mando, pasajeros y carga. Incluye puertas de embarque tipo tapón (plug doors), salidas de emergencia sobre alas, ventanas multicapa de acrílico y antenas VHF/SATCOM/GPS.</p>
            </article>
            <article class="info-card">
                <span class="card-tag">03 · SUSTENTACIÓN</span>
                <h3>Alas, Winglets y Dispositivos Hipersustentadores</h3>
                <p>Generan la fuerza de sustentación. En el borde de ataque incorporan <strong>slats</strong> y sistemas antihielo; en el borde de salida llevan <strong>flaps</strong> (aumentan sustentación en despegue/aterrizaje), <strong>alerones</strong> y <strong>spoilers/aerofrenos</strong>. En las puntas, los <strong>winglets</strong> reducen vórtices y ahorro de combustible.</p>
            </article>
            <article class="info-card">
                <span class="card-tag">04 · PROPULSIÓN</span>
                <h3>Góndolas, Pilones y Motores Turbofán</h3>
                <p>Sujetos a las alas mediante pilones estructurales fusibles. Incluyen toma de aire con antihielo térmico, fan frontal de gran diámetro, núcleo compresor-turbina y <strong>reversores de empuje</strong> para frenar tras el aterrizaje.</p>
            </article>
            <article class="info-card">
                <span class="card-tag">05 · COLA</span>
                <h3>Empenaje (Estabilizadores y Timones)</h3>
                <p>Garantiza la estabilidad direccional y longitudinal. El <strong>estabilizador vertical</strong> porta el <strong>timón de dirección (rudder)</strong> para controlar la guiñada; el <strong>estabilizador horizontal</strong> (THS ajustable) porta los <strong>timones de profundidad (elevators)</strong> para el cabeceo.</p>
            </article>
            <article class="info-card">
                <span class="card-tag">06 · SOPORTE EN TIERRA</span>
                <h3>Tren de Aterrizaje Retráctil</h3>
                <p>Configuración triciclo (tren de nariz direccionable + trenes principales bajo las alas). Equipa amortiguadores oleoneumáticos de nitrógeno/aceite, neumáticos inflados con nitrógeno y frenos multidisco de carbono con sistema antiskid.</p>
            </article>
        </div>
    </div>
</section>

<!-- ANATOMÍA INTERIOR DEL AVIÓN -->
<section class="section section-alt" id="anatomia-interior">
    <div class="container">
        <div class="section-header">
            <span class="section-kicker">INGENIERÍA INTERNA Y SUBSISTEMAS</span>
            <h2><?= e($c['interior_title'] ?? 'Cómo se Compone un Avión por Dentro') ?></h2>
            <p class="lead"><?= e($c['interior_intro'] ?? '') ?></p>
        </div>

        <figure class="banner-media">
            <img src="<?= e($c['interior_image'] ?? 'assets/img/avion-corte-interno.jpg') ?>"
                 alt="Corte técnico interno de un avión comercial"
                 class="lightbox-trigger"
                 data-img="<?= e($c['interior_image'] ?? 'assets/img/avion-corte-interno.jpg') ?>"
                 data-caption="Corte interno estructural: cabina, cuadernas, tanques alares, bodega y APU">
            <figcaption>Visualización interna: estructura semimonocasco, cabina, bodegas, tanques integrales en alas y APU en cola.</figcaption>
        </figure>

        <!-- PESTAÑAS INTERACTIVAS DE SISTEMAS INTERNOS -->
        <div class="tabs-wrapper" id="interiorTabs">
            <div class="tabs-nav" role="tablist">
                <button type="button" class="tab-btn is-active" data-tab="estructura">Estructura Semimonocasco</button>
                <button type="button" class="tab-btn" data-tab="cabina-carga">Cabina, Presurización y Carga</button>
                <button type="button" class="tab-btn" data-tab="combustible-hidraulica">Combustible e Hidráulica</button>
                <button type="button" class="tab-btn" data-tab="avionica-apu">Aviónica, Eléctrico y APU</button>
            </div>

            <div class="tab-panel is-active" id="tab-estructura">
                <div class="card-grid card-grid-2">
                    <div class="info-card">
                        <h3>Esqueleto del Fuselaje</h3>
                        <ul class="tech-list">
                            <li><strong>Cuadernas (Frames/Formers):</strong> Anillos transversales que dan la sección circular resistente a la presurización.</li>
                            <li><strong>Larguerillos (Stringers):</strong> Perfiles longitudinales que absorben esfuerzos de flexión y compresión.</li>
                            <li><strong>Mamparos de Presión (Bulkheads):</strong> Domos delantero y trasero que sellan la cabina presurizada frente al vacío exterior.</li>
                            <li><strong>Revestimiento (Skin):</strong> Paneles metálicos o de fibra de carbono remachados/curados que soportan cargas cortantes.</li>
                        </ul>
                    </div>
                    <div class="info-card">
                        <h3>Estructura Interna del Ala</h3>
                        <ul class="tech-list">
                            <li><strong>Largueros (Spars):</strong> Vigas principales (delantera y trasera) que soportan todo el peso del avión en vuelo.</li>
                            <li><strong>Costillas (Ribs):</strong> Dan forma al perfil aerodinámico y transfieren las cargas del revestimiento a los largueros.</li>
                            <li><strong>Caja Central Alar (Center Wing Box):</strong> Unión reforzada donde las alas se integran al fuselaje y almacenan combustible.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="tab-panel" id="tab-cabina-carga">
                <div class="card-grid card-grid-2">
                    <div class="info-card">
                        <h3>Cabina de Pasajeros y Sistema Ambiental (ECS)</h3>
                        <ul class="tech-list">
                            <li><strong>Presurización:</strong> Mantiene una altitud de cabina equivalente a 6,000–8,000 pies aunque el avión vuele a 39,000 pies, regulada por la válvula de descarga (outflow valve).</li>
                            <li><strong>Packs de Aire y Filtros HEPA:</strong> Aire sangrado de motores (o compresores eléctricos en el B787) enfriado, filtrado y renovado cada 2–3 minutos.</li>
                            <li><strong>Seguridad en Cabina:</strong> Generadores químicos de oxígeno de emergencia, toboganes-balsa inflables y compartimentos superiores.</li>
                        </ul>
                    </div>
                    <div class="info-card">
                        <h3>Cubierta Inferior: Bodegas y Bahía E&amp;E</h3>
                        <ul class="tech-list">
                            <li><strong>Bahía de Aviónica (E&amp;E Bay):</strong> Ubicada debajo de la cabina de pilotos; aloja computadoras de vuelo, radios, transpondedores y racks de enfriamiento.</li>
                            <li><strong>Bodegas de Carga (Delantera y Trasera):</strong> Compartimentos presurizados con sistemas de rodillos para contenedores ULD, detección de humo y extintores de halón.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="tab-panel" id="tab-combustible-hidraulica">
                <div class="card-grid card-grid-2">
                    <div class="info-card">
                        <h3>Sistema de Combustible (Jet A-1)</h3>
                        <ul class="tech-list">
                            <li><strong>Tanques Integrales:</strong> El interior sellado de las alas y la caja central actúa como depósito, reduciendo esfuerzos de flexión en las alas.</li>
                            <li><strong>Bombas y Alimentación Cruzada (Crossfeed):</strong> Permiten equilibrar el centro de gravedad (CG) y alimentar cualquier motor desde cualquier tanque.</li>
                            <li><strong>Sistema de Gas Inerte (NGS):</strong> Inyecta aire enriquecido con nitrógeno para reducir oxígeno en tanques y evitar ignición.</li>
                        </ul>
                    </div>
                    <div class="info-card">
                        <h3>Sistemas Hidráulicos Redundantes</h3>
                        <ul class="tech-list">
                            <li><strong>Triple Redundancia (ej. Verde, Azul, Amarillo):</strong> Circuitos independientes a 3,000–5,000 PSI que accionan superficies de vuelo, flaps, tren de aterrizaje y frenos.</li>
                            <li><strong>PTU (Power Transfer Unit):</strong> Transfiere presión mecánica entre circuitos sin mezclar fluido hidráulico si falla una bomba.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="tab-panel" id="tab-avionica-apu">
                <div class="card-grid card-grid-2">
                    <div class="info-card">
                        <h3>Sistema Eléctrico y Emergencia</h3>
                        <ul class="tech-list">
                            <li><strong>Generadores IDG:</strong> Acoplados a cada motor principal, suministran corriente alterna trifásica de 115V / 400 Hz.</li>
                            <li><strong>RAT (Ram Air Turbine):</strong> Pequeña hélice retráctil bajo el fuselaje que se despliega automáticamente en emergencia total para generar energía eléctrica e hidráulica vital.</li>
                        </ul>
                    </div>
                    <div class="info-card">
                        <h3>APU y Registradores de Vuelo (Cajas Negras)</h3>
                        <ul class="tech-list">
                            <li><strong>APU (Auxiliary Power Unit):</strong> Pequeña turbina en el cono de cola que proporciona electricidad y aire acondicionado en tierra y permite arrancar los motores principales.</li>
                            <li><strong>FDR y CVR:</strong> Registrador de datos de vuelo y grabador de voz de cabina, pintados en naranja internacional y blindados en la cola trasera.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- TABLAS TÉCNICAS INTERACTIVAS -->
<section class="section" id="tablas-tecnicas">
    <div class="container">
        <div class="section-header">
            <span class="section-kicker">DATOS COMPARATIVOS Y ESTÁNDARES</span>
            <h2>Tablas Técnicas de Aeronaves y Sistemas ATA</h2>
            <p class="lead">Filtra en tiempo real por modelo, capítulo ATA, fabricante o sistema técnico.</p>
        </div>

        <div class="table-toolbar">
            <input type="search" id="tableFilter" class="search-input" placeholder="Filtrar tablas (ej. A350, 787, Hidráulico, ATA 27, ATPL)...">
        </div>

        <h3 class="table-title">1. Comparativa de Aeronaves Comerciales Modernas</h3>
        <div class="table-wrap">
            <table class="data-table filterable-table">
                <thead>
                    <tr>
                        <th>Modelo</th>
                        <th>Categoría</th>
                        <th>Envergadura</th>
                        <th>Longitud</th>
                        <th>Alcance Máx.</th>
                        <th>MTOW</th>
                        <th>Motores</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($aircraftRows as $a): ?>
                        <tr>
                            <td><strong><?= e($a['model']) ?></strong></td>
                            <td><?= e($a['category']) ?></td>
                            <td><?= e($a['wingspan']) ?></td>
                            <td><?= e($a['length_m']) ?></td>
                            <td><?= e($a['max_range']) ?></td>
                            <td><?= e($a['mtow']) ?></td>
                            <td><?= e($a['engines']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h3 class="table-title">2. Sistemas Internos del Avión por Capítulo Estándar ATA</h3>
        <div class="table-wrap">
            <table class="data-table filterable-table">
                <thead>
                    <tr>
                        <th>Capítulo ATA</th>
                        <th>Sistema</th>
                        <th>Componentes Principales</th>
                        <th>Función Crítica</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ataRows as $s): ?>
                        <tr>
                            <td><code><?= e($s['ata_code']) ?></code></td>
                            <td><?= e($s['system_name']) ?></td>
                            <td><?= e($s['components']) ?></td>
                            <td><?= e($s['critical_function']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h3 class="table-title">3. Licencias de Piloto y Roles en Ingeniería Aeronáutica</h3>
        <div class="table-wrap">
            <table class="data-table filterable-table">
                <thead>
                    <tr>
                        <th>Perfil / Licencia</th>
                        <th>Ámbito</th>
                        <th>Requisitos Clave</th>
                        <th>Responsabilidad Principal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($roleRows as $r): ?>
                        <tr>
                            <td><strong><?= e($r['profile_name']) ?></strong></td>
                            <td><?= e($r['scope']) ?></td>
                            <td><?= e($r['requirements']) ?></td>
                            <td><?= e($r['responsibility']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<!-- LISTAS Y CHECKLISTS TÉCNICOS -->
<section class="section section-alt" id="listas-tecnicas">
    <div class="container">
        <div class="section-header">
            <span class="section-kicker">PROCEDIMIENTOS Y VERIFICACIÓN</span>
            <h2>Listas Técnicas y Checklists Operacionales</h2>
        </div>

        <div class="card-grid card-grid-3">
            <article class="checklist-card">
                <h3>Checklist Prevuelo (Walk-Around)</h3>
                <ol class="numbered-list">
                    <li>Verificar ausencia de daños en radomo y limpieza de tubos Pitot.</li>
                    <li>Inspeccionar tren de nariz, amortiguador, pines de seguridad y neumáticos.</li>
                    <li>Revisar borde de ataque, slats, luces de navegación y winglets.</li>
                    <li>Comprobar álabes del fan, ausencia de fugas en góndola y drenajes.</li>
                    <li>Confirmar superficies de cola, timón de dirección y escape del APU.</li>
                </ol>
            </article>

            <article class="checklist-card">
                <h3>Cuatro Fuerzas del Vuelo</h3>
                <ul class="tech-list">
                    <li><strong>Sustentación (Lift):</strong> Fuerza ascendente generada por la diferencia de presión y deflexión de flujo sobre el ala.</li>
                    <li><strong>Peso (Weight):</strong> Fuerza gravitatoria que actúa hacia abajo desde el centro de gravedad.</li>
                    <li><strong>Empuje (Thrust):</strong> Fuerza hacia adelante generada por los motores turbofán o hélices.</li>
                    <li><strong>Resistencia (Drag):</strong> Oposición aerodinámica (parásita e inducida) contraria al movimiento.</li>
                </ul>
            </article>

            <article class="checklist-card">
                <h3>Redundancias Clave de Seguridad</h3>
                <ul class="tech-list">
                    <li><strong>Sistemas triples/cuádruples:</strong> Computadoras de control de vuelo con hardware y software diverso.</li>
                    <li><strong>Vuelo con un solo motor (ETOPS):</strong> Aeronaves bimotor certificadas para volar hasta 180–370 min con un motor inoperativo.</li>
                    <li><strong>TCAS II y EGPWS:</strong> Alertas automáticas anticolisión aérea y contra impacto en terreno.</li>
                    <li><strong>Extinción de incendios:</strong> Botellas de agente extintor dedicadas en motores, APU y bodegas.</li>
                </ul>
            </article>
        </div>
    </div>
</section>

<!-- FOOTER -->
<footer class="site-footer">
    <div class="container footer-inner">
        <div>
            <strong><?= e($siteName) ?></strong>
            <p><?= e($c['footer_text'] ?? '') ?></p>
        </div>
        <div class="footer-links">
            <a href="#inicio">Arriba</a>
            <?php if (is_admin()): ?>
                <a href="admin.php">Panel de Administrador</a>
            <?php else: ?>
                <a href="login.php">Acceso Admin / Usuarios</a>
            <?php endif; ?>
        </div>
    </div>
</footer>

<!-- LIGHTBOX MODAL PARA VER IMÁGENES EN ALTA RESOLUCIÓN -->
<div class="lightbox" id="lightbox" aria-hidden="true">
    <button type="button" class="lightbox-close" id="lightboxClose" aria-label="Cerrar imagen">&times;</button>
    <img src="" alt="" id="lightboxImg">
    <p id="lightboxCaption"></p>
</div>

<script src="assets/js/app.js"></script>
</body>
</html>