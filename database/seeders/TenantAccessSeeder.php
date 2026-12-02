<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TenantAccessSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::firstOrCreate(
            ['slug' => 'demo-company'],
            ['name' => 'Demo Company', 'status' => 'active']
        );

        foreach (['owner', 'agent', 'viewer'] as $name) {
            Role::firstOrCreate([
                'tenant_id' => $tenant->id,
                'name' => $name,
            ]);
        }

        $ownerRole = Role::where('tenant_id', $tenant->id)
            ->where('name', 'owner')->firstOrFail();

        User::updateOrCreate(
            ['tenant_id' => $tenant->id, 'email' => 'owner@example.test'],
            [
                'name' => 'Demo Owner',
                'role_id' => $ownerRole->id,
                'password' => Hash::make('ChangeMe123!'),
                'status' => 'active',
            ]
        );
    }
}
