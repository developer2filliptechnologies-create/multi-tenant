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
        $tenants = [
            'demo-company' => 'Demo Company',
            'northwind' => 'Northwind Support',
            'contoso' => 'Contoso Services',
        ];

        foreach ($tenants as $slug => $name) {
            $tenant = Tenant::updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'status' => 'active']
            );

            foreach (['owner', 'agent', 'viewer'] as $roleName) {
                $role = Role::firstOrCreate([
                    'tenant_id' => $tenant->id,
                    'name' => $roleName,
                ]);

                User::updateOrCreate(
                    [
                        'tenant_id' => $tenant->id,
                        'email' => $roleName . '@' . $slug . '.example.test',
                    ],
                    [
                        'name' => ucfirst($roleName) . ' - ' . $name,
                        'role_id' => $role->id,
                        'password' => Hash::make('ChangeMe123!'),
                        'status' => 'active',
                    ]
                );
            }
        }
    }
}
