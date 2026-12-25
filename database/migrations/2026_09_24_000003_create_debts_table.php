<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Money lent to, or borrowed from, someone — सापटी.
 *
 * Deliberately separate from transactions: lending Rs 2,000 to a friend is
 * not an expense and getting it back is not income. Keeping it out of that
 * table is what stops it distorting the totals, the budget and the chart.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('debts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('person');

            // 'lent' = they owe you. 'borrowed' = you owe them.
            $table->string('direction', 16);

            $table->decimal('amount', 12, 2);
            $table->string('description')->nullable();
            $table->string('nepali_date', 10);
            $table->date('english_date');
            $table->timestamps();

            $table->index(['user_id', 'direction']);
            $table->index(['user_id', 'english_date']);
        });

        Schema::create('debt_repayments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('debt_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('nepali_date', 10);
            $table->date('english_date');
            $table->timestamps();

            $table->index('debt_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('debt_repayments');
        Schema::dropIfExists('debts');
    }
};
