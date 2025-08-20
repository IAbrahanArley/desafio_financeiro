<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Admin Empresa A',
            'email' => 'admin@empresa-a.com',
            'password' => Hash::make('123456'),
            'role' => 'admin',
            'tenant_id' => 'tenant-001',
            'active' => true,
        ]);

        User::create([
            'name' => 'Usuário Empresa A',
            'email' => 'user@empresa-a.com',
            'password' => Hash::make('123456'),
            'role' => 'user',
            'tenant_id' => 'tenant-001',
            'active' => true,
        ]);

        User::create([
            'name' => 'Admin Empresa B',
            'email' => 'admin@empresa-b.com',
            'password' => Hash::make('123456'),
            'role' => 'admin',
            'tenant_id' => 'tenant-002',
            'active' => true,
        ]);

        User::create([
            'name' => 'Usuário Empresa B',
            'email' => 'user@empresa-b.com',
            'password' => Hash::make('123456'),
            'role' => 'user',
            'tenant_id' => 'tenant-002',
            'active' => true,
        ]);
    }
}
