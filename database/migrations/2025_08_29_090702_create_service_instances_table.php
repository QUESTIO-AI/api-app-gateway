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
        Schema::create('service_instances', function (Blueprint $table) {
            $table->id();
            $table->string('provider_key')->unique()->index();
            $table->string('base_url');
            $table->boolean('enabled')->default(true);
            $table->timestamps();
            
            // Add index for enabled status to improve query performance
            $table->index(['enabled', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_instances');
    }
};
