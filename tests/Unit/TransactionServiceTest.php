<?php

namespace Tests\Unit;

use App\Models\Transaction;
use App\Models\User;
use App\Models\Tenant;
use App\Services\TransactionService;
use App\Exceptions\TransactionException;
use App\Enums\TransactionStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TransactionServiceTest extends TestCase
{
    use RefreshDatabase;

    private TransactionService $service;
    private User $user;
    private User $admin;
    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        
        Storage::fake('local');
        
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

        $this->admin = User::create([
            'name' => 'Admin Teste',
            'email' => 'admin@empresa.com',
            'password' => bcrypt('123456'),
            'role' => 'admin',
            'tenant_id' => $this->tenant->id,
            'active' => true,
        ]);

        $this->service = new TransactionService();
    }

    public function test_it_can_create_transaction_with_valid_data()
    {
        $data = [
            'amount' => 150.50,
            'cpf' => '123.456.789-01',
            'notes' => 'Transação de teste',
        ];

        $transaction = $this->service->createTransaction($data, $this->user);

        $this->assertInstanceOf(Transaction::class, $transaction);
        $this->assertEquals(150.50, $transaction->amount);
        $this->assertEquals('123.456.789-01', $transaction->cpf);
        $this->assertEquals(TransactionStatus::PROCESSING->value, $transaction->status);
        $this->assertEquals($this->user->id, $transaction->user_id);
        $this->assertEquals($this->tenant->id, $transaction->tenant_id);
    }

    public function test_it_can_create_transaction_with_document()
    {
        $data = [
            'amount' => 200.00,
            'cpf' => '987.654.321-00',
        ];

        $document = UploadedFile::fake()->create('document.pdf', 1024);

        $transaction = $this->service->createTransaction($data, $this->user, $document);

        $this->assertNotNull($transaction->document_path);
        $this->assertStringContainsString('tenants/tenant-001/documents', $transaction->document_path);
    }

    public function test_it_can_update_transaction()
    {
        $transaction = Transaction::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'amount' => 100.00,
            'cpf' => '111.222.333-44',
            'status' => TransactionStatus::PROCESSING,
        ]);

        $data = [
            'amount' => 250.00,
            'notes' => 'Valor atualizado',
        ];

        $updatedTransaction = $this->service->updateTransaction($transaction, $data, $this->user);

        $this->assertEquals(250.00, $updatedTransaction->amount);
        $this->assertEquals('Valor atualizado', $updatedTransaction->notes);
    }

    public function test_it_can_delete_transaction_with_soft_delete()
    {
        $transaction = Transaction::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'amount' => 100.00,
            'cpf' => '111.222.333-44',
            'status' => TransactionStatus::PROCESSING,
        ]);

        $result = $this->service->deleteTransaction($transaction);

        $this->assertTrue($result);
        $this->assertSoftDeleted('transactions', ['id' => $transaction->id]);
    }

    public function test_it_can_approve_transaction()
    {
        $transaction = Transaction::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'amount' => 100.00,
            'cpf' => '111.222.333-44',
            'status' => TransactionStatus::PROCESSING,
        ]);

        $approvedTransaction = $this->service->approveTransaction($transaction);

        $this->assertEquals(TransactionStatus::APPROVED->value, $approvedTransaction->status);
    }

    public function test_it_cannot_approve_already_approved_transaction()
    {
        $transaction = Transaction::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'amount' => 100.00,
            'cpf' => '111.222.333-44',
            'status' => TransactionStatus::APPROVED->value,
        ]);

        $this->expectException(TransactionException::class);
        $this->expectExceptionMessage('Transação já foi aprovada');

        $this->service->approveTransaction($transaction);
    }

    public function test_it_can_deny_transaction()
    {
        $transaction = Transaction::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'amount' => 100.00,
            'cpf' => '111.222.333-44',
            'status' => TransactionStatus::PROCESSING->value,
        ]);

        $deniedTransaction = $this->service->denyTransaction($transaction);

        $this->assertEquals(TransactionStatus::DENIED->value, $deniedTransaction->status);
    }

    public function test_it_cannot_deny_already_denied_transaction()
    {
        $transaction = Transaction::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'amount' => 100.00,
            'cpf' => '111.222.333-44',
            'status' => TransactionStatus::DENIED->value,
        ]);

        $this->expectException(TransactionException::class);
        $this->expectExceptionMessage('Transação já foi negada');

        $this->service->denyTransaction($transaction);
    }

    public function test_it_can_check_user_permissions()
    {
        $transaction = Transaction::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'amount' => 100.00,
            'cpf' => '111.222.333-44',
            'status' => TransactionStatus::PROCESSING,
        ]);

        $this->assertTrue($this->service->canUserModifyTransaction($transaction, $this->user));
        $this->assertTrue($this->service->canUserModifyTransaction($transaction, $this->admin));
    }

    public function test_it_cannot_modify_transaction_from_other_user()
    {
        $otherUser = User::create([
            'name' => 'Outro Usuário',
            'email' => 'outro@empresa.com',
            'password' => bcrypt('123456'),
            'role' => 'user',
            'tenant_id' => $this->tenant->id,
            'active' => true,
        ]);

        $transaction = Transaction::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'amount' => 100.00,
            'cpf' => '111.222.333-44',
            'status' => TransactionStatus::PROCESSING,
        ]);

        $this->assertFalse($this->service->canUserModifyTransaction($transaction, $otherUser));
    }

    public function test_it_can_get_transactions_with_filters()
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

        $filters = ['status' => TransactionStatus::PROCESSING->value];
        $result = $this->service->getTransactionsWithFilters($this->user, $filters);

        $this->assertEquals(1, $result->count());
        $this->assertEquals(TransactionStatus::PROCESSING->value, $result->first()->status);
    }

    public function test_it_can_search_transactions_by_cpf()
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

        $filters = ['search' => '111.222.333-44'];
        $result = $this->service->getTransactionsWithFilters($this->user, $filters);

        $this->assertEquals(1, $result->count());
        $this->assertEquals('111.222.333-44', $result->first()->cpf);
    }

    public function test_it_returns_paginated_results()
    {
        for ($i = 1; $i <= 20; $i++) {
            Transaction::create([
                'tenant_id' => $this->tenant->id,
                'user_id' => $this->user->id,
                'amount' => 100.00 + $i,
                'cpf' => sprintf('111.222.333-%02d', $i),
                'status' => TransactionStatus::PROCESSING,
            ]);
        }

        $result = $this->service->getTransactionsWithFilters($this->user, ['per_page' => 10]);

        $this->assertEquals(10, $result->perPage());
        $this->assertEquals(20, $result->total());
        $this->assertEquals(2, $result->lastPage());
    }

    public function test_it_orders_transactions_by_created_at_desc()
    {
        $oldTransaction = Transaction::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'amount' => 100.00,
            'cpf' => '111.222.333-44',
            'status' => TransactionStatus::PROCESSING,
            'created_at' => now()->subDay(),
        ]);

        $newTransaction = Transaction::create([
            'tenant_id' => $this->tenant->id,
            'user_id' => $this->user->id,
            'amount' => 200.00,
            'cpf' => '555.666.777-88',
            'status' => TransactionStatus::PROCESSING,
            'created_at' => now(),
        ]);

        $result = $this->service->getTransactionsWithFilters($this->user);

        $this->assertEquals($newTransaction->id, $result->first()->id);
        $this->assertEquals($oldTransaction->id, $result->last()->id);
    }
}
