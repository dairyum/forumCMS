# REST API v1

Base URL: `https://your-domain/api/v1` (local: `http://localhost:8081/api/v1`).

OpenAPI 3.1: [`openapi.yaml`](openapi.yaml).

## Authentication

1. `POST /auth/login` with JSON `{ "login": "admin", "password": "..." }`.
2. Response contains `token` (64 hex chars). Send `Authorization: Bearer <token>`.
3. Tokens are stored as SHA-256 hashes, can be revoked/expire in DB, and are checked against the
   user's status on every request. TOTP-protected accounts must use the web login flow first.
4. `POST /auth/register` is available when registration is enabled. A token is returned only if
   the account is immediately active.

Rate limit: per IP + method + path, default 60 requests / 60 seconds
(`config/api.php`, response headers `X-RateLimit-Limit`, `X-RateLimit-Remaining`, `Retry-After` on 429).

CORS: same-origin by default. Set `CORS_ALLOWED_ORIGINS=https://app.example.com` (comma-separated)
to allow trusted frontends. Wildcard is supported only when explicitly configured as `*`.

## Response format

Success:

```json
{ "data": { }, "meta": { "total": 1, "page": 1, "per_page": 20 } }
```

Error:

```json
{ "error": "Validation failed.", "code": "validation_error", "errors": { "email": ["..."] } }
```

HTTP codes: 200 OK, 201 Created, 204 No Content, 401 authentication, 403 permission,
404 missing/private, 422 validation, 429 throttled, 500 unexpected.

Private content is always filtered by the same permission engine as the web UI.

## Endpoints

| Method | Path | Auth | Description |
|---|---|---|---|
| POST | `/auth/login` | — | Login and obtain a bearer token |
| POST | `/auth/register` | — | Register (subject to site settings) |
| GET | `/categories` | — | Visible categories with forums |
| GET | `/forums` | — | Visible forums |
| GET | `/topics?forum_id=&q=&sort=&page=&per_page=` | — | Public topics (search when `q`) |
| GET | `/topics/{id}` | — | Topic + first 20 posts |
| GET | `/topics/{id}/posts?page=&per_page=` | — | Paginated posts |
| POST | `/topics` | Bearer | Create topic (`forum_id`, `title`, `content`, `content_format`) |
| POST | `/topics/{id}/posts` | Bearer | Reply (`content`, `parent_id?`) |
| GET | `/posts/{id}` | — | Post with reaction counts |
| POST | `/posts/{id}/reactions` | Bearer | Toggle reaction (`reaction` slug) |
| GET | `/users/{id}` | — | Public profile |
| GET | `/search?q=&sort=&tag=&author=` | — | Topics + users search |
| GET | `/statistics` | — | Public community statistics |
| GET | `/notifications` | Bearer | Current user notifications |
| POST | `/notifications/{id}/read` | Bearer | Mark notification read |

All mutating endpoints validate input server-side and enforce `forum.*`/`admin.*` permissions.

## Examples

```bash
curl -s -X POST http://localhost:8081/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{"login":"admin","password":"your-password"}'
```

```bash
TOKEN="..."
curl -s http://localhost:8081/api/v1/topics?page=1 \
  -H "Accept: application/json"
curl -s http://localhost:8081/api/v1/notifications \
  -H "Authorization: Bearer $TOKEN"
```

```bash
curl -s -X POST http://localhost:8081/api/v1/topics/1/posts \
  -H "Authorization: Bearer $TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"content":"<p>Hello from the API</p>","content_format":"html"}'
```

## Scopes and limitations

- Tokens currently carry `["*"]`; per-scope enforcement is a documented pending item.
- Webhook dispatch and token management UI are not implemented yet; use the `api_tokens` table
  or extend the admin module.
- API token creation is performed by the login endpoint; revoke by setting `revoked_at` or
  deleting the row (admin tooling pending).
