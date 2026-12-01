# AeroVanguard — Portal Web Profesional de Aviación e Ingeniería Aeronáutica

Aplicación web completa en **PHP + HTML5 + CSS3 + JavaScript** lista para probarse al instante en **XAMPP** (como borrador local) y desplegarse en **Heroku** desde **GitHub** aprovechando los créditos del **GitHub Student Developer Pack** ($13 USD/mes por 24 meses).

## Qué incluye
- **Carrusel de imágenes de alta resolución** con autoplay, controles, teclado, swipe y visor Lightbox.
- **Menú dinámico** administrable desde base de datos.
- **Secciones especializadas** para pilotos comerciales e ingenieros aeronáuticos.
- **Anatomía completa del avión** por fuera (radomo, fuselaje, alas, flaps, slats, alerones, spoilers, winglets, motores, empenaje y tren de aterrizaje) y por dentro (estructura semimonocasco, cabina, presurización ECS, bodegas, tanques integrales, hidráulica, aviónica, RAT y APU).
- **Cuadros de texto técnicos, listas, checklists y 3 tablas comparativas con filtro en vivo**.
- **Sistema de Login y Registro** seguro (`password_hash`, `password_verify` y protección CSRF).
- **Panel de Administrador (`admin.php`)** para editar textos, subir o cambiar imágenes, modificar el carrusel, el menú dinámico y roles de usuario.

## Credenciales iniciales de prueba
- **Administrador:** `admin@aerovanguard.com` / `AdminAero2026!`
- **Piloto (usuario estándar):** `piloto@aerovanguard.com` / `Piloto2026!`

> Cambia la contraseña o crea tu propia cuenta y promuévela a `admin` antes de publicar en producción.

---

## Paso 1: Probar en local con XAMPP (tu borrador)
1. Descomprime la carpeta `aerovanguard` dentro de `C:\xampp\htdocs\aerovanguard` (en Windows) o `/Applications/XAMPP/htdocs/aerovanguard` (en macOS).
2. Abre el **Panel de Control de XAMPP** e inicia **Apache**.
3. Abre tu navegador en:
   `http://localhost/aerovanguard`
4. **¡Listo!** En local utiliza **SQLite automáticamente** (`data/aerovanguard.sqlite`), así que funciona al instante sin configurar nada en phpMyAdmin.
   - *(Opcional)* Si prefieres usar **MySQL** en XAMPP, importa `database/schema_mysql.sql` en phpMyAdmin y crea `config/env.local.php` con:
     ```php
     <?php
     define('DB_DRIVER', 'mysql');
     define('DB_HOST', '127.0.0.1');
     define('DB_NAME', 'aerovanguard');
     define('DB_USER', 'root');
     define('DB_PASS', '');
     ```

---

## Paso 2: Subir el proyecto a GitHub
Abre una terminal dentro de la carpeta `aerovanguard` y ejecuta:

```bash
git init
git add .
git commit -m "Versión inicial del portal de aviación AeroVanguard"
git branch -M main
git remote add origin https://github.com/TU-USUARIO/aerovanguard.git
git push -u origin main
```

---

## Paso 3: Desplegar en Heroku con tu GitHub Student Developer Pack
1. Activa tus créditos de estudiante ($13 USD/mes por 24 meses) en:
   https://www.heroku.com/github-students/
2. En tu **Dashboard de Heroku**, haz clic en **New → Create new app**, elige un nombre y región.
3. En la pestaña **Resources**:
   - Activa un dyno **Eco** ($5/mes, cubierto por tus créditos).
   - En **Add-ons**, busca y agrega **Heroku Postgres** plan **Essential-0 / Mini** ($5/mes, también cubierto por tus créditos). Esto crea automáticamente la variable `DATABASE_URL` y hace que todos los usuarios, textos e imágenes que edites en el Panel Admin se guarden de forma permanente.
4. En la pestaña **Deploy**:
   - Selecciona **GitHub** como método de despliegue.
   - Conecta tu repositorio `aerovanguard` y haz clic en **Enable Automatic Deploys** y luego en **Deploy Branch** (`main`).
5. Heroku detectará automáticamente `composer.json` y `Procfile`, instalará PHP/Apache y abrirá tu sitio en vivo.
