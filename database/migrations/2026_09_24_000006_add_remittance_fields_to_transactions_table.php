<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who sent a remittance, and what currency it left as.
 *
 * Nullable and only meaningful on the "remittance" category — this is
 * display context, not a currency conversion, so no rate is stored.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->string('remittance_sender', 80)->nullable()->after('payment_method');
            $table->string('remittance_source_currency', 8)->nullable()->after('remittance_sender');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->dropColumn(['remittance_sender', 'remittance_source_currency']);
        });
    }
};
