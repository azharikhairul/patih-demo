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
        Schema::table('gemini_api_keys', function (Blueprint $table) {
            $table->timestamp('locked_until')->nullable()->after('quota_exceeded_at')->index();
            $table->string('lock_token', 64)->nullable()->after('locked_until');
            $table->timestamp('cooldown_until')->nullable()->after('lock_token')->index();
            $table->boolean('used_in_cycle')->default(false)->after('cooldown_until')->index();
            $table->unsignedInteger('inspection_requests')->default(0)->after('total_requests');
            $table->unsignedInteger('connection_test_requests')->default(0)->after('inspection_requests');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gemini_api_keys', function (Blueprint $table) {
            $table->dropColumn([
                'locked_until',
                'lock_token',
                'cooldown_until',
                'used_in_cycle',
                'inspection_requests',
                'connection_test_requests',
            ]);
        });
    }
};
