# Access Matrix

| Role | ticket.read | ticket.create | ticket.update | ticket.close | ticket.reassign | audit.read |
|---|:---:|:---:|:---:|:---:|:---:|:---:|
| owner | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ |
| agent | ✓ | ✓ | ✓ | ✓ | ✓ | ✗ |
| viewer | ✓ | ✗ | ✗ | ✗ | ✗ | ✗ |

All permissions are limited to the authenticated tenant. The JWT carries `sub` (user ID),
`tenant_id`, and `role`, plus issuer, audience, issue/expiry timestamps and token ID.
The API verifies the token and rechecks the user's active status, tenant and role in
the database on each request.

Ticket closure and reassignment create tenant-scoped audit records in the same
database transaction as the ticket change. Each tenant has its own SHA-256 hash
chain; audit records are exposed through the owner-only `GET /api/audit-logs`
endpoint.
