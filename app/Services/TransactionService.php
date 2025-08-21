<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use App\Exceptions\TransactionException;
use App\Enums\TransactionStatus;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;

class TransactionService
{
    private const CACHE_TTL = 300; // 5 minutos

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

            $this->clearTransactionCache($user->tenant_id);

            return $transaction->load('user:id,name,email');
        });
    }

    public function updateTransaction(Transaction $transaction, array $data, User $user): Transaction
    {
        return DB::transaction(function () use ($transaction, $data, $user) {
            $transaction->update($data);
            
            $this->clearTransactionCache($user->tenant_id);
            
            return $transaction->load('user:id,name,email');
        });
    }

    public function deleteTransaction(Transaction $transaction): bool
    {
        return DB::transaction(function () use ($transaction) {
            if ($transaction->document_path) {
                Storage::disk('local')->delete($transaction->document_path);
            }

            $deleted = $transaction->delete();
            
            $this->clearTransactionCache($transaction->tenant_id);
            
            return $deleted;
        });
    }

    public function approveTransaction(Transaction $transaction): Transaction
    {
        if ($transaction->isApproved()) {
            throw TransactionException::alreadyProcessed('aprovada');
        }

        $transaction->update(['status' => TransactionStatus::APPROVED->value]);
        
        $this->clearTransactionCache($transaction->tenant_id);
        
        return $transaction;
    }

    public function denyTransaction(Transaction $transaction): Transaction
    {
        if ($transaction->isDenied()) {
            throw TransactionException::alreadyProcessed('negada');
        }

        $transaction->update(['status' => TransactionStatus::DENIED->value]);
        
        // Limpar cache
        $this->clearTransactionCache($transaction->tenant_id);
        
        return $transaction;
    }

    public function findTransactionById(string $id, User $user): ?Transaction
    {
        $cacheKey = "transaction_{$id}_{$user->tenant_id}";
        
        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($id, $user) {
            return Transaction::with(['user:id,name,email'])
                ->where('id', $id)
                ->where('tenant_id', $user->tenant_id)
                ->first();
        });
    }

    private function uploadDocument(Transaction $transaction, UploadedFile $document, string $tenantId): void
    {
        try {
            $directory = "tenants/{$tenantId}/documents/{$transaction->id}";
            
            // Otimização: criar diretório apenas se não existir
            if (!Storage::disk('local')->exists($directory)) {
                Storage::disk('local')->makeDirectory($directory, 0755, true);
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
        $cacheKey = "transactions_{$user->tenant_id}_" . md5(serialize($filters));
        
        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($user, $filters) {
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
        });
    }

    private function clearTransactionCache(string $tenantId): void
    {
        // Limpar cache de transações do tenant
        Cache::forget("transactions_{$tenantId}_" . md5(serialize([])));
        
        // Limpar cache de filtros específicos
        $filters = ['status' => 'processing', 'status' => 'approved', 'status' => 'denied'];
        foreach ($filters as $filter) {
            Cache::forget("transactions_{$tenantId}_" . md5(serialize($filter)));
        }
    }
}
