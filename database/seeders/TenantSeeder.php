<?php

namespace Database\Seeders;

use App\Models\Tenant;
use Illuminate\Database\Seeder;

class TenantSeeder extends Seeder
{
    public function run(): void
    {
        Tenant::create([
            'id' => 'tenant-001',
            'name' => 'Empresa A',
            'domain' => 'empresa-a.local',
            'database' => 'empresa_a_db',
            'active' => true,
            'data' => [
                'description' => 'Empresa de tecnologia',
                'industry' => 'Tecnologia',
                'created_by' => 'system'
            ]
        ]);

        Tenant::create([
            'id' => 'tenant-002',
            'name' => 'Empresa B',
            'domain' => 'empresa-b.local',
            'database' => 'empresa_b_db',
            'active' => true,
            'data' => [
                'description' => 'Empresa de serviços',
                'industry' => 'Serviços',
                'created_by' => 'system'
            ]
        ]);
    }
}
