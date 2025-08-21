<?php

namespace App\Models;

use App\Enums\TransactionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaction extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'user_id',
        'amount',
        'cpf',
        'document_path',
        'status',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $hidden = [
        'deleted_at',
    ];

    // Relacionamentos otimizados
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class)->select(['id', 'name']);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->select(['id', 'name', 'email']);
    }
    
    // Scopes otimizados apenas para os mais usados
    public function scopeByTenant($query, string $tenantId)
    {
        return $query->where('tenant_id', $tenantId);
    }

    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    // Métodos de status otimizados
    public function isProcessing(): bool
    {
        return $this->status === TransactionStatus::PROCESSING->value;
    }

    public function isApproved(): bool
    {
        return $this->status === TransactionStatus::APPROVED->value;
    }

    public function isDenied(): bool
    {
        return $this->status === TransactionStatus::DENIED->value;
    }

    // Accessors otimizados
    public function getFormattedAmountAttribute(): string
    {
        return 'R$ ' . number_format($this->amount, 2, ',', '.');
    }

    public function getFormattedCpfAttribute(): string
    {
        $cpf = preg_replace('/[^0-9]/', '', $this->cpf);
        return substr($cpf, 0, 3) . '.' . 
               substr($cpf, 3, 3) . '.' . 
               substr($cpf, 6, 3) . '-' . 
               substr($cpf, 9, 2);
    }

    // Boot method para otimizações
    protected static function boot()
    {
        parent::boot();

        // Limpar cache quando modelo for atualizado
        static::saved(function ($transaction) {
            if (method_exists(app(), 'make') && app()->bound('cache')) {
                app('cache')->forget("transaction_{$transaction->id}_{$transaction->tenant_id}");
            }
        });

        static::deleted(function ($transaction) {
            if (method_exists(app(), 'make') && app()->bound('cache')) {
                app('cache')->forget("transaction_{$transaction->id}_{$transaction->tenant_id}");
            }
        });
    }
}
