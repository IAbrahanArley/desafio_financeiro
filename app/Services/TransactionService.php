<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use App\Exceptions\TransactionException;
use App\Enums\TransactionStatus;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TransactionService
{
    public function createTransaction(array $data, User $user, ?UploadedFile $document = null): Transaction
    {
        return DB::transaction(function () use ($data, $user, $document) {
            $transaction = Transaction::create([
                'tenant_id' => $user->tenant_id,
                'user_id' => $user->id,
                'amount' => $data['amount'],
                'cpf' => $data['cpf'],
                'status' => TransactionStatus::PROCESSING->value,
                'notes' => $data['notes'] ?? null,
            ]);

            if ($document) {
                $this->uploadDocument($transaction, $document, $user->tenant_id);
            }

            return $transaction->load('user:id,name,email');
        });
    }

    public function updateTransaction(Transaction $transaction, array $data, User $user): Transaction
    {
        return DB::transaction(function () use ($transaction, $data, $user) {
            $transaction->update($data);
            return $transaction->load('user:id,name,email');
        });
    }

    public function deleteTransaction(Transaction $transaction): bool
    {
        return DB::transaction(function () use ($transaction) {
            if ($transaction->document_path) {
                Storage::disk('local')->delete($transaction->document_path);
            }

            return $transaction->delete();
        });
    }

    public function approveTransaction(Transaction $transaction): Transaction
    {
        if ($transaction->isApproved()) {
            throw TransactionException::alreadyProcessed('aprovada');
        }

        $transaction->update(['status' => TransactionStatus::APPROVED->value]);
        return $transaction;
    }

    public function denyTransaction(Transaction $transaction): Transaction
    {
        if ($transaction->isDenied()) {
            throw TransactionException::alreadyProcessed('negada');
        }

        $transaction->update(['status' => TransactionStatus::DENIED->value]);
        return $transaction;
    }

    private function uploadDocument(Transaction $transaction, UploadedFile $document, string $tenantId): void
    {
        try {
            $directory = "tenants/{$tenantId}/documents/{$transaction->id}";
            
            if (!Storage::disk('local')->exists($directory)) {
                Storage::disk('local')->makeDirectory($directory);
            }
            
            $path = $document->store($directory, 'local');
            
            $transaction->update(['document_path' => $path]);
            
        } catch (\Exception $e) {
            throw TransactionException::documentUploadFailed();
        }
    }

    public function canUserModifyTransaction(Transaction $transaction, User $user): bool
    {
        return $transaction->user_id === $user->id || $user->isAdmin();
    }

    public function getTransactionsWithFilters(User $user, array $filters = []): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $query = Transaction::query()
            ->with(['user:id,name,email'])
            ->where('tenant_id', $user->tenant_id);

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('cpf', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        $query->orderBy('created_at', 'desc');

        return $query->paginate($filters['per_page'] ?? 15);
    }
}
