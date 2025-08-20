<?php

namespace App\Http\Controllers;

use App\Exceptions\TransactionException;
use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TransactionController extends Controller
{
    public function __construct(
        private TransactionService $transactionService
    ) {}

    public function index(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            $filters = $request->only(['status', 'search', 'per_page']);
            
            $transactions = $this->transactionService->getTransactionsWithFilters($user, $filters);

            return response()->json([
                'success' => true,
                'data' => $transactions->items(),
                'pagination' => [
                    'current_page' => $transactions->currentPage(),
                    'last_page' => $transactions->lastPage(),
                    'per_page' => $transactions->perPage(),
                    'total' => $transactions->total(),
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao listar transações',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    public function store(StoreTransactionRequest $request): JsonResponse
    {
        try {
            $user = Auth::user();
            $data = $request->validated();
            $document = $request->file('document');

            $transaction = $this->transactionService->createTransaction($data, $user, $document);

            return response()->json([
                'success' => true,
                'message' => 'Transação criada com sucesso',
                'data' => $transaction
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao criar transação',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    public function show(string $id): JsonResponse
    {
        try {
            $user = Auth::user();
            
            $transaction = Transaction::with(['user:id,name,email'])
                ->where('id', $id)
                ->where('tenant_id', $user->tenant_id)
                ->first();

            if (!$transaction) {
                throw TransactionException::notFound($id);
            }

            return response()->json([
                'success' => true,
                'data' => $transaction
            ]);

        } catch (TransactionException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], $e->getCode());

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao buscar transação',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    public function update(UpdateTransactionRequest $request, string $id): JsonResponse
    {
        try {
            $user = Auth::user();
            
            $transaction = Transaction::where('id', $id)
                ->where('tenant_id', $user->tenant_id)
                ->first();

            if (!$transaction) {
                throw TransactionException::notFound($id);
            }

            if (!$this->transactionService->canUserModifyTransaction($transaction, $user)) {
                throw TransactionException::unauthorized();
            }

            $data = $request->validated();
            
            $transaction = $this->transactionService->updateTransaction($transaction, $data, $user);

            return response()->json([
                'success' => true,
                'message' => 'Transação atualizada com sucesso',
                'data' => $transaction
            ]);

        } catch (TransactionException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], $e->getCode());

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao atualizar transação',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    public function destroy(string $id): JsonResponse
    {
        try {
            $user = Auth::user();
            
            $transaction = Transaction::where('id', $id)
                ->where('tenant_id', $user->tenant_id)
                ->first();

            if (!$transaction) {
                throw TransactionException::notFound($id);
            }

            if (!$this->transactionService->canUserModifyTransaction($transaction, $user)) {
                throw TransactionException::unauthorized();
            }

            $this->transactionService->deleteTransaction($transaction);

            return response()->json([
                'success' => true,
                'message' => 'Transação excluída com sucesso'
            ]);

        } catch (TransactionException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], $e->getCode());

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao excluir transação',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    public function approve(string $id): JsonResponse
    {
        try {
            $user = Auth::user();
            
            if (!$user->isAdmin()) {
                throw TransactionException::unauthorized();
            }

            $transaction = Transaction::where('id', $id)
                ->where('tenant_id', $user->tenant_id)
                ->first();

            if (!$transaction) {
                throw TransactionException::notFound($id);
            }

            $transaction = $this->transactionService->approveTransaction($transaction);

            return response()->json([
                'success' => true,
                'message' => 'Transação aprovada com sucesso',
                'data' => $transaction
            ]);

        } catch (TransactionException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], $e->getCode());

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao aprovar transação',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    public function deny(string $id): JsonResponse
    {
        try {
            $user = Auth::user();
            
            if (!$user->isAdmin()) {
                throw TransactionException::unauthorized();
            }

            $transaction = Transaction::where('id', $id)
                ->where('tenant_id', $user->tenant_id)
                ->first();

            if (!$transaction) {
                throw TransactionException::notFound($id);
            }

            $transaction = $this->transactionService->denyTransaction($transaction);

            return response()->json([
                'success' => true,
                'message' => 'Transação negada com sucesso',
                'data' => $transaction
            ]);

        } catch (TransactionException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], $e->getCode());

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao negar transação',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }
}
