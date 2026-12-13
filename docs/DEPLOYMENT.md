# Deployment guide

## 1. Production checklist

- PHP 8.2/8.3 with required extensions (`pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `intl`, `zip`).
- MySQL 8/MariaDB with a dedicated least-privilege user.
- DocumentRoot = `public/`; project root outside the web root.
- `.env` outside VCS, mode 640, unique `APP_KEY`.
- HTTPS mandatory; `APP_URL=https://...`; HSTS emitted only over HTTPS.
- `APP_ENV=production`, `APP_DEBUG=false`.
- Writable `storage/*` and `public/media`; everything else read-only to the web user.
- Cron + queue worker; off-site backups; log monitoring.

## 2. Apache (tested locally with XAMPP)

Example: `deployment/apache-nexusforum.conf`.

```apache
<VirtualHost *:80>
    ServerName forum.example.com
    DocumentRoot /var/www/nexusforum/public
    <Directory /var/www/nexusforum/public>
        Options FollowSymLinks
        AllowOverride All
        Require all granted
        DirectoryIndex index.php
    </Directory>
    ErrorLog ${APACHE_LOG_DIR}/nexusforum-error.log
    CustomLog ${APACHE_LOG_DIR}/nexusforum-access.log combined
</VirtualHost>
```

Enable `rewrite` and `headers`. `public/.htaccess` sends requests to `index.php` and blocks
sensitive extensions. For the current XAMPP workspace, a vhost on `*:8081` is already configured
with `Listen 8081` because port 80 belongs to another vhost.

## 3. Nginx + PHP-FPM

Example: `deployment/nginx-nexusforum.conf`. Use `try_files $uri /index.php?$query_string`,
deny dotfiles, deny `storage/vendor/.env` (outside root anyway), set `client_max_body_size`, and
serve PHP only from `public/index.php` (`try_files` ensures this).

## 4. cPanel (shared hosting)

1. Upload files outside `public_html` (e.g. `/home/user/nexusforum`).
2. In cPanel → Domains, set the document root of the (sub)domain to `nexusforum/public`.
   If the host cannot change docroot, use `.htaccess` redirects carefully or a subdomain docroot.
3. Create a MySQL database/user in cPanel and grant privileges.
4. PHP: select 8.2/8.3; enable `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `intl`, `zip`.
5. Run the web installer at `/install`.
6. Set cron in cPanel:
   - every 5 min: `cd /home/user/nexusforum && /usr/local/bin/php bin/console.php cron`
   - every minute: `... bin/console.php queue:work`
7. Configure SMTP with the hosting provider or an external relay; publish SPF/DKIM/DMARC.

## 5. VPS / dedicated

- Point Nginx/Apache at `public/`, PHP-FPM pool with a dedicated user.
- Use MySQL with a limited user; enable slow query log.
- Enable Redis if available (ext-redis) and set `CACHE_DRIVER=redis`; otherwise keep `file`.
- Use systemd or supervisor for queue workers if you prefer a long-running `queue:work`
  (the CLI command processes a batch and exits; cron every minute is fine).
- Put uploads/backups on an encrypted volume; back up `.env` separately.
- Firewall: only 80/443 public; DB/Redis bound to localhost/private network.

## 6. Docker

`Dockerfile` (php:8.3-apache, pdo_mysql/intl/zip/opcache, DocumentRoot public) and
`docker-compose.yml` (app + MySQL 8.4, storage volume, optional Redis) are provided.

```bash
docker compose build
docker compose up -d
# open http://localhost:8081/install
```

The compose environment is example-only; change all passwords, mount `.env` or run the installer.
No Docker build was executed in this environment.

## 7. HTTPS

- Use Let's Encrypt (certbot) or your provider certificate.
- Redirect all HTTP to HTTPS; keep HSTS only when the certificate is stable.
- Behind a proxy/CDN, set `TRUSTED_PROXIES` when you implement trusted header handling; the
  current app detects HTTPS from `HTTPS`/`X-Forwarded-Proto` but does not trust arbitrary proxies.
- Session cookies become `Secure` when HTTPS is detected; set `SESSION_SECURE=true` if the
  proxy terminates TLS and strips the flag.

## 8. SMTP, SPF, DKIM, DMARC

- ACP → Settings → Email writes `MAIL_*` to `.env`; send a test email.
- Without SMTP the Mailer writes `.eml` files to `storage/logs/mail` (protected) for development.
- DNS: SPF authorizing the SMTP provider, DKIM key from the provider, DMARC policy starting with
  `p=none` then tightening. Use a dedicated subdomain for From if possible.
- Queue worker: `php bin/console.php queue:work --limit=100` every minute. Responses include
  verification/reset and notification emails (reply/mention/quote/message/warning/follow/reaction).

## 9. Redis

- Install `php-redis`; set `CACHE_DRIVER=redis` and Redis host/password.
- Cache uses a configurable prefix; protect Redis with auth and network ACLs.
- Sessions currently use PHP files; `SESSION_DRIVER` is reserved for a future Redis session handler.

## 10. Cron and queue

```cron
*/5 * * * * cd /var/www/nexusforum && php bin/console.php cron >> storage/logs/cron.log 2>&1
* * * * *   cd /var/www/nexusforum && php bin/console.php queue:work --limit=100 >> storage/logs/queue.log 2>&1
```

`cron` purges expired rate limits/tokens/read notifications and touches scheduled task timestamps.
`queue:work` sends notification emails, retries up to 3 attempts, then stores failures in
`failed_jobs`. Monitor failed jobs (`SELECT * FROM failed_jobs`).

## 11. Backups and restore

Create (database-only ZIP + manifest):

```bash
php bin/console.php backup
```

Also back up separately: `.env`, `storage/uploads`, `storage/logs` (optional), `themes/`,
`plugins/`, custom certificate keys, and `public/media`.

Restore outline:

1. Put the application in maintenance mode (ACP → Maintenance).
2. Restore `.env` and verify `APP_KEY` matches encrypted data (2FA secrets).
3. Restore the database from `database.sql` in the ZIP.
4. Restore uploads/themes/plugins/public media.
5. Clear caches (`php bin/console.php cache:clear`) and run `php bin/console.php migrate`.
6. Verify login, topics, uploads and email. Exit maintenance.

Test restores periodically. Backups are only useful if a restore has been validated.

## 12. Updates (manual today)

The signed update manager is pending. Current safe process:

1. Back up DB + files.
2. Enable maintenance mode.
3. Deploy new files (keep `.env`, storage, custom themes/plugins).
4. `composer install --no-dev --optimize-autoloader`.
5. `php bin/console.php migrate`.
6. `php bin/console.php cache:clear`.
7. Run smoke tests/`composer test`, then exit maintenance.

Never download and execute unsigned remote code automatically.

## 13. Performance tuning

- Enable OPcache (`opcache.enable=1`, `validate_timestamps=1` in dev, tune for production).
- Use Redis/file cache; keep compiled views.
- Add a reverse proxy/CDN for static assets; enable gzip/brotli.
- Serve images in WebP/AVIF; use `loading="lazy"` in custom templates (core editor allows image tags without lazy attr).
- Tune MySQL buffer pool and slow-query log; verify indexes with `EXPLAIN`.
- Add cursor pagination if topics exceed tens of thousands of posts.
- Measure p75 LCP/INP/CLS on real users; do not claim targets without measurements.

## 14. Troubleshooting

- 500 after deploy: check `storage/logs/nexus-*.log`, `APP_DEBUG` temporarily in a private environment only.
- 419: CSRF/session cookie mismatch; verify `APP_URL`, HTTPS, `SESSION_SECURE`, proxy headers.
- 403/404: DocumentRoot, rewrite, permissions, private forum rules.
- Emails not sending: SMTP credentials, port/encryption, SPF/DKIM/DMARC, queue worker.
- Queue stuck: check `jobs`, `failed_jobs`, run `queue:work` manually.
- Installer blocked: expected; use `php bin/console.php installer:unlock` only with authorization.
