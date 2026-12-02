<?php

namespace App\Support;

final class RolePermissions
{
    private const MATRIX = [
        'owner' => [
            'ticket.read', 'ticket.create', 'ticket.update', 'ticket.close',
            'ticket.reassign', 'audit.read',
        ],
        'agent' => [
            'ticket.read', 'ticket.create', 'ticket.update', 'ticket.close', 'ticket.reassign',
        ],
        'viewer' => ['ticket.read'],
    ];

    public static function allows(?string $role, string $permission): bool
    {
        return in_array($permission, self::MATRIX[$role] ?? [], true);
    }
}
