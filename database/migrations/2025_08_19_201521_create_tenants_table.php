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
            $table->string('id')->primary();
            $table->string('name'); 
            $table->string('domain')->unique(); 
            $table->string('database')->unique(); 
            $table->boolean('active')->default(true); 
            $table->json('data')->nullable(); 
            $table->timestamps();
            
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
