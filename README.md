# Laravel 11 – Tenant / User / Role / Ticket Access Control

This is a starter implementation for the access model and matrix. It uses a signed JWT
(`firebase/php-jwt`) so the token explicitly carries `sub` (user ID), `tenant_id`, and
`role`.

## 1. Install

```bash
composer require firebase/php-jwt
```

Copy the supplied files into the matching locations in your Laravel 11 project.
Back up your existing `routes/api.php` and `app/Models/User.php` before merging changes.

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

The seeder creates a demo tenant and an owner account:
- Email: `owner@example.test`
- Password: `ChangeMe123!`

Change this password immediately and remove/replace the demo seeder for production.

## 3. Routes

The included `routes/api.php` defines:
- `POST /api/login`
- `GET /api/me`
- ticket read/create/close/reassign endpoints
- `GET /api/audit-logs` (placeholder response; connect it to a real audit table)

If your project already has API routes, merge these definitions rather than overwriting
your existing routes.

## 4. Important integration notes

- This is a single-tenant-per-user model. A user has one `tenant_id` and one `role_id`.
- The JWT is signed with HS256. Keep `JWT_SECRET` private and use HTTPS only.
- Middleware validates token signature, issuer, audience and expiry, then reloads the
  user and confirms the token tenant and role still match the database.
- All ticket queries are tenant-scoped. Never accept tenant ID from request input as
  the source of authorization.
- The audit endpoint is intentionally a stub. Add an audit log table and query it
  using the authenticated tenant ID before using it in production.
- Add rate limiting to login, password reset and sensitive endpoints.
- Use a proper password reset flow and account provisioning process.
- For multiple tenants per user, replace `users.tenant_id`/`role_id` with a
  `tenant_user` membership table and issue a token for the selected membership.

## 5. Test

Run:

```bash
php artisan migrate:fresh --seed
php artisan route:list --path=api
```

Example login:

```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"owner@example.test","password":"ChangeMe123!"}'
```

Use the returned token:

```bash
curl http://localhost:8000/api/tickets \
  -H "Authorization: Bearer YOUR_TOKEN"
```
