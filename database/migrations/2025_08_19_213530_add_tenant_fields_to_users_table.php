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
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['user', 'admin'])->default('user')->after('password'); 
            $table->string('tenant_id')->after('role'); 
            $table->boolean('active')->default(true)->after('tenant_id'); 
            
            $table->index(['tenant_id', 'active']);
            $table->index(['email', 'tenant_id']);
            $table->index(['role', 'tenant_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Remover índices
            $table->dropIndex(['tenant_id', 'active']);
            $table->dropIndex(['email', 'tenant_id']);
            $table->dropIndex(['role', 'tenant_id']);
            
            // Remover colunas
            $table->dropColumn(['role', 'tenant_id', 'active']);
        });
    }
};
