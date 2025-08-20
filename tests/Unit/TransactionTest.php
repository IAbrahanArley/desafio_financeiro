<?php

namespace Tests\Unit;

use App\Models\Transaction;
use App\Models\User;
use App\Models\Tenant;
use App\Enums\TransactionStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->tenant = Tenant::create([
            'id' => 'tenant-001',
            'name' => 'Empresa Teste',
            'domain' => 'teste.local',
            'database' => 'teste_db',
            'active' => true,
        ]);

        $this->user = User::create([
            'name' => 'Usuário Teste',
            'email' => 'teste@empresa.com',
            'password' => bcrypt('123456'),
            'role' => 'user',
            'tenant_id' => $this->tenant->id,
            'active' => true,
        ]);
    }

    public function test_it_can_create_transaction_with_valid_data()
    {
        $transaction = Transaction::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'amount' => 150.50,
            'cpf' => '123.456.789-01',
            'status' => TransactionStatus::PROCESSING,
            'notes' => 'Transação de teste',
        ]);

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'amount' => 150.50,
            'cpf' => '123.456.789-01',
            'status' => TransactionStatus::PROCESSING->value,
        ]);

        $this->assertEquals($this->tenant->id, $transaction->tenant_id);
        $this->assertEquals($this->user->id, $transaction->user_id);
    }

    public function test_it_has_correct_relationships()
    {
        $transaction = Transaction::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'amount' => 100.00,
            'cpf' => '987.654.321-00',
            'status' => TransactionStatus::PROCESSING,
        ]);

        $this->assertInstanceOf(User::class, $transaction->user);
        $this->assertInstanceOf(Tenant::class, $transaction->tenant);
        $this->assertEquals($this->user->id, $transaction->user->id);
        $this->assertEquals($this->tenant->id, $transaction->tenant->id);
    }

    public function test_it_has_correct_status_scopes()
    {
        Transaction::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'amount' => 100.00,
            'cpf' => '111.222.333-44',
            'status' => TransactionStatus::PROCESSING,
        ]);

        Transaction::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'amount' => 200.00,
            'cpf' => '555.666.777-88',
            'status' => TransactionStatus::APPROVED,
        ]);

        $this->assertEquals(1, Transaction::where('status', TransactionStatus::PROCESSING->value)->count());
        $this->assertEquals(1, Transaction::where('status', TransactionStatus::APPROVED->value)->count());
        $this->assertEquals(0, Transaction::where('status', TransactionStatus::DENIED->value)->count());
    }

    public function test_it_has_correct_tenant_scope()
    {
        $tenant2 = Tenant::create([
            'id' => 'tenant-002',
            'name' => 'Empresa 2',
            'domain' => 'empresa2.local',
            'database' => 'empresa2_db',
            'active' => true,
        ]);

        Transaction::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'amount' => 100.00,
            'cpf' => '111.222.333-44',
            'status' => TransactionStatus::PROCESSING,
        ]);

        Transaction::create([
            'tenant_id' => $tenant2->id,
            'user_id' => $this->user->id,
            'amount' => 200.00,
            'cpf' => '555.666.777-88',
            'status' => TransactionStatus::PROCESSING,
        ]);

        $this->assertEquals(1, Transaction::where('tenant_id', $this->tenant->id)->count());
        $this->assertEquals(1, Transaction::where('tenant_id', $tenant2->id)->count());
    }

    public function test_it_has_correct_user_scope()
    {
        $user2 = User::create([
            'name' => 'Usuário 2',
            'email' => 'user2@empresa.com',
            'password' => bcrypt('123456'),
            'role' => 'user',
            'tenant_id' => $this->tenant->id,
            'active' => true,
        ]);

        Transaction::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'amount' => 100.00,
            'cpf' => '111.222.333-44',
            'status' => TransactionStatus::PROCESSING,
        ]);

        Transaction::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $user2->id,
            'amount' => 200.00,
            'cpf' => '555.666.777-88',
            'status' => TransactionStatus::PROCESSING,
        ]);

        $this->assertEquals(1, Transaction::where('user_id', $this->user->id)->count());
        $this->assertEquals(1, Transaction::where('user_id', $user2->id)->count());
    }

    public function test_it_has_correct_status_helper_methods()
    {
        $transaction = Transaction::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'amount' => 100.00,
            'cpf' => '111.222.333-44',
            'status' => TransactionStatus::PROCESSING->value,
        ]);

        $this->assertTrue($transaction->isProcessing());
        $this->assertFalse($transaction->isApproved());
        $this->assertFalse($transaction->isDenied());

        $transaction->update(['status' => TransactionStatus::APPROVED->value]);
        
        $this->assertFalse($transaction->isProcessing());
        $this->assertTrue($transaction->isApproved());
        $this->assertFalse($transaction->isDenied());
    }

    public function test_it_formats_amount_correctly()
    {
        $transaction = Transaction::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'amount' => 1234.56,
            'cpf' => '111.222.333-44',
            'status' => TransactionStatus::PROCESSING,
        ]);

        $this->assertEquals('R$ 1.234,56', $transaction->formatted_amount);
    }

    public function test_it_formats_cpf_correctly()
    {
        $transaction = Transaction::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'amount' => 100.00,
            'cpf' => '12345678901',
            'status' => TransactionStatus::PROCESSING,
        ]);

        $this->assertEquals('123.456.789-01', $transaction->formatted_cpf);
    }

    public function test_it_implements_soft_deletes()
    {
        $transaction = Transaction::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'amount' => 100.00,
            'cpf' => '111.222.333-44',
            'status' => TransactionStatus::PROCESSING,
        ]);

        $transactionId = $transaction->id;
        
        $transaction->delete();

        $this->assertSoftDeleted('transactions', ['id' => $transactionId]);
        $this->assertDatabaseHas('transactions', ['id' => $transactionId]);
    }
}
