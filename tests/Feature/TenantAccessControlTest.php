<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\Ticket;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class TenantAccessControlTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenantA;
    private Tenant $tenantB;
    private User $ownerA;
    private User $agentA;
    private User $viewerA;
    private User $ownerB;
    private User $agentB;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'tenant_auth.secret' => 'feature-test-secret-at-least-32-characters',
            'tenant_auth.issuer' => 'https://tenant-test.example',
            'tenant_auth.audience' => 'tenant-test',
            'tenant_auth.ttl_minutes' => 15,
        ]);

        $this->tenantA = $this->createTenant('tenant-a');
        $this->tenantB = $this->createTenant('tenant-b');
        $this->ownerA = $this->createUser($this->tenantA, 'owner');
        $this->agentA = $this->createUser($this->tenantA, 'agent');
        $this->viewerA = $this->createUser($this->tenantA, 'viewer');
        $this->ownerB = $this->createUser($this->tenantB, 'owner');
        $this->agentB = $this->createUser($this->tenantB, 'agent');
    }

    public function test_ticket_read_cannot_cross_tenant_boundaries(): void
    {
        $ticket = $this->createTicket($this->tenantB, $this->ownerB);

        $this->withToken($this->tokenFor($this->ownerA))
            ->getJson('/api/tickets/' . $ticket->id)
            ->assertNotFound();
    }

    public function test_ticket_update_cannot_cross_tenant_boundaries(): void
    {
        $ticket = $this->createTicket($this->tenantB, $this->ownerB);

        $this->withToken($this->tokenFor($this->ownerA))
            ->patchJson('/api/tickets/' . $ticket->id, ['subject' => 'Changed'])
            ->assertNotFound();

        $this->assertSame('Original subject', $ticket->fresh()->subject);
    }

    public function test_ticket_close_cannot_cross_tenant_boundaries(): void
    {
        $ticket = $this->createTicket($this->tenantB, $this->ownerB);

        $this->withToken($this->tokenFor($this->ownerA))
            ->postJson('/api/tickets/' . $ticket->id . '/close')
            ->assertNotFound();

        $this->assertSame('open', $ticket->fresh()->status);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_ticket_reassignment_cannot_cross_tenant_boundaries(): void
    {
        $ticket = $this->createTicket($this->tenantB, $this->ownerB, $this->agentB);

        $this->withToken($this->tokenFor($this->ownerA))
            ->postJson('/api/tickets/' . $ticket->id . '/reassign', [
                'assigned_to' => $this->agentA->id,
            ])
            ->assertNotFound();

        $this->assertSame($this->agentB->id, $ticket->fresh()->assigned_to);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_ticket_count_contains_only_the_authenticated_tenants_records(): void
    {
        $this->createTicket($this->tenantA, $this->ownerA);
        $this->createTicket($this->tenantA, $this->ownerA);
        $this->createTicket($this->tenantB, $this->ownerB);
        $this->createTicket($this->tenantB, $this->ownerB);
        $this->createTicket($this->tenantB, $this->ownerB);

        $this->withToken($this->tokenFor($this->ownerA))
            ->getJson('/api/tickets')
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonCount(2, 'data');
    }

    public function test_audit_entries_are_chained_and_immutable(): void
    {
        $ticket = $this->createTicket($this->tenantA, $this->ownerA, $this->agentA);

        $this->withToken($this->tokenFor($this->ownerA))
            ->postJson('/api/tickets/' . $ticket->id . '/close')
            ->assertOk();
        $this->withToken($this->tokenFor($this->ownerA))
            ->postJson('/api/tickets/' . $ticket->id . '/reassign', [
                'assigned_to' => $this->ownerA->id,
            ])
            ->assertOk();

        $entries = AuditLog::query()->orderBy('id')->get();

        $this->assertCount(2, $entries);
        $this->assertSame('ticket.closed', $entries[0]->action);
        $this->assertSame('ticket.reassigned', $entries[1]->action);
        $this->assertNull($entries[0]->previous_hash);
        $this->assertSame($entries[0]->hash, $entries[1]->previous_hash);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $entries[0]->hash);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $entries[1]->hash);
        $firstPayload = json_encode([
            'tenant_id' => (int) $entries[0]->tenant_id,
            'actor_id' => (int) $entries[0]->actor_id,
            'ticket_id' => (int) $entries[0]->ticket_id,
            'action' => $entries[0]->action,
            'old_values' => $entries[0]->old_values,
            'new_values' => $entries[0]->new_values,
            'previous_hash' => null,
            'created_at' => $entries[0]->created_at->format('Y-m-d H:i:s'),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $this->assertSame(hash('sha256', $firstPayload), $entries[0]->hash);

        try {
            $entries[0]->update(['action' => 'tampered']);
            $this->fail('Audit log updates should be rejected.');
        } catch (LogicException $exception) {
            $this->assertSame('Audit log entries are append-only.', $exception->getMessage());
        }

        try {
            $entries[0]->delete();
            $this->fail('Audit log deletes should be rejected.');
        } catch (LogicException $exception) {
            $this->assertSame('Audit log entries are append-only.', $exception->getMessage());
        }

        $this->assertSame('ticket.closed', $entries[0]->fresh()->action);
    }

    public function test_audit_log_endpoint_returns_only_the_authenticated_tenants_entries(): void
    {
        $ticketA = $this->createTicket($this->tenantA, $this->ownerA);
        $ticketB = $this->createTicket($this->tenantB, $this->ownerB);

        $this->withToken($this->tokenFor($this->ownerA))
            ->postJson('/api/tickets/' . $ticketA->id . '/close')
            ->assertOk();
        $this->withToken($this->tokenFor($this->ownerB))
            ->postJson('/api/tickets/' . $ticketB->id . '/close')
            ->assertOk();

        $this->withToken($this->tokenFor($this->ownerA))
            ->getJson('/api/audit-logs')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.tenant_id', $this->tenantA->id);
    }

    public function test_viewer_and_agent_cannot_escalate_permissions(): void
    {
        $ticket = $this->createTicket($this->tenantA, $this->ownerA);

        $this->withToken($this->tokenFor($this->viewerA))
            ->postJson('/api/tickets', ['subject' => 'Viewer-created'])
            ->assertForbidden();
        $this->withToken($this->tokenFor($this->viewerA))
            ->patchJson('/api/tickets/' . $ticket->id, ['subject' => 'Viewer-changed'])
            ->assertForbidden();
        $this->withToken($this->tokenFor($this->viewerA))
            ->postJson('/api/tickets/' . $ticket->id . '/close')
            ->assertForbidden();
        $this->withToken($this->tokenFor($this->viewerA))
            ->postJson('/api/tickets/' . $ticket->id . '/reassign', [
                'assigned_to' => $this->agentA->id,
            ])
            ->assertForbidden();
        $this->withToken($this->tokenFor($this->viewerA))
            ->getJson('/api/audit-logs')
            ->assertForbidden();
        $this->withToken($this->tokenFor($this->agentA))
            ->getJson('/api/audit-logs')
            ->assertForbidden();
    }

    private function createTenant(string $slug): Tenant
    {
        return Tenant::create([
            'name' => ucfirst($slug),
            'slug' => $slug,
            'status' => 'active',
        ]);
    }

    private function createUser(Tenant $tenant, string $roleName): User
    {
        $role = Role::firstOrCreate([
            'tenant_id' => $tenant->id,
            'name' => $roleName,
        ]);

        return User::create([
            'name' => ucfirst($roleName) . ' ' . $tenant->slug,
            'email' => $roleName . '@' . $tenant->slug . '.example.test',
            'password' => 'ChangeMe123!',
            'tenant_id' => $tenant->id,
            'role_id' => $role->id,
            'status' => 'active',
        ]);
    }

    private function createTicket(Tenant $tenant, User $creator, ?User $assignee = null): Ticket
    {
        return Ticket::create([
            'tenant_id' => $tenant->id,
            'created_by' => $creator->id,
            'assigned_to' => $assignee?->id,
            'subject' => 'Original subject',
            'description' => 'Ticket description',
            'status' => 'open',
        ]);
    }

    private function tokenFor(User $user): string
    {
        $now = time();

        return JWT::encode([
            'iss' => config('tenant_auth.issuer'),
            'aud' => config('tenant_auth.audience'),
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + 900,
            'jti' => bin2hex(random_bytes(16)),
            'sub' => (string) $user->id,
            'tenant_id' => (string) $user->tenant_id,
            'role' => $user->role->name,
        ], config('tenant_auth.secret'), 'HS256');
    }
}
