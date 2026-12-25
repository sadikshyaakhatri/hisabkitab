<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Which household a row belongs to, if any.
 *
 * Nullable and set once at creation from the recording user's household —
 * a snapshot, so leaving a household later doesn't rewrite history.
 */
return new class () extends Migration {
    public function up(): void
    {
        // SQL Server refuses a second cascade path from users (via
        // households), so there Household clears these itself.
        $onDelete = DB::getDriverName() === 'sqlsrv' ? 'noActionOnDelete' : 'nullOnDelete';

        Schema::table('transactions', function (Blueprint $table) use ($onDelete): void {
            $table->foreignId('household_id')->nullable()->after('user_id')
                ->constrained('households')->{$onDelete}();
            $table->index(['household_id', 'english_date']);
        });

        Schema::table('budgets', function (Blueprint $table) use ($onDelete): void {
            $table->foreignId('household_id')->nullable()->after('user_id')
                ->constrained('households')->{$onDelete}();
            $table->index(['household_id', 'year', 'month']);
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->dropIndex(['household_id', 'english_date']);
            $table->dropConstrainedForeignId('household_id');
        });

        Schema::table('budgets', function (Blueprint $table): void {
            $table->dropIndex(['household_id', 'year', 'month']);
            $table->dropConstrainedForeignId('household_id');
        });
    }
};
