<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Nome da empresa/loja
            $table->string('domain')->unique(); // Domínio único para identificação
            $table->string('database')->unique(); // Nome do banco de dados do tenant
            $table->boolean('active')->default(true); // Status ativo/inativo
            $table->json('data')->nullable(); // Dados adicionais do tenant
            $table->timestamps();
            
            // Índices para performance
            $table->index(['domain', 'active']);
            $table->index(['database', 'active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
