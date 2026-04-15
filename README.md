# Translation Management Service

API-driven Laravel 13 service for storing, searching, and exporting localized translations with token authentication, scalable bulk seeding, and performance-focused export caching.

## Highlights

- Normalized schema with `translation_keys`, `translations`, `locales`, and `tags`
- Token-based auth without external auth packages
- Search by key, locale, content, and tags
- Export endpoint optimized with cached JSON payloads, `ETag`, `Last-Modified`, and CDN-friendly headers
- Bulk seed command for 100k+ translation rows
- Docker and OpenAPI deliverables included
- Feature and unit tests covering auth, CRUD, export freshness, seeding, and performance assertions

## Design Choices

- Translations are normalized by key and locale so tags live at the translation-key level and do not need to be duplicated per locale.
- The export endpoint caches the final JSON body, not just hydrated models, which keeps repeated responses fast and minimizes encode overhead.
- A write-driven export version is bumped on create, update, and bulk seed operations so cached exports are always invalidated immediately after data changes.
- MySQL gets full-text indexes for key and content search; SQLite falls back to `LIKE` for portability in local tests.

## Local Setup

1. Install dependencies:

```bash
composer install
php -r "file_exists('.env') || copy('.env.example', '.env');"
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan key:generate
php artisan migrate --seed
```

2. Start the app:

```bash
php artisan serve
```

3. Default seeded credentials:

- Email: `admin@example.com`
- Password: `password`

## Docker Setup

```bash
docker compose up --build
```

The API will be available at `http://localhost:8000`.

## Authentication

Issue a token:

```bash
curl -X POST http://localhost:8000/api/auth/token \
  -H "Content-Type: application/json" \
  -d "{\"email\":\"admin@example.com\",\"password\":\"password\"}"
```

Use the returned bearer token for all translation endpoints.

## API Endpoints

- `POST /api/auth/token`
- `DELETE /api/auth/token`
- `GET /api/translations`
- `POST /api/translations`
- `GET /api/translations/{id}`
- `PUT /api/translations/{id}`
- `GET /api/translations/export/{locale}`

OpenAPI spec: `openapi.yaml`

## Example Requests

Create a translation:

```bash
curl -X POST http://localhost:8000/api/translations \
  -H "Authorization: Bearer <token>" \
  -H "Content-Type: application/json" \
  -d "{\"key\":\"dashboard.title\",\"locale\":\"en\",\"content\":\"Dashboard\",\"tags\":[\"web\",\"mobile\"]}"
```

Search translations:

```bash
curl "http://localhost:8000/api/translations?key=dashboard&tags=web" \
  -H "Authorization: Bearer <token>"
```

Export translations:

```bash
curl "http://localhost:8000/api/translations/export/en?tags=web" \
  -H "Authorization: Bearer <token>"
```

## Bulk Data Seeding

Seed at least 100k rows:

```bash
php artisan translations:seed-bulk 120000 --chunk=1000 --locales=en,fr,es --tags=web,mobile,desktop
```

The command creates enough translation keys to produce at least the requested translation-row count across the selected locales.

## Testing

Run the suite:

```bash
php artisan test
```

Current status in this environment:

- `13` tests passing
- Export performance assertion under `500ms` for seeded data

Code coverage percentage could not be generated here because no PHP coverage driver (`Xdebug`, `PCOV`, or compatible phpdbg coverage support) is available in the environment.

## Notes

- Default local development uses SQLite for speed.
- Docker uses MySQL 8.4 to align with the optimized full-text search path.
- Export responses include `ETag`, `Cache-Control`, and `Surrogate-Control` headers so reverse proxies or CDNs can safely revalidate rather than serving stale data.
