<?php

namespace Database\Seeders;

use App\Models\Transaction;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

class TransactionSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::first();
        $user = User::where('tenant_id', $tenant->id)->first();

        if (!$tenant || !$user) {
            echo "Tenant ou User não encontrado!\n";
            return;
        }

        Transaction::create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'amount' => 150.50,
            'cpf' => '123.456.789-01',
            'status' => 'processing',
            'notes' => 'Transação de teste 1'
        ]);

        Transaction::create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'amount' => 250.00,
            'cpf' => '987.654.321-00',
            'status' => 'approved',
            'notes' => 'Transação de teste 2'
        ]);

        Transaction::create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'amount' => 75.25,
            'cpf' => '111.222.333-44',
            'status' => 'denied',
            'notes' => 'Transação de teste 3'
        ]);

        echo "3 transações criadas com sucesso!\n";
    }
}
