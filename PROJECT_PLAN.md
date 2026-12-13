# PROJECT_PLAN — NexusForum CMS

**Version:** 1.0.0  
**Last update:** 2026-12-13  
**Primary objective:** a real, production-oriented forum CMS in native PHP with modular architecture, multilingual UI (es/en), secure defaults, installer, admin/moderation panels, themes, plugins and REST API.

## 1. Technical baseline

| Area | Decision |
|---|---|
| Runtime | PHP 8.2+ (8.3 recommended). Tested with XAMPP PHP 8.2.12. |
| Database | MySQL 8+/MariaDB 10.4+, InnoDB, utf8mb4. Tested MariaDB 10.4.32. |
| Architecture | Native OOP MVC, front controller, router, middleware pipeline, DI container, repositories + services. |
| Persistence | PDO only, prepared statements, explicit transactions, soft deletes for content. |
| Templates | Own compiler with automatic escaping, cached compiled PHP, no `eval()`, no arbitrary PHP from template editors. |
| UI | Server-rendered HTML, progressive enhancement with vanilla ES6+, CSS variables, WCAG-oriented. |
| i18n | PHP language packs per module, es/en complete, fallback chain, pluralization, Intl date/number formatting when available. |
| Extensibility | Hooks/filters + plugin entry contract + theme inheritance path + versioned REST API. |

## 2. Architecture summary

Request life cycle:

```text
public/index.php
  → bootstrap/autoload.php + bootstrap/app.php
  → Application::boot() (env, config, container, error handlers)
  → Request::capture() (method/path/input/headers/files)
  → Session start + SecurityHeaders + CSRF + Maintenance middleware
  → installed? routes/*.php : routes/install.php
  → Router::dispatch() → route middleware → controller
  → Controller → service/repository → PDO
  → View (compiled, auto-escaped) or JSON Response
  → Response::send()
```

Full details: [`ARCHITECTURE.md`](ARCHITECTURE.md).

## 3. Database design

77 tables grouped by domain:

- Identity/auth: users, user_profiles, user_preferences, user_sessions, user_devices, user_tokens, oauth_accounts, user_credentials, roles, permissions, role_permissions, user_roles, user_followers, user_blocks, login_attempts, rate_limits.
- Forum: categories, forums, forum_permissions, forum_subscriptions, forum_reads, topic_prefixes, tags, topics, topic_tags, topic_subscriptions, topic_reads, posts, post_revisions, reaction_types, post_reactions, polls, poll_options, poll_votes, bookmarks, attachments.
- Community: notifications, notification_preferences, conversations, conversation_members, conversation_messages, reports, warnings, bans, moderation_logs, audit_logs, badges, user_badges, achievements, user_achievements, reputation_logs.
- CMS: settings, languages, translations, plugins, plugin_settings, themes, theme_settings, widgets, pages, menus, menu_items, subscription_plans, subscriptions, payments, payment_events, coupons, advertisements, api_tokens, webhooks, jobs, failed_jobs, scheduled_tasks.
- Resources: resources, resource_versions, resource_reviews.

All timestamps stored in UTC. Foreign keys and unique constraints enforce integrity. A consolidated ER diagram is in [`ARCHITECTURE.md`](ARCHITECTURE.md#database).

## 4. Phases and verifiable status

### Phase 1 — Core — **DONE**
- Architecture, autoload, container, config, env loader.
- Router with groups, params, names, middleware pipeline.
- PDO database + SQL migrator + seeders.
- Session manager, CSRF, security headers, error handler, logger.
- Template compiler with escaping/layouts/partials/loops/conditionals.
- i18n es/en, locale detection/persistence, formatter.
- Web installer (14 conceptual steps implemented as 7 grouped screens) + CLI installer + lock.
- Reference theme assets + core UI.

### Phase 2 — Users — **MOSTLY DONE**
Completed: registration, login, logout, email verification, password reset, TOTP 2FA + recovery codes, sessions list/revocation, avatar upload, profile CRUD, display/username/email changes, data export, account deletion/anonymization, failed-login lockout, RBAC (10 roles, 47 permissions), password policy, remember-me tokens hashed in DB.
Pending: WebAuthn passkeys, OAuth Google/GitHub/Discord, per-device trust UI, invitation flow, manual approval UI (data model + status logic present).

### Phase 3 — Forum — **CORE DONE**
Completed: categories/forums/subforums, visibility and password-protected forums, ordered listings, topics, replies, quotes/mentions, tags, prefixes, pins/locks/solved state, edits with revisions and reasons, soft delete, bookmarks, subscriptions, mark read/unread, views, polls (single/multiple, results, close dates, change rules), reactions (8 seeded types, AJAX, reputation deltas), attachments (validated, protected downloads), inline rich editor with preview/autosave, search-friendly plain text.
Pending: scheduled topics UI, full moderation move/copy/merge/split flows, reading-users presence list, cursor pagination for very large topics.

### Phase 4 — Community — **CORE DONE**
Completed: notification center + preferences table, mention/reply/quote/reaction/follow/warning notifications, private 1:1/group conversations with membership checks, followers/blocking, reports, moderation queue, warnings with points, audit/moderation logs, global search with visibility filtering, reputation logs, badges seed.
Pending: email digests/queues worker, badges auto-award engine, appeals UI, full resource ratings, real-time chat/SSE.

### Phase 5 — Administration — **CORE DONE**
Completed: dashboard with real metrics, users (status/role/verification/delete + reauth), forums/categories, settings (site/security/features/SEO/mail), themes activation, languages, plugins activation, pages CRUD, reports, audit log, maintenance tools (cache, maintenance mode), theme sync.
Pending: groups/permissions matrix UI, widgets builder UI, menus/builder UI, banners/ads UI, payments/subscriptions UI, backups UI, update manager UI, CSV export, admin search across modules.

### Phase 6 — Extensibility — **PARTIAL**
Completed: plugin manifests + loader (safe mode, path checks, error isolation, hook filters), example plugin active, 3 themes, page CRUD, core API with token auth/rate limit/JSON errors, OpenAPI.
Pending: plugin ZIP install/signature verification, theme ZIP install/export, widget and menu builders, multi-scope API token UI, webhooks dispatch.

### Phase 7 — Additional modules — **STRUCTURE READY / NOT IMPLEMENTED**
Resources schema exists; no UI. Payments schema exists; no gateway. Blog, calendar, KB, downloads gallery, PWA, RSS/Atom, importers, support tickets are documented roadmap items. They are not presented as working.

### Phase 8 — Production — **PARTIAL**
Completed: security headers, rate limits, logs redaction, HTTPS-aware cookies, backup CLI, Apache/Nginx/Docker examples, PHPUnit tests, docs, installer lock, audit.
Pending: full load testing at p75 Core Web Vitals, CI pipeline, uptime/queue workers, SMTP end-to-end verification, update manager, external security audit.

## 5. Acceptance criteria for the delivered scope

1. Fresh install completes from the web wizard and creates a working site + superadmin (verified on a temporary DB: 77 tables, 3 users, 1 topic).
2. Public flows: register/login/logout, browse forums, create topic, reply, mention, react, search, notifications (verified by HTTP smoke tests).
3. Permissions enforced server-side; private forum content gated by `forum.view_private` and scoped overrides.
4. Admin: dashboard, user management, settings, forums, pages, themes, reports, audit accessible only with `admin.access` (verified HTTP 200 after login; anonymous is redirected/blocked).
5. API v1 returns 401 without a token, 200 with a valid bearer token; rate limiter active (verified).
6. Test suite passes: 32 tests / 86 assertions (unit + MySQL integration).
7. No secrets committed; `.env` ignored; installer locked after success.

## 6. Risks and mitigations

| Risk | Mitigation |
|---|---|
| New-user email lockout when SMTP absent | Mailer writes `.eml` to protected `storage/logs/mail`; admin can disable required verification. |
| Plugin RCE by design | Documented explicitly, admin-only activation, safe mode file, entry path validation, error isolation. |
| Shared cache settings after DB switch | Settings cache keyed globally; tests flush cache. Production uses single DB. |
| Large topic pagination | Offset pagination now; cursor pagination planned for hot paths. |
| Missing UI for advanced modules | Not claimed; documented as pending in PROGRESS. |
