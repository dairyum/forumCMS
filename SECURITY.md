# SECURITY — NexusForum CMS

## 1. Supported versions

| Version | Status |
|---|---|
| 1.x | Supported |

Security fixes are applied to the latest 1.x release. Always deploy the current release.

## 2. Reporting a vulnerability

Do **not** open a public issue with exploit details. Send a private report to the project
maintainer including:

- affected version and component;
- reproduction steps or proof of concept;
- impact assessment;
- suggested fix if available.

You should receive an acknowledgement within 72 hours. Please give the maintainer a
reasonable window to ship a fix before public disclosure.

No bug bounty program is currently offered.

## 3. Threat model

### Assets

- User credentials, TOTP seeds, recovery codes, API tokens, remember-me tokens.
- Private conversations, private forums/topics, reports and moderation notes.
- Administrative actions and audit history.
- Uploaded files and backups.
- Database and `.env` configuration (SMTP/DB/APP_KEY).

### Actors

- Anonymous internet visitor.
- Registered member.
- Staff member (moderator / administrator / superadministrator).
- Malicious or compromised plugin/theme package.
- Automated spam/bot traffic.
- Hosting-level attacker (out of application scope).

### Trust boundaries

1. Browser ↔ web server/PHP.
2. Application ↔ MySQL.
3. Application ↔ SMTP server.
4. Application ↔ plugin/theme code (executes **inside** the trust boundary).
5. Application ↔ external payment/webhook providers (not implemented yet).

### STRIDE summary

| Threat | Example | Implemented controls | Residual risk |
|---|---|---|---|
| Spoofing | Credential stuffing, session theft | Argon2id/bcrypt, login rate limit + lockout, session regeneration, HttpOnly/SameSite cookies, hashed remember tokens revocable in DB, TOTP 2FA | No device risk scoring; no WebAuthn yet |
| Tampering | Mass assignment, hidden-field edits | Explicit whitelists per controller/service, server-side validation, prepared statements, RBAC checked server-side, reauth for destructive user actions | Some admin update forms lack step-up reauth |
| Repudiation | Admin deletes content | `audit_logs`, `moderation_logs`, IP + timestamp, logger with redaction | Logs are local files; no remote immutable sink |
| Information disclosure | IDOR on private topics/messages/attachments | Permission + ownership checks on topic/post/attachment/conversation access; private forum gate `forum.view_private`; sitemap/robots exclude private content; API uses same Gate | Per-forum moderator assignment UI incomplete |
| Denial of service | Login floods, post floods, API abuse | DB-atomic rate limits on login/reset/posting/API/reactions/DMs; upload size/pixel limits; SQL indexes | No CDN/WAF included; no per-role quota UI |
| Elevation of privilege | Member edits roles, admin edits superadmin | RBAC with deny/default precedence; superadmin bypass; only superadmins can modify/promote superadmins; role/status changes reauthenticated; permissions checked on every endpoint | Missing granular role-management UI (seeded roles only) |
| RCE | Malicious plugin/upload | Uploads validated/renamed/stored outside public and served via PHP; PHP execution blocked in uploads; no eval in templates; PHP tags neutralized in template sources | **Plugins and themes are trusted PHP code and are not sandboxed** |
| SSRF | Remote image fetch | No server-side remote fetch feature enabled | Future link previews must use allow-lists/timeouts |
| XSS | Stored HTML, mentions, notifications | HTMLPurifier allow-list server-side; auto-escaping template compiler; CSP with nonce; JSON-LD escaped with JSON_HEX_*; no untrusted inline JS | `style-src 'unsafe-inline'` required for dynamic style attributes |
| CSRF | Cross-site admin actions | Token on all state-changing web requests, origin/referer validation, SameSite=Lax, API uses bearer tokens and is exempt from cookie CSRF | Installer has its own session token |
| Open redirect | Login `intended`, locale referer | Intended URL restricted to internal paths; referer host validated; Response::redirect accepts site-controlled URLs only | — |
| Clickjacking | Framing | `X-Frame-Options: DENY`, CSP `frame-ancestors 'none'` | — |
| Session fixation | Pre-login session reuse | `session.use_strict_mode=1`, regenerate on login/periodically, invalidate on privilege transitions | — |
| Path traversal / LFI | Plugin entry, uploads, attachments | realpath containment for plugin entry; upload paths normalized/rejected on `..`; attachments loaded by DB ID | — |
| SQL injection | Search/filter params | Prepared statements for all values; identifiers validated against `^[a-zA-Z0-9_]+$`; no user-controlled table/column | Dynamic `IN (...)` lists use int casting |
| Deserialization | Cache/session payloads | `unserialize(..., ['allowed_classes' => false])` for file cache; no user-supplied serialized data | Redis cache uses PHP serialize; protect Redis |
| Log injection / secret leakage | Credentials in logs | Context redaction list; generic production errors; no passwords/tokens logged | Plugin logs are third-party responsibility |
| Privacy | IP/email retention | IP stored in sessions/audit; data export and account anonymization tools; policies pages; delete/retention commands | Cookie consent manager/tracker blocking not implemented (no trackers shipped) |

## 4. Implemented controls (evidence)

### Authentication and sessions
- `App\Core\Auth`: credential verification, automatic rehash, remember tokens hashed with SHA-256, session hash tracking and remote revocation, lockout counters.
- `App\Services\AuthService`: email verification, password reset single-use tokens (hashed), email change, 2FA setup/confirm/disable, data export, anonymization.
- `App\Services\Totp`: RFC 6238 (SHA-1/30s/6 digits) with recovery codes.
- `App\Core\Encrypter`: AES-256-GCM authenticated encryption for TOTP secrets/recovery codes, key derived from `APP_KEY`.
- `App\Core\Session`: strict mode, HttpOnly, SameSite=Lax, periodic ID rotation, absolute lifetime, flash messages, CSRF token.
- `storage/installed.lock` blocks reinstall; `php bin/console.php installer:unlock` is an explicit admin action.

### Authorization
- `App\Core\Gate`: base role permissions from `role_permissions`; scoped overrides in `forum_permissions`; precedence: superadmin > scoped overrides (forum > category > global; user overrides role; deny wins at equal specificity) > base role.
- Middleware: `Authenticate`, `RequireAdmin`, `RequireModerator`, `ApiAuthenticate`.
- Controllers call `authorize()`/`can()` with forum/category context; ownership checks for edits/deletes/answers.
- Private forums now require `forum.view_private`, not merely authentication.

### Input / output
- `App\Core\Validator` server-side rules; file validation separate.
- `App\Services\Sanitizer` uses HTMLPurifier (strict allow-list, safe URI schemes, no iframes/scripts/JS URLs) and converts Markdown/BBCode before purification.
- `App\Core\View` auto-escapes `{{ }}`; raw output is only used for sanitized content and internal SVG icons.
- `App\Services\FileStorage`: MIME sniffing, extension allow/deny lists, random names, image dimension checks, SVG/HTML/PHP blocked, private storage outside public; avatars re-encoded server-side to WebP/JPEG.
- Attachments route checks forum visibility + `forum.download` + topic deletion before streaming with `X-Content-Type-Options: nosniff` and `Content-Disposition`.

### Transport and headers
`App\Middleware\SecurityHeaders`: CSP with per-request nonce, `default-src 'self'`, object-src none, frame-ancestors none, restricted connect/img/frame sources, HSTS over HTTPS; X-Content-Type-Options, X-Frame-Options, Referrer-Policy, Permissions-Policy, COOP.
Cookies become Secure when HTTPS is detected; `FORCE_HTTPS` is available for reverse-proxy deployments.

### Abuse prevention
- DB-atomic fixed-window limiter (`RateLimiter`) for login (IP + identity), password reset, topic creation, replies, reactions, DMs and API.
- Login attempts recorded (email/IP/user-agent/success) with lockout after 5 failures (configurable).
- `login_attempts` retention cleanup in `cron`; expired tokens/read notifications cleanup.
- Upload quotas not yet configurable per group; size/extension limits are enforced.

### Data and operations
- All queries through PDO prepared statements; transactions for multi-table invariants.
- UTC storage; timezone-aware display.
- Audit log for admin actions (user changes, forums/categories, pages, themes, reports, settings, maintenance); moderation log for moderation actions.
- Logger redacts password/token/secret keys and writes outside public root.
- `.env`/config outside public; uploads/backups/logs outside public.
- `composer audit` currently reports **no advisories**.
- Backup CLI creates a database-only ZIP under `storage/backups` with a manifest; config/uploads/themes/plugins must be backed up separately.
- Installer creates the database `.env` with a random `APP_KEY`, no default credentials, and locks after success.

## 5. Known limitations (honest disclosure)

1. **Plugins/themes are not sandboxed.** They run PHP with application privileges. Only trusted packages should be installed; the loader validates paths and isolates boot errors, but it cannot make malicious code safe.
2. **No OAuth, WebAuthn/passkeys, or email OTP implementation yet.** TOTP 2FA is implemented.
3. **No Web Push/WebSocket/SSE real-time transport.** AJAX/interactions are implemented; chat is request-based.
4. **Email delivery is basic.** Notifications queue emails and `queue:work` sends them; digests/bounce handling and SMTP delivery tests against a live server are pending. Without SMTP, `.eml` files are written to a protected log directory.
5. **Cookie consent UI is not implemented.** The shipped CMS itself does not load analytics/marketing trackers; legal pages are templates and must be adapted.
6. **Payments, subscriptions, paid resources, OAuth providers, PWA, importers, blog/calendar/KB are not implemented**; their schema placeholders exist for future phases.
7. **No formal external penetration test or load test has been performed.** The included reports are functional/automated test results, not a guarantee of production readiness.
8. **Admin step-up reauthentication** is required for user suspension/deletion but not yet for every settings/theme/plugin change.
9. **Response headers on fatal/early error pages are a reduced subset** (the CSP is applied to normal responses; errors still set nosniff/referrer/no-store).
10. **API tokens are all-scopes** (`["*"]`) and scopes are not individually enforced yet, although tokens are revocable and expirable by schema. Do not issue tokens to untrusted integrations.
11. **Per-forum moderator assignment UI** and fine-grained permission override UI are pending; the database and Gate support scoped overrides.

## 6. Production deployment checklist

- [ ] HTTPS with a valid certificate; redirect HTTP → HTTPS; set `APP_URL` to the HTTPS origin.
- [ ] `APP_ENV=production`, `APP_DEBUG=false`.
- [ ] Unique `APP_KEY` (installer generates `base64:` random 32 bytes); keep `.env` outside VCS.
- [ ] Dedicated MySQL user with only CRUD/INDEX privileges on the CMS database (installer may need temporary schema privileges).
- [ ] Web root points to `public/`; block dotfiles, `.env`, storage, vendor, backups.
- [ ] Writable only: `storage/*` and `public/media`; everything else read-only for the web user.
- [ ] SMTP configured; SPF/DKIM/DMARC published; test verification and reset emails.
- [ ] Cron: `php bin/console.php cron` every 5 minutes; `php bin/console.php queue:work` every minute (or a long-running worker).
- [ ] Off-site encrypted backups of DB + `.env` + uploads/themes/plugins; test restore quarterly.
- [ ] Change the development superadmin password, remove demo content, disable unused plugins.
- [ ] Review roles/permissions, private forums and registration options.
- [ ] Set `CORS_ALLOWED_ORIGINS` only if an external trusted frontend uses the API.
- [ ] Add WAF/rate limiting at the edge for public communities.
- [ ] Monitor `storage/logs`, failed jobs and disk space.
- [ ] Run `composer audit` and update dependencies; re-run PHPUnit and smoke tests after updates.

## 7. Cryptographic notes

- Password hashing uses `password_hash` (Argon2id when compiled, otherwise bcrypt cost 12) and `password_verify`; no custom KDF.
- Tokens use `random_bytes()`; only hashes are stored for verification/reset/remember/API tokens.
- TOTP follows RFC 6238; no custom symmetric cipher.
- Stored TOTP secrets use AES-256-GCM from `App\Core\Encrypter`; key derived via SHA-256 from `APP_KEY`. Rotating `APP_KEY` invalidates existing secrets (users must re-enroll 2FA).
- No PAN/card data is ever stored by the application; payment modules are not implemented.
