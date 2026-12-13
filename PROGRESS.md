# PROGRESS — NexusForum CMS

**Updated:** 2026-12-13  
**Release:** 1.0.0  
**Status:** Phase 1 complete; substantial parts of Phases 2–6 operational; advanced modules pending (see roadmap below).

## Current environment (this workspace)

| Item | Value |
|---|---|
| Path | `C:\Users\Equipo\OneDrive\Pictures\forum2` |
| PHP | XAMPP PHP 8.2.12 (requirements target PHP 8.2+; 8.3 recommended) |
| Database | MariaDB 10.4.32 (`nexusforum`), root/blank for local dev only |
| Apache | XAMPP Apache, dedicated vhost **http://localhost:8081** (DocumentRoot = `public/`) |
| Public URL | <http://localhost:8081> |
| Admin URL | <http://localhost:8081/admin> |
| Local superadmin | `admin` / `admin@nexusforum.local` — password generated during setup; **change it after login** |
| Installer | Locked (`storage/installed.lock`); `/install` shows the locked page |
| Queue/email | `MAIL_DRIVER=mail`, empty SMTP → emails written to `storage/logs/mail/*.eml`; queued via `jobs` + `queue:work` |
| Backups | `storage/backups/` (database ZIP archives) |
| Tests | 32 tests / 86 assertions passing |

Apache changes applied for local development:
- `C:/xampp/apache/conf/extra/httpd-vhosts.conf`: VirtualHost `*:8081` for `.../forum2/public`.
- `C:/xampp/apache/conf/httpd.conf`: added `Listen 8081`.
- Apache was restarted and is managed as a persistent process for this workspace.
- Backups of modified Apache configs are in `C:\Users\Equipo\AppData\Local\Temp\kilo\httpd*.bak`.

## What is implemented and verified

### Core (Phase 1) — DONE
- [x] PSR-4 autoload + Composer + fallback autoloader.
- [x] Environment loader, config, DI container, error/exception handling, PSR-3 logger with redaction.
- [x] Router with params/optional params, groups, names, constraints, middleware pipeline and URL generation.
- [x] Request/Response abstractions; JSON handling; method spoofing; base-path-aware URLs.
- [x] PDO database wrapper with prepared statements, transactions, UTC session timezone.
- [x] SQL migrations (6 files, 77 tables on fresh install), migrator with batches, idempotent seeders.
- [x] Secure template compiler with auto-escaping, layouts/sections/partials, loops/conditionals, no eval, PHP tag neutralization, compiled cache.
- [x] Session manager with rotation, flash, CSRF.
- [x] Security headers + CSP nonce, maintenance and CSRF middleware.
- [x] Internationalization es/en (files), detection/fallback, placeholders, pluralization, Intl formatting; 0 missing literal keys according to `bin/check-translations.php`.
- [x] Settings service with cache and defaults.
- [x] Web installer (welcome/language, requirements, DB, site, admin, mail, demo, finish, lock) and CLI installer.
- [x] CLI console: install, migrate, seed, cache:clear, cron, backup, queue:work, user:make-admin, installer:unlock.
- [x] `bin/installer-smoke.php` end-to-end installer test (passed on temporary DB).

### Identity & community (Phase 2/4)
- [x] Registration, login, logout, remember-me (hashed), email verification, password reset.
- [x] TOTP 2FA + recovery codes (AES-GCM at rest), challenge flow.
- [x] Session/device list, remote revoke, revoke-all, password/email/username changes with re-verification.
- [x] Profile editing, avatar upload/re-encode, bio/location/website/signature, presence, badges display.
- [x] Roles (10), permissions (47), scoped forum overrides, suspend/ban, warnings points, audit logs.
- [x] Members directory, profiles, follow/block, recent posts, data export, account anonymization.
- [x] Notifications center with in-app + queued email notifications and preferences.
- [x] Private conversations (1:1 and group), membership checks, leave, notifications.
- [x] Reports/moderation queue, warning issuance.
- [x] Global search (FULLTEXT/LIKE) with permission filtering, tags, filters.

### Forum (Phase 3)
- [x] Categories/forums/subforums, visibility, private gate, password-protected forums, read-only/archived/approval flags.
- [x] Topics with pins, locks, solved answers, prefixes, tags, types, scheduled_at/private fields in schema.
- [x] Posts with quotes, mentions, edit history/reasons, soft delete, counters, attachments.
- [x] Reactions with AJAX, 8 seeded types, reputation delta and duplicate protection.
- [x] Polls: single/multiple, anonymous flag, close dates, result display rules, change-vote, one vote per user/option.
- [x] Bookmarks, subscriptions, read tracking, mark-all-read.
- [x] Rich editor: contenteditable toolbar, preview endpoint, localStorage autosave, quote insertion, HTML sanitized server-side.
- [x] Protected attachment downloads with permission and forum checks.
- [x] SEO: slug URLs, metadata, canonical, JSON-LD website, sitemap.xml and robots.txt.
- [x] Open Graph basics.

### Admin & moderation (Phase 5)
- [x] Dashboard with real counts, 7-day activity, storage, DB/PHP versions, pending queues.
- [x] Users: filter/search, edit profile/role/status, verify, suspend (timed), delete/anonymize, reauth for sensitive actions, superadmin protections.
- [x] Forums/categories: create/edit/delete/archive, toggles, password reset, ordering fields.
- [x] Settings: site/locale/timezone/registration/email verification/maintenance/SEO/features/uploads; SMTP saved to `.env`; test email.
- [x] Themes: list disk manifests, activate + copy CSS, sync settings.
- [x] Languages: DB registry, toggle/default.
- [x] Plugins: discovered manifests, activate/deactivate, error isolation/safe mode.
- [x] Pages: create/edit/delete/publish, sanitized HTML, meta.
- [x] Reports resolution, audit log with filters, maintenance cache clear and maintenance mode.
- [x] Moderation panel: pending reports/topics/posts, resolve, warnings endpoint.

### Extensibility (Phase 6)
- [x] Hooks/filters with priorities; plugin loader contract; example plugin available and activatable (kept inactive in the clean demo UI).
- [x] Three functional themes (Modern Light/Dark/Classic) with per-user theme preference and light/dark/auto toggle.
- [x] Versioned REST API v1: login/register, categories/forums/topics/posts, replies, reactions, users, search, statistics, notifications; bearer tokens with hash storage, revocation/expiry schema; CORS allow-list; rate limits; OpenAPI file.
- [x] OpenAPI 3.1 documentation.
- [x] Apache/Nginx/Docker deployment examples.

### Quality
- [x] PHPUnit unit + MySQL integration suites (32 tests / 86 assertions).
- [x] PHP lint across 264 project PHP files: 0 failures.
- [x] `composer audit`: no advisories.
- [x] HTTP smoke tests for public/admin/API/installer/theme/locale/plugin/queue flows.
- [x] Backup CLI and queue email worker verified.

## QA fixes made during verification

- Router named routes were not registered by fluent `->name()`; fixed and tested.
- Pipeline middleware Request/Response type imports corrected.
- Paginator readonly promotion bug fixed.
- Request::query() now supports retrieving all query parameters.
- View compiler: balanced parentheses for directives, `@forelse/@empty`, auth/guest, selected/checked/disabled; removed unsupported `@php` usage from shipped templates.
- Admin dashboard missing activity max variable fixed.
- Installer final page now honors selected language after installation.
- User theme preference no longer forces default on the admin account created by installer.
- HTMLPurifier unsupported HTML5 attributes/tags removed (`details`, `img loading`), spoiler markup adjusted.
- Topic creation closure missing `$request` fixed.
- Mailer DSN construction and From address fallback fixed; queue email log serialization fixed.
- UTF-8 BOM introduced by shell edits removed from PHP sources.
- Private forum visibility now requires `forum.view_private`.
- Superadmin protection added against demotion/deletion by non-superadmins.
- API CORS default no longer allows arbitrary origins; API throttle applied to all endpoints.
- PSR-4 seeder autoload mapping fixed.

## Pending / roadmap

### Highest priority
- [ ] Permission/role matrix UI and per-forum moderator assignment UI.
- [ ] ZIP installers for plugins/themes with signatures/integrity checks and audit.
- [ ] Widget and menu builders; admin CRUD for widgets/menus.
- [ ] Translation editor UI backed by `translations` table + import/export.
- [ ] Backups UI/restore wizard (CLI backup exists) and off-site adapters.
- [ ] Update manager with signed packages, backup, maintenance, migrations.
- [ ] Email digest scheduler, bounce handling, SMTP live verification.
- [ ] Cursor pagination for huge topics + query profiling/load tests.
- [ ] Step-up reauthentication on all admin mutations.
- [ ] API token scopes enforcement + token management UI.

### Later
- [ ] OAuth (Google/GitHub/Discord), WebAuthn/passkeys, device trust.
- [ ] Payments/subscriptions (Stripe/PayPal/Mercado Pago) with webhooks/idempotency.
- [ ] Real-time chat (WebSockets/SSE), typing indicators.
- [ ] Resources/downloads UI (schema ready), blog/calendar/KB/FAQ, PWA, RSS/Atom, importers.
- [ ] S3/R2 storage adapters, signed URLs.
- [ ] Cookie consent manager (only if non-essential trackers are added).
- [ ] CI pipeline, static analysis baseline expansion, external penetration test.


## Community UI redesign (post-1.0.0)

- New reference-inspired community shell: left channel sidebar, topbar actions,
  central feed, quick composer modal, Popular/Newest/Recent tabs, pinned posts,
  participant stacks, Spark prompt card and members/statistics rail.
- New `public/assets/css/community.css` + `layouts/community.php`, fed by
  `ForumRepository::feed()` and real online/member data.
- Modern Dark activated site-wide with charcoal/violet palette.
- Added realistic demonstration conversations, replies and reactions to the
  local demo database.
- All public views extend layouts.community; pp.css, 	heme.css and community.css are loaded on every public page, including auth, errors, settings, notifications and messages. Active channel and localized role labels are wired.
- Self-hosted Font Awesome Free 6.7.2 replaces all UI icons/emojis (navigation, reactions, forums, badges, editor, admin, installer); legacy icon migration  006_fontawesome_icons.sql applied.
- Glassmorphism layer added to public pages and ACP (blur, translucent surfaces, ambient gradients, gradient borders, glass post cards, modern controls).
- Verified with headless Chrome: modal opens with authenticated channel choices,
  guest modal shows login CTA, mobile 390px has no horizontal overflow; PHPUnit
  (32/86), translation check (0 missing) and lint (240 files, 0 failures) pass.
## Local maintenance notes

```bash
# login as local admin: username admin (password handed off; change it)
# clear caches after editing views/compiled templates
php bin/console.php cache:clear
# process queued emails
php bin/console.php queue:work
# database backup
php bin/console.php backup
# re-run installer (explicit, destructive decision)
php bin/console.php installer:unlock
# then set APP_INSTALLED=false in .env and open /install
```

Apache is served on port **8081** because `localhost:80` in this XAMPP setup is occupied by an
unrelated virtual host. Stop/start Apache from XAMPP Control Panel or use the current process.
If Apache is restarted by the panel, vhost `*:8081` + `Listen 8081` remain configured.
