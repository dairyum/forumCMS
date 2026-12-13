# Instalación / Installation

## Español

### Requisitos

- PHP 8.2 o superior (recomendado 8.3) con `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `json`, `ctype`, `gd`.
- MySQL 8+ o MariaDB 10.4+.
- Composer 2.
- Apache con `mod_rewrite` o Nginx.
- Escritura en `storage/` y `public/media/`. `.env` debe poder crearse en la raíz del proyecto.

### Instalación web

1. Sube el proyecto y apunta el VirtualHost/DocumentRoot a `public/` (nunca a la raíz del proyecto).
2. Crea la base de datos vacía (o deja que el instalador la cree si el usuario tiene permiso).
3. Abre `https://tu-dominio/install`.
4. Sigue los pasos: idioma → requisitos → base de datos → sitio → administrador → correo → demo → finalizar.
5. El instalador genera `.env` con `APP_KEY` aleatoria, ejecuta migraciones/seeders, crea el
   superadministrador y escribe `storage/installed.lock`.

No hay contraseñas ni credenciales por defecto. Si el instalador detecta una base con tablas
ajenas, se detiene; usa una base vacía.

### Instalación CLI

```bash
composer install --no-dev --optimize-autoloader
php bin/console.php install \
  --name="Mi Comunidad" --url="https://foro.ejemplo.com" --locale=es --timezone=America/Bogota \
  --db-host=127.0.0.1 --db-port=3306 --db-name=nexusforum \
  --db-user=nexusforum --db-pass="DB-PASSWORD" \
  --admin-user=admin --admin-email=admin@ejemplo.com \
  --admin-pass="UnaClaveSegura-2026" --demo
```

Opciones SMTP: `--smtp-host --smtp-port --smtp-user --smtp-pass --smtp-encryption --mail-from`.

### XAMPP (entorno de este workspace)

- Apache de XAMPP sirve el proyecto en `http://localhost:8081` mediante un VirtualHost dedicado.
- `C:/xampp/apache/conf/httpd.conf` contiene `Listen 8081`.
- `C:/xampp/apache/conf/extra/httpd-vhosts.conf` contiene el VirtualHost a `.../forum2/public`.
- Si reinicias XAMPP, esas directivas persisten. El puerto 80 de este equipo está ocupado por
  otro host virtual preexistente, por eso se usa 8081.

### Permisos recomendados (Linux)

```bash
chown -R www-data:www-data storage public/media
find storage -type d -exec chmod 775 {} \;
find storage -type f -exec chmod 664 {} \;
chmod 640 .env
```

Solo el usuario web debe poder leer `.env`. El DocumentRoot debe ser `public/`.

### Después de instalar

1. Inicia sesión y cambia la contraseña del administrador.
2. Configura SMTP y envía un correo de prueba (ACP → Ajustes → Correo).
3. Revisa registro, verificación de correo y aprobación manual.
4. Elimina los datos de demostración si no los quieres.
5. Programa cron y cola (ver `docs/DEPLOYMENT.md`).
6. Configura HTTPS y fuerza `APP_URL` con `https://`.
7. Realiza una copia de seguridad: `php bin/console.php backup`.

### Reinstalar

El instalador queda bloqueado. Para reinstalar de forma explícita:

```bash
php bin/console.php installer:unlock
# edita .env: APP_INSTALLED=false
# vuelve a abrir /install
```

Esto es una operación destructiva si eliges una base con datos. Haz copia previa.

### Problemas comunes

- **403/404 en Apache**: DocumentRoot incorrecto, `mod_rewrite` desactivado o `AllowOverride None`.
- **Error de base de datos**: credenciales/privilegios; el instalador necesita crear tablas.
- **Correos no llegan**: sin SMTP, el correo se escribe en `storage/logs/mail/*.eml`; configura SMTP.
- **Permisos de escritura**: `storage/cache`, `storage/logs`, `storage/sessions`, `storage/uploads`.
- **Claves expiradas/2FA roto tras cambiar APP_KEY**: rotar `APP_KEY` invalida secretos cifrados; los usuarios deben reconfigurar 2FA.

---

## English

### Requirements

- PHP 8.2+ (8.3 recommended) with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `json`, `ctype`, `gd`.
- MySQL 8+ or MariaDB 10.4+.
- Composer 2.
- Apache with `mod_rewrite` or Nginx.
- Writable `storage/` and `public/media/`; `.env` must be creatable at project root.

### Web installation

1. Upload the project and point your VirtualHost/DocumentRoot to `public/` (never the project root).
2. Create an empty database (or let the installer create it if the DB user can).
3. Open `https://your-domain/install`.
4. Follow: language → requirements → database → site → administrator → mail → demo → finish.
5. The installer writes `.env` with a random `APP_KEY`, runs migrations/seeders, creates the
   superadmin and writes `storage/installed.lock`.

No default credentials are shipped. If the selected database contains foreign tables, the
installer stops; use an empty database.

### CLI installation

```bash
composer install --no-dev --optimize-autoloader
php bin/console.php install \
  --name="My Community" --url="https://forum.example.com" --locale=en --timezone=UTC \
  --db-host=127.0.0.1 --db-port=3306 --db-name=nexusforum \
  --db-user=nexusforum --db-pass="DB-PASSWORD" \
  --admin-user=admin --admin-email=admin@example.com \
  --admin-pass="A-Strong-Password-2026" --demo
```

SMTP flags: `--smtp-host --smtp-port --smtp-user --smtp-pass --smtp-encryption --mail-from`.

### XAMPP (this workspace)

- Apache serves the project at `http://localhost:8081` through a dedicated VirtualHost.
- `httpd.conf` includes `Listen 8081`; `httpd-vhosts.conf` points to `.../forum2/public`.
- Port 80 is occupied by a pre-existing unrelated XAMPP virtual host on this machine.

### Permissions

```bash
chown -R www-data:www-data storage public/media
chmod -R u+rwX,g+rwX storage public/media
chmod 640 .env
```

### Post-install checklist

1. Log in and change the administrator password.
2. Configure SMTP and send a test email (ACP → Settings → Email).
3. Review registration, email verification and manual approval.
4. Remove demo data if undesired.
5. Schedule cron/queue jobs (see `docs/DEPLOYMENT.md`).
6. Enable HTTPS and use an `https://` `APP_URL`.
7. Create a backup: `php bin/console.php backup`.

### Reinstall

```bash
php bin/console.php installer:unlock
# set APP_INSTALLED=false in .env
# open /install again
```

Treat this as destructive when pointing at existing data. Back up first.

### Troubleshooting

- **403/404**: wrong DocumentRoot, missing `mod_rewrite`, or `AllowOverride None`.
- **DB error**: verify credentials/privileges (schema creation requires DDL permissions).
- **No email delivered**: without SMTP, messages are written to protected `storage/logs/mail/*.eml`.
- **Write errors**: ensure `storage/cache`, `storage/logs`, `storage/sessions`, `storage/uploads` are writable.
- **2FA broken after key rotation**: changing `APP_KEY` invalidates encrypted TOTP secrets; users must re-enroll.
