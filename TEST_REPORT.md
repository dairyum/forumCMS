# TEST_REPORT — NexusForum CMS 1.0.0

**Date:** 2026-12-13  
**Tester:** implementation session (automated + HTTP smoke tests)  
**Environment:** Windows, XAMPP Apache 2.4, PHP 8.2.12, MariaDB 10.4.32, Composer 2.9.7, PHPUnit 10.5.67.

> This report contains results of commands that were actually executed. It is not a
> penetration test and does not guarantee production readiness. Not-executed scenarios are
> listed explicitly at the end.

## 1. Automated test suite

Command:

```bash
php vendor/phpunit/phpunit/phpunit --configuration phpunit.xml
```

Result:

```text
PHPUnit 10.5.67 by Sebastian Bergmann and contributors.
Runtime:       PHP 8.2.12
Configuration: phpunit.xml
................................                                  32 / 32 (100%)
Time: 00:02.107, Memory: 14.00 MB
OK (32 tests, 86 assertions)
```

Coverage of the suite:

- Container autowiring/singletons/instances.
- Router matching, JSON responses, 404, named URL generation.
- Paginator metadata/window.
- Sanitizer XSS removal, JS URL removal, safe formatting, Markdown conversion, plain text.
- TOTP code generation/verification, provisioning URI, recovery codes.
- AES-256-GCM encryption roundtrip and tamper detection.
- Validator required/email/length/confirmation/password policy/nullable.
- Translator es/en keys, placeholders, fallback, browser detection.
- Template rendering with auto-escaping + layouts.
- MySQL integration: schema (77 tables), 10 roles/47 permissions seed; topic creation with sanitization, reply, mention notification, reaction/reputation; soft deletion counters.

## 2. Syntax / static checks

```bash
php -l on every project PHP file (excluding vendor)
```

Result: **264 PHP files checked, 0 failures.**

```bash
composer audit --no-interaction
```

Result: **No security vulnerability advisories found.**

## 3. Installer end-to-end

Command (requires server + local MySQL root):

```bash
php bin/installer-smoke.php http://localhost:8081
```

Result:

```text
OK: welcome
OK: language
OK: requirements
OK: database
OK: site
OK: admin
OK: mail
OK: finish
DATABASE TABLES: 77
USERS: 3
TOPICS: 1
LOCK: yes
INSTALLER SMOKE TEST PASSED
```

The temporary database (`nexusforum_install_test`) was dropped and the original `.env`/lock
restored after the test. A language-mismatch bug on the final screen was found on the first run,
fixed (`applyLanguage()`), and re-tested successfully.

## 4. HTTP smoke tests (XAMPP Apache, http://localhost:8081)

| Scenario | Expected | Observed |
|---|---|---|
| GET `/` anonymous | 200 forum index | 200, forum rows + widgets |
| GET `/f/general-discussion` | 200 topic list | 200 |
| GET `/t/1/welcome-to-nexusforum` | 200 topic | 200 |
| GET `/login`, `/register`, `/members`, `/search?q=...`, `/pages/rules` | 200 | 200 |
| POST `/login` admin credentials | redirect + authenticated session | success, admin menu shown |
| GET `/admin` after login | 200 dashboard | 200, real metrics |
| Admin pages: users, users/1, forums, forums/create, settings, themes, languages, plugins, reports, pages, audit, maintenance | 200 | all 200 |
| GET `/moderation` as admin | 200 queue | 200 |
| GET `/admin` anonymous | redirect to login/403 | redirect/blocked |
| POST topic creation (admin) | topic created + redirect | 200 page with title/body/tags |
| POST reply with `@lumen` | reply + mention notification | reply 200; notification created; job queued |
| POST reaction `love` via AJAX (fresh CSRF) | JSON active/total | `{"ok":true,"active":"love",...}` |
| GET `/search?q=Smoke` | result contains topic | 200, result found |
| GET `/settings` authenticated | 200 | 200 |
| Theme activation Modern Dark | `data-theme-id="modern-dark"` + CSS | 200, both present (restored to light) |
| Locale switch to English | 200 English UI | 200, English strings |
| GET `/sitemap.xml` | 200 XML URL set | 200, valid XML, 1.3 KB |
| GET `/robots.txt` | 200 with sitemap line | 200 |
| Plugin activation (Example Plugin) | footer hook visible | 200, footer badge present |
| API POST `/api/v1/auth/login` | 200 + 64-char token | 200, token 64 |
| API GET `/api/v1/statistics` | 200 JSON | 200 |
| API GET `/api/v1/topics` | 200 JSON | 200 |
| API GET `/api/v1/notifications` with bearer | 200 JSON | 200 |
| Queue worker | sends queued emails, 0 failed | Processed 1, failed 0; `.eml` written (no SMTP) |
| CLI backup | ZIP created | 19 KB `nexusforum-20261213-090356.zip` |

Additional observations:

- A 419 CSRF response was correctly returned when a stale pre-login token was reused for a
  post-login action; obtaining the fresh token from the authenticated page succeeded.
- HTMLPurifier rejected unsupported HTML5 elements/attributes during early topic creation; the
  allow-list was corrected and topic creation then passed.
- A `$request` closure capture bug blocked topic creation; fixed and retested.

## 5. Performance evaluation

No production load test was executed. Orientative observations only:

- Home/forum/topic pages render in a single PHP request with indexed queries and cached compiled
  views; no build tooling or external frontend assets are loaded.
- Core listings use joins and batch-fetch reactions/attachments to avoid per-post queries.
- Per-forum unread counters perform light counts per visible forum; acceptable for small/medium
  boards, to be cached/denormalized for very large communities.
- LCP/INP/CLS targets (≤2.5s/≤200ms/≤0.1 at p75) are documented goals, **not measured** in this
  report.

## 6. Not executed (explicitly)

- Browser-based E2E (Playwright/Selenium) and accessibility audit with assistive tech.
- Load/concurrency tests (k6/JMeter), p75 Core Web Vitals field data.
- Live SMTP delivery, SPF/DKIM/DMARC validation, bounce processing.
- OAuth/passkeys, payment gateways/webhooks, S3/R2, Redis (module absent in this PHP build),
  WebSocket/SSE, PWA.
- External penetration test / security audit.
- Docker build/run (configs provided but not built in this environment).
- Destructive restore-from-backup test (backup creation tested; restore is documented).


## 8. Community UI redesign verification (post-1.0.0)

- Glassmorphism pass verified with headless Chrome screenshots on home, topic and authenticated ACP: ambient gradients, blurred glass surfaces, individual glass post cards, admin glass sidebar/topbar (ackdrop-filter: blur(24px)).
- All public routes return 200 (404 returns 404) and load the shared community.css; mobile 390px remains free of horizontal overflow.
- Font Awesome Free 6.7.2 is self-hosted (public/assets/vendor/fontawesome), CSS and a-solid-900.woff2 return 200 with correct MIME types; authenticated topic/form/admin checks confirm FA classes in reactions, editor toolbar and admin navigation; migration 0006 executed.

- Headless Chrome (CDP) desktop screenshot at 1440×1100 of the new community
  shell: sidebar, composer, tabs, pinned feed card, Spark card and member rail.
- Composer modal interaction: `hidden=false`, body scroll locked; authenticated
  user sees 3 channel choices; guest sees login/register CTA.
- Mobile emulation at 390×844: `scrollWidth === innerWidth === 390`, no
  overflowing elements detected.
- Spark prompt CTA opens the new-topic form with the question prefilled.
- Translations: 0 missing literal keys (es/en).
- PHPUnit: 32 tests / 86 assertions — OK.
- Lint: 240 PHP files, 0 failures.
## 7. Conclusion

The delivered scope is functional and internally verified: installer, authentication, forum
flows, admin/moderation, themes, i18n, plugins, API, queue/email-logging, backups and unit/
integration tests. The items in section 6 remain required before claiming full production
hardening for a high-traffic public community.
