# Administración y moderación / Administration & Moderation

## Español

### Acceso

- ACP: `/admin` (permiso `admin.access`).
- MCP: `/moderation` (permiso `moderation.access`).
- Los permisos se comprueban en el servidor; ocultar un enlace no protege nada.

### Panel de control

Métricas reales: usuarios/activos/online, temas, mensajes, reacciones, reportes pendientes,
aprobaciones pendientes, cola, almacenamiento, versión de PHP/MySQL y actividad de 7 días.

### Usuarios

- Buscar/filtrar por texto, rol y estado.
- Editar nombre/usuario/email/rol/estado; verificar correo.
- Suspender temporalmente o banear (registra sanción, revoca sesiones, notifica).
- Eliminar/anonymizar (protección de superadmins; reautenticación con tu contraseña).
- Advertencias con puntos y caducidad.

### Foros y categorías

- Crear/editar categorías y foros/subforos con tipo, icono, color, orden y reglas.
- Visibilidad, privacidad, solo lectura, archivado, aprobación previa y contraseña de foro.
- Borrar un foro con temas lo archiva en lugar de perder contenido.
- Asignación granular de moderadores/permisos por foro está disponible en el modelo y Gate;
  la UI específica de asignación está pendiente.

### Ajustes

- Sitio (nombre, lema, descripción, idioma, zona horaria).
- Registro, verificación de correo, aprobación manual y mantenimiento.
- SEO (sufijo de título, meta descripción, robots), características y límites de subida/avatar.
- Correo SMTP: se escribe en `.env` (fuera de `public/`). Enviar correo de prueba desde el panel.

### Apariencia y extensiones

- **Temas**: activa Modern Light/Modern Dark/Classic. La preferencia del usuario prevalece
  sobre el tema global. Los temas nuevos se colocan en `themes/` con `theme.json`.
- **Idiomas**: establece el idioma por defecto y activa/desactiva idiomas. Los archivos viven en
  `resources/languages/{locale}`.
- **Plugins**: lista plugins instalados y detectados. **Advertencia:** ejecutan PHP con los
  privilegios de la aplicación; activa solo paquetes confiables. `storage/plugins.safe` desactiva
  todos los plugins en incidentes. La instalación desde ZIP está pendiente.

### Páginas, menús y contenido legal

- CRUD de páginas públicas con HTML filtrado, slug, estado y SEO.
- Páginas legales de ejemplo (términos, privacidad, cookies, normas) editables; adáptalas a tu
  jurisdicción.

### Reportes, moderación y auditoría

- Bandeja de reportes con resolución y nota; cola de temas/respuestas pendientes de aprobación.
- Advertencias con puntos/caducidad; sanciones.
- Registro de moderación y auditoría de administración con IP y fecha.

### Mantenimiento

- Limpiar caché de aplicación y plantillas compiladas.
- Activar/desactivar modo mantenimiento (solo administradores acceden).
- Ver tareas programadas y cola de correo.
- Copias de seguridad por CLI: `php bin/console.php backup` (base de datos). Copia también
  `.env`, `storage/uploads`, `themes/` y `plugins/` por separado.
- Cola de correo: `php bin/console.php queue:work`.

### Recomendaciones de seguridad operativa

- Cambia la contraseña inicial; usa 2FA para administradores.
- Revisa roles y permisos con el principio de mínimo privilegio.
- No actives plugins no auditados. Mantén backups antes de cambios grandes.
- Configura HTTPS, SMTP autenticado y cron; monitoriza `storage/logs` y `failed_jobs`.

---

## English

### Access

- Admin panel: `/admin` (`admin.access`).
- Moderation panel: `/moderation` (`moderation.access`).
- All permissions are enforced server-side.

### Dashboard

Real metrics: users/active/online, topics, posts, reactions, pending reports/approvals, queue,
storage, PHP/MySQL versions and a 7-day activity summary.

### Users

Search/filter by text, role and status. Edit identity/role/status, verify email, suspend or ban
(records sanction, revokes sessions), delete/anonymize with superadmin protection and password
reauthentication. Warnings support points and expiry.

### Forums and categories

Create/edit categories, forums and subforums with type, icon, color, order and rules. Toggle
visibility, privacy, read-only, archived, pre-approval and forum password. Deleting a forum with
topics archives it instead of destroying content. Scoped permission/moderation overrides are
supported by the data model/Gate; the dedicated assignment UI is pending.

### Settings

Site identity/locale/timezone, registration/email verification/approval, maintenance, SEO,
feature flags, upload/avatar limits and SMTP (saved to `.env`, outside public). Send a test email
from the panel.

### Appearance and extensions

- Themes: activate Modern Light/Dark/Classic. User preference overrides the global theme. New
  themes go in `themes/` with `theme.json`.
- Languages: default and enable/disable; packs live in `resources/languages`.
- Plugins: installed/discovered lists. **They run PHP with application privileges**; only
  activate trusted packages. `storage/plugins.safe` disables all plugins. ZIP installation is
  pending.

### Pages, menus and legal content

Page CRUD with filtered HTML, slug, status and SEO. Sample legal pages can be edited; adapt them
to your jurisdiction.

### Reports, moderation, audit

Report inbox with resolution notes, pending topic/post approvals, warning points/expiry,
sanctions, moderation log and admin audit log with IP/timestamp.

### Maintenance

Clear app/template caches, toggle maintenance mode, inspect scheduled tasks and the email queue.
Backups via `php bin/console.php backup` (database); copy `.env`, uploads, themes and plugins
separately. Process email jobs with `php bin/console.php queue:work`.

### Operational security

Change the initial password, enable 2FA for staff, apply least privilege, avoid unaudited
plugins, keep backups before changes, enforce HTTPS/SMTP/ cron and monitor logs/failed jobs.
