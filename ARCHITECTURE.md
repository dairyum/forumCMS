# ARCHITECTURE — NexusForum CMS

## 1. Principles

- Native PHP 8 OOP, PSR-4 autoloading, strict types.
- Thin controllers, business logic in services, persistence in repositories/PDO.
- Single public web root.
- Secure by default; every privileged action is checked on the server.
- Progressive enhancement: HTML first, JavaScript as an enhancement.
- Extensible through hooks, plugins, themes and a versioned API.

## 2. Runtime layers

| Layer | Responsibility | Examples |
|---|---|---|
| Bootstrap | Load env/autoload/config, build container, register handlers | `public/index.php`, `bootstrap/app.php` |
| HTTP | Request/Response value objects, router, middleware pipeline | `app/Core/Request.php`, `Router.php`, `Pipeline.php` |
| Application | Installation context, locale/theme resolution, plugin boot, error rendering | `app/Core/Application.php` |
| Presentation | Controllers + compiled views | `app/Controllers`, `resources/views` |
| Domain | Services with transactions and invariants | `TopicService`, `AuthService`, `ReactionService` |
| Data | Repositories, PDO database wrapper, migrations, seeders | `app/Repositories`, `app/Core/Database.php` |
| Platform | Cache, settings, translator, encrypter, rate limiter, logger, files | `app/Core`, `app/Services` |
| Extensions | Hooks/events, plugin loader, themes, API | `app/Core/Events.php`, `PluginManager` |

## 3. Request life cycle

```mermaid
flowchart TD
    A[public/index.php] --> B[bootstrap/app.php]
    B --> C[Application::boot]
    C --> D[Env + Config + Container + Logger]
    D --> E[Request::capture]
    E --> F[Session start]
    F --> G{installed?}
    G -- no --> H[routes/install.php only]
    G -- yes --> I[Settings, locale, user theme, plugins]
    I --> J[routes web/auth/forum/admin/api]
    H --> K[Router::dispatch]
    J --> K
    K --> L[Global middleware: headers, CSRF, maintenance]
    L --> M[Route middleware: auth, admin, moderator, API]
    M --> N[Controller]
    N --> O[Service/Repository/PDO]
    O --> P[View compiler or JSON]
    P --> Q[Response::send]
    K -. exception .-> R[Central exception handler]
    R --> S[Log + HTML/JSON error]
```

## 4. Dependency injection

`Container` supports instance/singleton/bindings and reflection autowiring. Core services are
singletons; controllers/repositories/services are resolved on demand. Constructor injection is
used throughout; no service locator inside domain code (helpers use the container only at the
edge).

## 5. Routing

- `{param}` and optional `{param?}` segments, per-param regex constraints.
- Named routes generate relative/absolute URLs with the deployment base path.
- Route groups support prefixes and middleware stacks.
- 404/405 responses are exceptions handled centrally.
- Route files: `routes/web.php` (home/auth/settings/profile/search/notifications/conversations), `routes/forum.php` (forum/topic/post/moderation), `routes/admin.php`, `routes/api.php`, `routes/install.php`.

## 6. Template engine

`app/Core/View.php` compiles `.php` templates into cached PHP files under `storage/cache/views`:

- `{{ expr }}` → escaped output (`htmlspecialchars`).
- `{!! expr !!}` → raw trusted markup (content is sanitized server-side before storage).
- `@if/@elseif/@else/@endif`, `@foreach`, `@forelse/@empty/@endforelse`, `@unless`.
- `@extends`, `@section/@endsection/@yield`, `@include`.
- `@csrf`, `@nonce`, `@method`, `@selected/@checked/@disabled`, `@auth/@guest`.
- Directives are parsed with balanced parentheses and quotes (no naive regex truncation).
- PHP tags in template sources are neutralized; there is **no** `eval()` and no arbitrary PHP execution from template editors.
- Theme override path: `themes/{theme}/views/...` → fallback `resources/views/...`.
- Auto-recompile on source mtime; clear cache after engine changes.

## 7. Internationalization

- Language packs: `resources/languages/{es,en}/{group}.php`.
- Key format `group.sub.key`; missing keys fall back to `APP_FALLBACK_LOCALE`.
- Placeholder replacement `:name` and `{name}`; plural forms separated by `|`.
- Locale resolution: authenticated user preference → user profile → session → cookie → `Accept-Language` → default.
- Formatting through Intl when available, safe fallbacks otherwise.
- Translations are literal in code; `bin/check-translations.php` reports missing keys (currently 0 missing for es/en).
- RTL helper and `dir` attribute are already wired for future RTL languages.
- DB tables `languages`, `translations` exist for an admin translation editor (editor UI pending).

## 8. Themes

```text
themes/modern-light/theme.json
themes/modern-light/assets/css/theme.css
themes/modern-dark/...
themes/classic-community/...
```

- `theme.json`: id/name/version/author/description/default_mode.
- CSS custom properties drive color mode (`data-theme="light|dark"`), while themes alter accent,
  typography and radii. `modern-dark` defaults to dark on first visit; the toggle supports auto/light/dark.
- Activation copies `assets/css/theme.css` into `public/themes/{id}/theme.css` and updates
  settings + theme registry + audit log.
- Child themes and template inheritance are supported by the view resolver contract (theme path first),
  but the visual theme editor/import ZIP UI is still on the roadmap.

## 9. Plugins and hooks

Manifest (`plugin.json`) + entry file returning a callable `(Container, Events)`.

Loader guarantees:
- Only DB-active plugins load.
- Manifest id must match a safe slug and exist in `plugins/*/plugin.json`.
- Entry path must realpath inside the plugin directory (prevents traversal).
- Exceptions are caught, logged, plugin marked `error`, request continues.
- `storage/plugins.safe` disables all plugins (incident safe mode).

Hooks implemented as events/filters with priorities:

- Actions: `app.booted`, `user.registered`, `user.logged_in`, `user.logged_out`, `user.password_changed`, `user.password_reset`, `user.profile_updated`, `user.two_factor_enabled`, `user.two_factor_disabled`, `topic.before_create`, `topic.created`, `topic.deleted`, `post.before_create`, `post.created`, `post.updated`, `post.deleted`, `reaction.created`, `notification.created`.
- Filter example: `theme.footer` (rendered in the public footer; example plugin appends a badge).
- Additional documented hook names (`forum.created`, `reaction.created`, etc.) are exposed as events where services dispatch them; see `docs/DEVELOPER.md`.

Security position: **plugins run PHP with application privileges; there is no sandbox.** Only
trusted packages should be activated, and only admins can do so.

## 10. Database

Engine InnoDB, charset `utf8mb4`, collation `utf8mb4_unicode_ci`. Every migration is versioned
and recorded in `migrations` with batches. Seeders are idempotent where practical.

```mermaid
erDiagram
    roles ||--o{ users : primary_role
    users ||--o{ user_roles : has
    roles ||--o{ role_permissions : grants
    permissions ||--o{ role_permissions : granted
    users ||--o{ user_sessions : owns
    users ||--o{ user_tokens : owns
    users ||--o{ user_followers : follows
    users ||--o{ user_blocks : blocks
    categories ||--o{ forums : contains
    forums ||--o{ forums : parent
    forums ||--o{ topics : contains
    forums ||--o{ forum_permissions : overrides
    roles ||--o{ forum_permissions : scoped
    users ||--o{ forum_permissions : scoped
    users ||--o{ topics : authors
    topics ||--o{ posts : contains
    posts ||--o{ post_revisions : revisions
    posts ||--o{ attachments : has
    posts ||--o{ post_reactions : receives
    reaction_types ||--o{ post_reactions : type
    topics ||--o{ polls : has
    polls ||--o{ poll_options : options
    polls ||--o{ poll_votes : votes
    users ||--o{ poll_votes : casts
    users ||--o{ notifications : receives
    users ||--o{ bookmarks : saves
    conversations ||--o{ conversation_members : includes
    conversations ||--o{ conversation_messages : contains
    reports ||--o{ users : reporter
    users ||--o{ warnings : receives
    users ||--o{ bans : receives
    badges ||--o{ user_badges : awarded
    settings
    pages
    widgets
    themes
    plugins
    api_tokens
    jobs
    migrations
```

Key design decisions:
- `users.role_id` primary role plus `user_roles` for additional roles; effective permissions merged.
- `forum_permissions` scoped by optional forum/category and role/user with explicit allow/deny; resolution: forum > category > global, user > role at same scope, deny wins inside same specificity.
- Soft deletes (`deleted_at`) for topics/posts/users keep referential history while removing content.
- Content stores sanitized HTML and `content_plain` for FULLTEXT search.
- UTC timestamps everywhere; app resolves display time zone per user.
- Hash-only storage for remember/password-reset/email-verification/API tokens.
- Unique composite constraints prevent duplicate reactions/votes/bookmarks; transactions + upserts protect counters.

## 11. Security architecture

See [`SECURITY.md`](SECURITY.md) for the threat model. Main mechanisms:

- PDO prepared statements; identifiers validated; no SQL from templates.
- HTMLPurifier allow-list for rich text; Markdown/BBCode converted then purified.
- Contextual escaping in views; raw output only for sanitized content/safe SVG helpers.
- CSRF tokens for all state-changing web requests (API uses bearer tokens + same-origin CORS policy).
- Session regeneration on login/rotation; HttpOnly/SameSite cookies; Secure when HTTPS; revoked-session checks.
- Password hashing Argon2id when available with automatic rehash.
- TOTP seeds and recovery codes encrypted at rest with AES-256-GCM derived from `APP_KEY`.
- Rate limiting via atomic DB upserts (login, password reset, posting, API).
- CSP with per-request nonce; HSTS only over HTTPS; X-Frame-Options DENY; nosniff; Referrer/Permissions Policy.
- Upload validation (MIME sniffing, extension allow-list, random names, pixel limits, private storage, no execution).
- Audit + moderation logs; sensitive data redacted in logs; generic production error messages.

## 12. Caching & performance

- File cache driver with Redis driver support (ext-redis detection).
- Settings cached for 5 minutes and invalidated through `Settings::flush`.
- Compiled views cached on disk; mtime-based invalidation.
- Indexes: forum+last_post, topic+created, FULLTEXT on topic titles and post plain text, polymorphic attachment lookup, notification user+read.
- N+1 avoidance in main listings (joins + batched reactions/attachments); remaining N+1 cases (per-forum unread counters) are bounded by visible forum count.
- Images lazy-loaded when rendered by templates; avatar placeholders are inline SVG data URIs.
- No Node/build step; one CSS + one JS file with versioned query string.
- Offset pagination today; cursor strategy documented for large communities.

## 13. API

- Prefix `/api/v1`, JSON responses, versioned.
- Bearer tokens: random 64 hex, SHA-256 hash stored, revocation/expiry columns.
- Token auth resolves the user into the same `Auth`/`Gate` so permissions are identical to web.
- Rate limit per IP+method+path using DB atomic counters.
- CORS allow-list defaults to same-origin only (`CORS_ALLOWED_ORIGINS` to enable).
- Errors: 401/403/404/422/429 with `error`/`code`, validation `errors`.
- OpenAPI 3.1 file: `docs/openapi.yaml`.

## 14. Extensibility boundaries

- New domain module: add migration + repository/service + routes + controller + views + translations + tests.
- New email: add HTML/text template under `resources/emails` and call `Mailer::sendTemplate`.
- New theme: copy a theme folder, change `theme.json`, override `views/` and CSS.
- New plugin: manifest + entry callable + README; activate in ACP.
- New language: copy `resources/languages/en` to `xx`, translate, add row to `languages`, enable in ACP.
