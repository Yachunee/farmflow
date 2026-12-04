# Security: deployment hardening and backlog

Findings from the security review of 2026-12-04. The review found no critical vulnerabilities:
- Every route checks a permission.
- Farm data is scoped to the user's farm.
- Device tokens are stored only as SHA-256 hashes.
- A device cannot read or acknowledge another device's commands.

This file lists the configuration that must be set when the app is hosted, and the improvements still to do.

## Part 1: before hosting (required configuration)

These are settings, not code changes. Skipping them causes real problems in production.

### 1.1 Production environment values

`.env.example` is set up for local development. On the server, set:

```dotenv
APP_ENV=production
APP_DEBUG=false              # true shows stack traces, config values and queries to visitors
APP_URL=https://your-domain
LOG_LEVEL=warning
SESSION_SECURE_COOKIE=true   # session cookie only over HTTPS
SESSION_ENCRYPT=true         # session rows in the DB are encrypted
```

Generate a fresh `APP_KEY` on the server with `php artisan key:generate`. Never reuse the local key.

When `APP_ENV=production`:
- The strong password rule is switched on (`AppServiceProvider::configureDefaults`).
- Destructive DB commands are blocked.

### 1.2 Seed passwords

`DatabaseSeeder` creates the seeded accounts, including `sysadmin@farmflow.test`, with `SYSADMIN_PASSWORD` and `FARMADMIN_PASSWORD`.
- Outside `APP_ENV=local`, it refuses to run while either is empty.
- With `APP_ENV=local`, it falls back to the password `password`.

Never seed a hosted database while `APP_ENV=local`. Set both env values first, and override `SYSADMIN_EMAIL` with a real address.

### 1.3 Trusted proxies (required behind a load balancer or Cloudflare)

`AuthenticateDevice` locks out an IP after 20 bad device tokens in a minute (`app/Http/Middleware/AuthenticateDevice.php`). Behind a proxy, Laravel sees every request as coming from the proxy's IP. Anyone sending 20 bad tokens would then lock out **every** ESP32 at once, and irrigation would stop. Audit log IPs and the login rate limit have the same problem.

Fix: trust only your proxy, in `bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware): void {
    // Your load balancer / Cloudflare IP ranges.
    $middleware->trustProxies(at: ['10.0.0.0/8', '172.16.0.0/12']);
    // ...existing middleware config
})
```

Use `at: '*'` only if the server cannot be reached except through the proxy. Otherwise any client can fake its IP with `X-Forwarded-For`.

### 1.4 HTTPS

Serve only over HTTPS. Devices send their bearer token in every request, so plain HTTP exposes it. Update the ESP32 firmware's base URL to `https://`.

## Part 2: future updates (backlog)

Ordered by priority. None of these blocks a first deployment.

| # | Issue | Where | Suggested fix |
|---|-------|-------|---------------|
| 1 | No two-factor authentication. The system admin can register devices, rotate tokens and create users with only a password. | `config/fortify.php` (features list) | Enable `Features::twoFactorAuthentication()` and add the settings page. Require it for system admins. |
| 2 | The crop catalog is shared by all farms, and any farm admin can rename, retune or delete crops other farms use. Crop edits are not audited. | `app/Http/Controllers/Farm/CropController.php`, `CropRequest.php` | Give `crops.manage` to the system admin only, or add `farm_id` to crops. Audit changes. |
| 3 | No security headers (CSP, HSTS, X-Frame-Options, Referrer-Policy). | none yet | Add a middleware. The CSP must allow the hosts the map picker uses: `*.tile.openstreetmap.org`, `server.arcgisonline.com`, `photon.komoot.io`, `api.open-meteo.com`. |
| 4 | The seeder gives the system admin a `farm_id`, which mixes tenant boundaries (the audit log narrows to that farm, and farm policies pass). | `database/seeders/DatabaseSeeder.php` | Seed the system admin with `farm_id = null`. |
| 5 | The audit log shows farm admins the IP address of system-admin actions on their farm. A farm admin with no farm sees every farm's log. | `app/Http/Controllers/AuditLogController.php` | Hide `ip_address` from non-system-admins. Put the route behind `EnsureUserHasFarm` for farm admins. |
| 6 | A new device token is flashed into the session, and the session is stored unencrypted in the DB until the next request. | `Admin/DeviceController.php` (`deviceToken` flash) | Covered by `SESSION_ENCRYPT=true` (1.1). |
| 7 | The Open-Meteo API key (paid plan only) is sent in the query string, so it can appear in error logs. | `app/Services/WeatherService.php` | Redact the URL when reporting the error. |
| 8 | `farmflow:simulate-device --rotate` resets a real device's token, and `--url` sends the token to any host. Shell access only. | `app/Console/Commands/SimulateDevice.php` | Refuse to run when `app()->isProduction()`. |
| 9 | Other models still use sequential integer ids in URLs: farms, users, locations, schedules, recommendations, device commands. Every one is authorization-checked, so they only leak counts. | `routes/web.php`, `routes/api.php` | Same pattern as devices, if wanted: a `uuid` column, `HasUuids` with `uniqueIds()`, and `getRouteKeyName()`. |
| 10 | Devices choose their own reading timestamps, up to 7 days back. | `app/Http/Requests/Api/StoreReadingsRequest.php` | Narrow the window if backfill is not needed. |

## Done

- **Device UUIDs (2026-12-04):** admin device URLs use a random `uuid` (`/admin/devices/{uuid}`), and the integer id is no longer sent to the browser. ESP32 authentication was never id-based: it uses the bearer token.
