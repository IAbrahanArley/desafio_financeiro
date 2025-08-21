<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TenantController;

Route::prefix('v1')->group(function () {
    
    Route::get('/tenants', [TenantController::class, 'index']);
    Route::get('/tenants/{id}', [TenantController::class, 'show']);
    
    Route::prefix('auth')->group(function () {
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/refresh', [AuthController::class, 'refresh']);
    });
    
    Route::middleware('auth:sanctum')->group(function () {
        Route::apiResource('transactions', TransactionController::class);
        Route::patch('/transactions/{id}/approve', [TransactionController::class, 'approve']);
        Route::patch('/transactions/{id}/deny', [TransactionController::class, 'deny']);
        
        Route::get('/documents/{transactionId}/{filename}', function ($transactionId, $filename) {
            $user = auth()->user();
            
            $transaction = \App\Models\Transaction::where('id', $transactionId)
                ->where('tenant_id', $user->tenant_id)
                ->first();
            
            if (!$transaction) {
                abort(404);
            }
            
            $path = "tenants/{$user->tenant_id}/documents/{$transactionId}/{$filename}";
            
            if (!\Storage::disk('local')->exists($path)) {
                abort(404);
            }
            
            return \Storage::disk('local')->response($path);
        })->name('documents.show');
    });
});
