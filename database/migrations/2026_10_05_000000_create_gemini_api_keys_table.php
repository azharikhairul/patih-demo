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
        Schema::create('gemini_api_keys', function (Blueprint $table) {
            $table->id();
            $table->string('key_name', 100);
            $table->string('key_alias', 50)->unique();
            $table->text('api_key'); // Terenkripsi via Eloquent cast
            $table->boolean('quota_exceeded')->default(false)->index();
            $table->timestamp('quota_exceeded_at')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->unsignedInteger('total_requests')->default(0);
            $table->unsignedInteger('failed_requests')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gemini_api_keys');
    }
};
