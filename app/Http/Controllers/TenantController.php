<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TenantController extends Controller
{
    public function index(): JsonResponse
    {
        try {
            $tenants = Tenant::where('active', true)
                ->select('id', 'name', 'domain')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $tenants
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao listar tenants',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    public function show(string $id): JsonResponse
    {
        try {
            $tenant = Tenant::where('id', $id)
                ->where('active', true)
                ->select('id', 'name', 'domain', 'active')
                ->first();

            if (!$tenant) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tenant não encontrado'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $tenant
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao buscar tenant',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }
}
