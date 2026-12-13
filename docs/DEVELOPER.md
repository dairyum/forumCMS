# Guía para desarrolladores / Developer guide

## Español

### Arquitectura y convenciones

- PHP 8.2+, `declare(strict_types=1)` en todos los archivos, PSR-4 (`App\` → `app/`).
- Controladores finos → servicios → repositorios → PDO. Nada de SQL en vistas.
- Contenedor con autowiring; inyección por constructor.
- Errores mediante excepciones (`HttpException`, `ValidationException`, etc.) manejadas de forma central.
- Nombres descriptivos, métodos pequeños, transacciones para invariantes multi-tabla.

### Añadir una funcionalidad

1. Migración SQL en `database/migrations/NNNN_nombre.sql` (InnoDB, utf8mb4, FKs, índices). Ejecuta `php bin/console.php migrate`.
2. Repositorio en `app/Repositories` para consultas parametrizadas.
3. Servicio en `app/Services` para reglas de negocio y transacciones.
4. Controlador en `app/Controllers` con validación server-side y `authorize()`.
5. Ruta en `routes/*.php` (nombre, middlewares, constraints).
6. Vista en `resources/views` (auto-escape) + traducciones en `resources/languages/{es,en}`.
7. Permisos nuevos en `database/seeders/CoreSeeder.php` (slug, grupo, mapeo de roles) y re-seed.
8. Pruebas: unitaria + integración; añade HTTP smoke si aplica.
9. Actualiza `CHANGELOG.md`, `PROGRESS.md` y docs.

### Vistas (compilador propio)

| Sintaxis | Uso |
|---|---|
| `{{ $var }}` | Salida escapada automáticamente |
| `{!! $html !!}` | HTML de confianza (solo contenido ya sanitizado) |
| `@extends('layouts.app')` / `@section('content')...@endsection` / `@yield('content')` | Layouts |
| `@include('components.pagination')` | Parcial (hereda variables) |
| `@if(...) @elseif(...) @else @endif`, `@unless`, `@auth/@guest` | Condicionales (paréntesis balanceados) |
| `@foreach`, `@forelse...@empty...@endforelse` | Bucles |
| `@csrf`, `@nonce`, `@method('PUT')`, `@selected/@checked/@disabled` | Helpers |

No se admite `@php`, etiquetas PHP ni `eval()`. El editor visual de plantillas debe limitarse a
HTML/CSS permitido; el escape y la sanitización se aplican en servidor.

### Helpers globales destacados

`__()`, `e()`, `config()`, `route()`, `url()`, `asset()`, `csrf_field()`, `old()`, `auth_user()`,
`can()`, `setting()`, `format_date()`, `format_number()`, `time_ago()`, `avatar_url()`,
`notification_unread_count()`, `hook_filter()`, `icon()`.

### Hooks y filtros

Acciones (`Events::dispatch`):

```text
app.booted
user.registered, user.logged_in, user.logged_out
user.password_reset, user.password_changed, user.profile_updated
user.two_factor_enabled, user.two_factor_disabled
topic.before_create, topic.created, topic.deleted
post.before_create, post.created, post.updated, post.deleted
reaction.created
notification.created
```

Filtros (`Events::filter`):

```text
theme.footer  (valor: HTML del footer; debe devolver string)
```

Uso:

```php
app(\App\Core\Events::class)->listen('topic.created', function (array $payload): void {
    // ...
}, priority: 10);
```

### Plugins

Estructura y contrato en `plugins/ExamplePlugin`. `plugin.json` + entrada que devuelve
`callable(Container $container, Events $events)` u objeto con `boot()`. El loader:

- Solo carga plugins `active` en DB.
- Valida slug/id, resuelve el entry con `realpath` dentro del directorio del plugin.
- Aísla errores y marca `error`; `storage/plugins.safe` desactiva todo.
- **No hay sandbox**: el plugin ejecuta PHP con privilegios de la app.

Para publicar un plugin: manifiesto válido, README, dependencias, migraciones propias y
compatibilidad semántica con el CMS. La instalación firmada desde ZIP está pendiente.

### Temas

`themes/{id}/theme.json`, `assets/css/theme.css` y opcionalmente `views/` que sobrescriben
`resources/views`. El tema activo se aplica por `View::setTheme`; la preferencia del usuario puede
sobrescribir el tema global. Para assets adicionales, cópialos a `public/themes/{id}/` o amplía
`ThemeController::syncPublicAssets`. El editor visual de estilos y la importación ZIP están pendientes.

### Idiomas

Copia `resources/languages/en` a `resources/languages/xx`, traduce los archivos, crea la fila en
`languages` y actívalo en ACP. `php bin/check-translations.php` muestra claves literales faltantes.
Para RTL, ajusta `direction` en la tabla y las variables CSS necesarias.

### Base de datos

No edites una migración ya ejecutada en producción: crea una nueva. Usa transacciones para
contadores y FKs. Guarda fechas en UTC. Para búsquedas, actualiza `content_plain` y los índices
FULLTEXT.

### API

Añade rutas en `routes/api.php`, controlador en `app/Controllers/Api`, mantén respuestas
`{data, meta}` / `{error, code, errors}` y permisos Gate. Actualiza `docs/openapi.yaml`.

### Pruebas

```bash
composer test
php bin/check-translations.php
php bin/installer-smoke.php http://localhost:8081
composer audit
```

La integración usa MySQL local (root/blank) y crea/elimina `nexusforum_phpunit`. No ejecutes la
suite de integración contra una base de datos de producción.

---

## English

### Architecture and conventions

- PHP 8.2+, strict types, PSR-4 (`App\` → `app/`).
- Thin controllers → services → repositories → PDO. No SQL in views.
- Autowired constructor injection; central exception handling; transactions for invariants.

### Adding a feature

1. SQL migration (InnoDB/utf8mb4/FKs/indexes) → `php bin/console.php migrate`.
2. Repository (parameterized queries), service (business rules/transactions).
3. Controller with server-side validation and `authorize()`.
4. Named route + middleware; view with auto-escaping; es/en translation keys.
5. New permissions in the seeder + role mapping; re-seed.
6. Unit/integration tests; update docs/CHANGELOG/PROGRESS.

### Template directives

`{{ }}` escaped output · `{!! !!}` trusted sanitized HTML · `@extends/@section/@yield` ·
`@include` · `@if/@elseif/@else/@endif` · `@unless` · `@auth/@guest` · `@foreach` ·
`@forelse/@empty/@endforelse` · `@csrf` · `@nonce` · `@method` · `@selected/@checked/@disabled`.
No `@php`, PHP tags or `eval()`.

### Hooks

Actions: `app.booted`, `user.registered`, `user.logged_in`, `user.logged_out`,
`user.password_reset`, `user.password_changed`, `user.profile_updated`,
`user.two_factor_enabled`, `user.two_factor_disabled`, `topic.before_create`, `topic.created`,
`topic.deleted`, `post.before_create`, `post.created`, `post.updated`, `post.deleted`,
`reaction.created`, `notification.created`.
Filters: `theme.footer`.

### Plugins and themes

See `plugins/ExamplePlugin` and `themes/*`. Plugins are trusted PHP code with application
privileges; no sandbox. Loader enforces active status, manifest/id checks, realpath containment,
error isolation, and safe mode. Theme resolution: theme `views/` first, core views fallback;
activation syncs `assets/css/theme.css` to public.

### Database, API, i18n, tests

Never edit executed migrations. Keep UTC timestamps, prepared statements, composite unique
constraints. API routes live in `routes/api.php` with consistent `{data/meta}` or
`{error/code/errors}` responses and OpenAPI updates. Add languages by copying a pack and
registering it. Run `composer test`, `bin/check-translations.php`, `composer audit` and the
installer smoke test. Integration tests create/drop a dedicated `nexusforum_phpunit` database.
