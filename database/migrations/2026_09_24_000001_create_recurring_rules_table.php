<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A transaction the user expects every month — salary, rent, internet, an EMI.
 *
 * Rules do not write transactions on their own. Each month the rule becomes
 * "due" and the user confirms it, so nothing lands in the ledger unasked.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('recurring_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 16);
            $table->decimal('amount', 12, 2);
            $table->string('category', 32);
            $table->string('description')->nullable();

            // Nepali day of the month, 1-32. Clamped to the month's length.
            $table->unsignedTinyInteger('day_of_month');

            $table->boolean('is_active')->default(true);

            // Set when the user skips a month, so it is not offered again.
            $table->unsignedSmallInteger('skipped_year')->nullable();
            $table->unsignedTinyInteger('skipped_month')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'is_active']);
        });

        Schema::table('transactions', function (Blueprint $table): void {
            $foreign = $table->foreignId('recurring_rule_id')
                ->nullable()
                ->after('user_id')
                ->constrained('recurring_rules');

            // SQL Server refuses a second cascade path from users to
            // transactions, so there RecurringRule clears this itself.
            DB::getDriverName() === 'sqlsrv' ? $foreign->noActionOnDelete() : $foreign->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('recurring_rule_id');
        });

        Schema::dropIfExists('recurring_rules');
    }
};
