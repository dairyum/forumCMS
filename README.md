# NexusForum CMS

A professional, modular forum CMS built with native PHP 8, PDO, MySQL/MariaDB and a
dependency-light frontend. No framework and no Node.js are required in production.

The bundled demo community is branded **Vespera** and runs in English. The platform itself is
NexusForum CMS; the community name, tagline, legal pages and content are configurable.

---

## Status

**Phase 1 — Core: complete.** The application installs, authenticates users, serves
forums/topics/posts, ships an admin panel, moderation queue, themes, translations, a plugin
loader, a REST API and automated tests.

See [`PROGRESS.md`](PROGRESS.md) for the exact implemented/pending matrix. Advanced modules from
later phases (payments, OAuth, WebAuthn, real-time chat, PWA, update manager) are documented as
pending and are not presented as finished.

**Local demo:** <http://localhost:8081> (XAMPP Apache). The public site is currently in
maintenance mode; administrators can sign in at `/login` and reopen it from
**Administration → Maintenance**.

---

## Highlights

- Native PHP 8 OOP / MVC with front controller, router, middleware pipeline and DI container.
- PDO prepared statements everywhere; InnoDB/utf8mb4 schema with 77 tables and versioned migrations.
- Secure sessions, CSRF protection, Argon2id/bcrypt hashing, rate limiting and security headers.
- Users, registration, email verification, password reset, TOTP 2FA, profiles, roles and granular permissions.
- Categories, forums, subforums, topics, posts, quotes, mentions, tags, polls, attachments, reactions, bookmarks and subscriptions.
- Notification center, private conversations, reports and a moderation queue.
- Admin dashboard, users, forums/categories, settings, themes, languages, plugins, pages, reports, audit log and maintenance.
- Three themes: Modern Light, Modern Dark and Classic Community.
- English UI active by default; a complete Spanish language pack remains available for activation.
- Self-hosted Font Awesome Free icon system (no external CDN).
- REST API v1 with bearer tokens, rate limits, JSON errors and OpenAPI documentation.
- Web installer and CLI installer, migrations, seeders and smoke checks.
- PHPUnit unit + MySQL integration tests, security documentation and deployment examples.

## Requirements

- PHP **8.2+** (8.3 recommended; tested on XAMPP PHP 8.2.12)
- MySQL 8+ or MariaDB 10.4+ (tested on MariaDB 10.4.32)
- Extensions: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `json`, `ctype`, `gd`; `zip` and `intl` recommended.
- Composer 2 (HTMLPurifier, CommonMark, Symfony Mailer, PHPUnit).
- Apache with `mod_rewrite` or Nginx.

## Quick start (XAMPP)

The workspace is wired to XAMPP Apache on port **8081** through a dedicated VirtualHost
(`C:/xampp/apache/conf/extra/httpd-vhosts.conf` plus `Listen 8081`).

1. Start Apache and MySQL in XAMPP.
2. Open <http://localhost:8081>.
3. Sign in with the local superadmin account created during setup and change its password.
4. Administration: <http://localhost:8081/admin>.

If you install from scratch, the web installer is available at `/install` while
`storage/installed.lock` does not exist and `APP_INSTALLED=false`.

### CLI installation

```bash
php bin/console.php install \
  --name="Vespera" --url="http://localhost:8081" --locale=en --timezone=UTC \
  --db-host=127.0.0.1 --db-port=3306 --db-name=nexusforum \
  --db-user=root --db-pass= \
  --admin-user=admin --admin-email=admin@example.com \
  --admin-pass="ChooseA-Strong-Password1" --demo
```

## Useful commands

```bash
composer test                         # PHPUnit (unit + MySQL integration)
composer lint                         # PHP syntax check
php bin/console.php migrate           # apply pending migrations
php bin/console.php seed              # idempotent default seeders
php bin/console.php cache:clear       # clear app + compiled template cache
php bin/console.php cron              # run due scheduled tasks / housekeeping
php bin/console.php queue:work        # send queued notification emails
php bin/console.php backup            # database ZIP backup in storage/backups
php bin/console.php user:make-admin --user=username
php bin/check-translations.php        # report missing literal translation keys
```

## Structure

```text
app/               Core, controllers, repositories, services, middleware, helpers
bootstrap/         Autoload, application bootstrap, PSR-3 fallback
config/            Environment-backed configuration
database/          SQL migrations, seeders
installer/         Installer namespace/assets
public/            ONLY public web root (front controller, assets, media)
resources/         Views, languages (en/es), email templates
routes/            web.php, forum.php, admin.php, api.php, install.php
themes/            Theme sources (Modern Light, Modern Dark, Classic Community)
plugins/           Example plugin contract demonstration
storage/           cache, logs, sessions, uploads, backups (never public)
tests/             PHPUnit unit + integration suites
docs/              Installation, administration, developer, API, deployment docs
deployment/        Apache/Nginx production examples
bin/               CLI tools and smoke tests
```

## Documentation

- [Architecture](ARCHITECTURE.md)
- [Installation](docs/INSTALL.md)
- [Administration](docs/ADMIN.md)
- [Developer guide](docs/DEVELOPER.md)
- [REST API](docs/API.md) · [OpenAPI 3.1](docs/openapi.yaml)
- [Deployment](docs/DEPLOYMENT.md)
- [Security policy and threat model](SECURITY.md)
- [Project plan](PROJECT_PLAN.md) · [Progress](PROGRESS.md) · [Test report](TEST_REPORT.md) · [Changelog](CHANGELOG.md)

## Security

Security is a design requirement: prepared statements, contextual escaping, server-side
sanitization with HTMLPurifier, CSRF tokens, strict session handling, RBAC checks on sensitive
actions, upload MIME/extension validation, rate limiting, audit logs and a locked installer.
See [`SECURITY.md`](SECURITY.md) for controls, residual risks and responsible disclosure.

## License

MIT. Third-party dependencies retain their own licenses (HTMLPurifier LGPL-2.1+, CommonMark
BSD-3-Clause, Symfony Mailer MIT, PHPUnit BSD-3-Clause, Font Awesome Free: CC BY 4.0 icons,
SIL OFL fonts, MIT code — self-hosted under `public/assets/vendor/fontawesome/`).
