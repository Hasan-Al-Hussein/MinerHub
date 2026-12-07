# MinerHub

MinerHub is a Laravel recruitment assessment for MM International Trading. It lets users register miners, change the pool URL on miners they own, review those changes, and upload a profile picture. It stores configuration without connecting to mining hardware.

## Screenshots

![Populated MinerHub dashboard](docs/screenshots/dashboard.png)

![Add miner drawer filled with fictional data](docs/screenshots/add-miner.png)

| Audit history | Profile and security |
| --- | --- |
| ![Pool changes in the audit history](docs/screenshots/audit-history.png) | ![Profile picture and two-factor settings](docs/screenshots/profile-security.png) |

<p align="center">
  <img src="docs/screenshots/mobile-dashboard.png" alt="Populated MinerHub dashboard on mobile" width="300">
</p>

## Local setup

Use PHP 8.4.1 or newer, Composer 2, and Node.js 22.12+ or 24. PHP needs GD (JPEG, PNG and WebP), Fileinfo, PDO SQLite, and Laravel’s standard extensions, including cURL, Mbstring, OpenSSL and XML.

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm ci
npm run build
php artisan serve
```

On PowerShell, use `Copy-Item .env.example .env` and `New-Item -ItemType File database/database.sqlite`.

Register an account at `http://localhost:8000`. For optional sample data, run `php artisan db:seed` with `APP_ENV=local` on a fresh local database. The demo login is `demo@example.com` / `password`. The seeder skips every other environment, including production with `--force`.

Run `php artisan test` after `composer install`. The suite uses an ephemeral encryption key, in-memory SQLite by default, and isolated storage. It needs no local `.env`, database, or frontend build.

## Verification

The final suite passed **42 tests and 207 assertions** after installing dependencies in a clean checkout, with no local `.env` or database. The production frontend build also passed.

The live Ubuntu deployment and off-server backup restore procedures are documented below. Both remain untested.

## Security decisions

- **Accounts.** Fortify handles registration, login, logout and session regeneration. To enable TOTP, open **Profile & security** and select **Enable two-factor**. If prompted, confirm your password and select **Enable two-factor** again. Scan the QR code and submit a current code. Save the one-time recovery codes shown after confirmation. The profile also supports regeneration and disabling after password confirmation. Login and 2FA challenges are rate-limited.
- **Miners.** An ownership policy returns 404 for inaccessible miners. A pool update accepts only `pool_url`, and the route is limited to five requests per minute per user. Both supported schemes require a DNS hostname, IPv4 address or bracketed IPv6 address and a decimal port from 1 to 65535. Credentials, paths (including a trailing slash), queries and fragments are rejected.
- **Audit.** Each changed URL and its history row commit together, with the actor, UTC timestamp, old URL, new URL and request IP. An unchanged URL produces no entry. The transaction retries recognized contention up to three attempts and returns HTTP 409 if it persists. SQLite ignores row locks and may reject competing writes. If deployed behind a proxy, trust only your own proxy addresses for client IP logging. The app exposes history as read-only, and Eloquent model events block instance updates and deletes. Bulk SQL can still modify history with sufficient database privileges.
- **Avatars.** Server-side MIME, extension, size and dimension checks precede GD decoding. The app re-encodes pixels to a new 256×256 JPEG and stores it under a random name in private storage outside the web root. This rejects disguised PHP and strips appended or embedded data from decodable images. The owner’s authenticated endpoint serves only the stored JPEG with `nosniff`. A failed replacement write preserves the existing avatar.
- **Request and output handling.** Web forms use CSRF tokens. Blade escapes user-controlled values. Miner creation uses validated attributes and assigns ownership through the authenticated user’s relation.

See [CODE_REVIEW.md](CODE_REVIEW.md) for the supplied snippets, findings and corrected implementations.

## Ubuntu deployment and backups

**Server.** On Ubuntu 26.04 LTS, install Nginx, Composer, SQLite, Certbot with its Nginx plugin, and PHP 8.5 CLI/FPM with `curl`, `gd`, `mbstring`, `sqlite3`, `xml` and `zip` extensions. Build assets with Node.js 22.12+ or 24. Use a key-only deploy user, enable security updates, and use UFW to allow SSH from your admin IP and inbound ports 80/443. Use `certbot --nginx` for TLS and HTTP-to-HTTPS redirects. Check renewal with `certbot renew --dry-run`.

**Nginx.** Set the document root to the release’s `public/`, set `client_max_body_size 3m`, deny hidden files except ACME challenges, and pass only the front controller to PHP-FPM.

```nginx
location / { try_files $uri $uri/ /index.php?$query_string; }
location = /index.php {
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $realpath_root/index.php;
    fastcgi_pass unix:/run/php/php8.5-fpm.sock;
}
location ~ \.php(?:/|$) { return 404; }
```

**Release.** Run `composer install --no-dev --optimize-autoloader`, then `npm ci` and `npm run build`. Create a protected `.env` with `APP_ENV=production`, `APP_DEBUG=false`, the HTTPS `APP_URL`, `SESSION_SECURE_COOKIE=true`, and an absolute `DB_DATABASE` pointing to an initialized SQLite file outside the release. Keep the database and private avatar storage persistent. Give PHP-FPM read access to code and `.env`, and write access to `storage/`, `bootstrap/cache/` and the SQLite file and its containing directory. Generate `APP_KEY` once on first install and retain it across releases. Run `php artisan migrate --force`, then run `php artisan config:cache`, `php artisan route:cache` and `php artisan view:cache` separately. Check `nginx -t`, HTTPS `/up` and a login.

**Backups.** Schedule a dedicated backup user to take a consistent SQLite snapshot with `sqlite3 .backup` and archive private avatars in a coordinated backup window. Encrypt with the `age` public key before upload. Keep the decryption key and restore credentials off the web server. Use a separate S3 account with versioning and default Object Lock **compliance retention**. Give the uploader only `PutObject` on the backup prefix. Use unique keys and enforce `If-None-Match: *` in the bucket policy to reject reuse of an existing key. The uploader has no read, list, delete or retention privileges. Keep the Laravel `APP_KEY` and any previous keys in a separate secured vault. Periodically restore a retained version into an isolated environment, decrypt it there, recover the original Laravel keys, and verify login, TOTP and avatars.

## AI workflow

Claude Code implemented the original application. Its initial test suite passed with 29 tests and 143 assertions. I requested an independent Codex audit because the passing suite did not establish how the app handled failures outside its test cases.

Codex introduced a targeted scenario where avatar storage returned a failed write. The app still reported success, pointed the user to the missing replacement, and deleted the previous avatar. The correction checks JPEG encoding and storage success before changing the stored path or removing the previous file. A regression test forces the write to fail and verifies that the response contains a validation error, the stored path and original file remain intact, and no success message is shown.

## Licence

Proprietary. Provided for recruitment evaluation and portfolio demonstration. See [LICENSE](LICENSE). IBM Plex [Sans](public/fonts/ibm-plex-sans-OFL.txt) and [Mono](public/fonts/ibm-plex-mono-OFL.txt) are licensed separately under the SIL Open Font License 1.1.
