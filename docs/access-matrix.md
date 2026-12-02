# Access Matrix

| Role | ticket.read | ticket.create | ticket.close | ticket.reassign | audit.read |
|---|:---:|:---:|:---:|:---:|:---:|
| owner | ✓ | ✓ | ✓ | ✓ | ✓ |
| agent | ✓ | ✓ | ✓ | ✓ | ✗ |
| viewer | ✓ | ✗ | ✗ | ✗ | ✗ |

All permissions are limited to the authenticated tenant. The JWT carries `sub` (user ID),
`tenant_id`, and `role`, plus issuer, audience, issue/expiry timestamps and token ID.
The API verifies the token and rechecks the user's active status, tenant and role in
the database on each request.
