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
        Schema::table('sms_wallets', function (Blueprint $table) {
            $table->decimal('balance_usd', 12, 5)->default(142.50000)->change();
            $table->decimal('cost_incurred_usd', 12, 5)->default(56.80000)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sms_wallets', function (Blueprint $table) {
            $table->decimal('balance_usd', 10, 2)->default(142.50)->change();
            $table->decimal('cost_incurred_usd', 10, 2)->default(56.80)->change();
        });
    }
};
