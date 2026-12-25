<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How the money moved: cash, a wallet, a bank, a card.
 *
 * Nullable on purpose — older rows predate it, and a one-tap quick add is
 * meant to stay one tap rather than ask.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->string('payment_method', 16)->nullable()->after('description');
            $table->index(['user_id', 'payment_method']);
        });

        Schema::table('recurring_rules', function (Blueprint $table): void {
            $table->string('payment_method', 16)->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->dropIndex(['user_id', 'payment_method']);
            $table->dropColumn('payment_method');
        });

        Schema::table('recurring_rules', function (Blueprint $table): void {
            $table->dropColumn('payment_method');
        });
    }
};
