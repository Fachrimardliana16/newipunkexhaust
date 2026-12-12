# Production and multi-node readiness

The application is single-node by default. This file lists the settings that
must change before running more than one application node or accepting real
traffic.

## 1. PHP and environment

- PHP **8.5+** with the extensions listed in `README.md`.
- `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain`.
- `SESSION_SECURE_COOKIE=true` and `SESSION_ENCRYPT=true`.
- Run `php artisan config:cache && php artisan route:cache && php artisan view:cache`
  after every deploy.

## 2. Database, session, cache, queue

| Concern | Single node | Multi-node |
| --- | --- | --- |
| Database | SQLite + WAL | MySQL 8 / PostgreSQL |
| Session | `file` | Redis or shared database |
| Cache / rate limiter / locks | `file` | Redis |
| Queue | `database` | Redis or shared database + workers |

Set `DB_CONNECTION`, `SESSION_DRIVER`, `CACHE_STORE`, and `QUEUE_CONNECTION`
accordingly. Keep `after_commit` enabled on the queue connection (already the
default in `config/queue.php`) so jobs are not dispatched before the order
transaction commits.

The scheduler must run on **one** node only (or use `onOneServer()` with a
shared cache). `withoutOverlapping()` alone uses a local file lock and does not
prevent two nodes from running the same task.

## 3. Media and proofs

- Public media: shared volume or S3/R2 object storage. The application stores
  public media on the `public` disk and private transfer proofs on `local`.
  Both paths must point to shared storage in a multi-node setup.
- For a single server, run `php artisan storage:link` and let Nginx/Apache serve
  `/storage/*` directly. `config/filesystems.php` keeps `serve` disabled by
  default so images do not consume PHP workers.
- Restrict direct access to private proof files; they are served through
  signed URLs from the admin panel.

## 4. Static assets and cache headers

Nginx example:

```nginx
location /build/ {
    try_files $uri =404;
    add_header Cache-Control "public, max-age=31536000, immutable";
    access_log off;
}

location /storage/ {
    try_files $uri =404;
    add_header Cache-Control "public, max-age=2592000, must-revalidate";
    access_log off;
}

location = /sw.js {
    add_header Cache-Control "no-cache, must-revalidate";
    add_header Service-Worker-Allowed "/";
}
```

`public/.htaccess` contains the Apache equivalent. Do not cache HTML or
Livewire responses: they contain per-session CSRF tokens.

## 5. Trusted proxy

If a load balancer terminates TLS, set `IKK_TRUSTED_PROXIES` to its CIDR range.
Never use `*`: a client could spoof `X-Forwarded-For` and bypass rate limits.

## 6. Verification

```bash
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan schedule:run
```

Smoke-test checkout, stock reservation, coupon usage, PayPal webhook, contact
email, and signed proof URLs on each node.
