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
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id'); 
            $table->unsignedBigInteger('user_id'); 
            $table->decimal('amount', 10, 2); 
            $table->string('cpf', 14); 
            $table->string('document_path')->nullable(); 
            $table->enum('status', ['processing', 'approved', 'denied'])->default('processing'); 
            $table->text('notes')->nullable(); 
            $table->softDeletes(); 
            $table->timestamps();
            
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'user_id']);
            $table->index(['tenant_id', 'cpf']);
            $table->index(['tenant_id', 'created_at']);
            $table->index(['status', 'created_at']);
            
            // TODO: Chaves estrangeiras serão adicionadas depois
            // $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            // $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            
            // Validação de negócio será feita no código
            // $table->check('amount > 0'); // Valor deve ser maior que zero
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
