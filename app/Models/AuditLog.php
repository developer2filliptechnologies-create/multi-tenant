<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use LogicException;
use RuntimeException;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(static function (self $entry): never {
            throw new LogicException('Audit log entries are append-only.');
        });

        static::deleting(static function (self $entry): never {
            throw new LogicException('Audit log entries are append-only.');
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public static function append(
        User $actor,
        Ticket $ticket,
        string $action,
        ?array $oldValues,
        ?array $newValues
    ): self {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('Audit entries must be appended inside a transaction.');
        }

        if ((int) $actor->tenant_id !== (int) $ticket->tenant_id) {
            throw new LogicException('The audit actor and ticket must belong to the same tenant.');
        }

        $tenantId = (int) $ticket->tenant_id;
        $tenant = Tenant::query()->whereKey($tenantId)->lockForUpdate()->first();

        if (!$tenant) {
            throw new RuntimeException('Cannot append an audit entry for a missing tenant.');
        }

        $previousHash = static::query()
            ->where('tenant_id', $tenantId)
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('hash');
        $createdAt = now()->setMicrosecond(0);

        $entry = new static();
        $entry->forceFill([
            'tenant_id' => $tenantId,
            'actor_id' => $actor->id,
            'ticket_id' => $ticket->id,
            'action' => $action,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'previous_hash' => $previousHash,
            'created_at' => $createdAt,
        ]);
        $entry->hash = static::calculateHash(
            $tenantId,
            (int) $actor->id,
            (int) $ticket->id,
            $action,
            $oldValues,
            $newValues,
            $previousHash,
            $createdAt->format('Y-m-d H:i:s')
        );
        $entry->save();

        return $entry;
    }

    private static function calculateHash(
        int $tenantId,
        int $actorId,
        int $ticketId,
        string $action,
        ?array $oldValues,
        ?array $newValues,
        ?string $previousHash,
        string $createdAt
    ): string {
        $payload = json_encode([
            'tenant_id' => $tenantId,
            'actor_id' => $actorId,
            'ticket_id' => $ticketId,
            'action' => $action,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'previous_hash' => $previousHash,
            'created_at' => $createdAt,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        return hash('sha256', $payload);
    }
}
