# Laravel 11 Tenant Access Control API

This Laravel 11 API source bundle implements tenant-scoped authentication, role
permissions, ticket operations, and append-only audit logging. Signed JWTs
(`firebase/php-jwt`) carry `sub` (user ID), `tenant_id`, and `role`.

## 1. Install

```bash
composer require firebase/php-jwt
```

Merge these files into a Laravel 11 application with the default users table.
Back up existing routes and models before merging. The checkout contains the
application source and feature tests, not a complete Laravel framework skeleton.

Add to `.env`:

```env
JWT_SECRET=replace-with-a-long-random-secret
JWT_ISSUER="${APP_URL}"
JWT_AUDIENCE=support-api
JWT_TTL_MINUTES=15
```

Generate a secret, for example:

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

## 2. Database

The migrations assume Laravel's default `users` table exists. They add `tenant_id`
and `role_id` to it. Run:

```bash
php artisan migrate
php artisan db:seed --class=TenantAccessSeeder
```

The seeder creates three active tenants (`demo-company`, `northwind`, and
`contoso`) and an owner, agent, and viewer in each. For example:
- Owner: `owner@demo-company.example.test`
- Agent: `agent@demo-company.example.test`
- Viewer: `viewer@demo-company.example.test`
- Password for each seeded account: `ChangeMe123!`

Change these passwords immediately and replace the demo seeder for production.

## 3. Routes

The included `routes/api.php` defines:
- `POST /api/login`
- `GET /api/me`
- tenant-scoped ticket read/create/update/close/reassign endpoints
- owner-only `GET /api/audit-logs`

If your project already has API routes, merge these definitions rather than overwriting
your existing routes.

## 4. Important integration notes

- This is a single-tenant-per-user model. A user has one `tenant_id` and one `role_id`.
- The JWT is signed with HS256. Keep `JWT_SECRET` private and use HTTPS only.
- Middleware validates token signature, issuer, audience and expiry, then reloads the
  user and confirms the token tenant and role still match the database.
- All ticket queries are tenant-scoped. Never accept tenant ID from request input as
  the source of authorization.
- Ticket close and reassignment events are recorded in the same transaction as
  their ticket changes. Audit records are tenant-scoped and form a SHA-256 hash
  chain; the Eloquent model rejects updates and deletes.
- Add rate limiting to login, password reset and sensitive endpoints.
- Use a proper password reset flow and account provisioning process.
- For multiple tenants per user, replace `users.tenant_id`/`role_id` with a
  `tenant_user` membership table and issue a token for the selected membership.

## 5. Test

From the Laravel 11 application containing these files, run:

```bash
php artisan migrate
php artisan db:seed --class=TenantAccessSeeder
php artisan test
php artisan route:list --path=api
```

Example login:

```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"owner@demo-company.example.test","password":"ChangeMe123!"}'
```

Use the returned token:

```bash
curl http://localhost:8000/api/tickets \
  -H "Authorization: Bearer YOUR_TOKEN"
```
