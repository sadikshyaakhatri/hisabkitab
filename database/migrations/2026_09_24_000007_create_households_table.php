<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A household a user can share a budget and transaction ledger with.
 *
 * A user belongs to at most one household at a time — simpler than a full
 * membership pivot, and enough for "my partner and I share one budget."
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('households', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80);
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();

            // Shared to invite someone in; short enough to read out loud.
            $table->string('join_code', 8)->unique();

            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table): void {
            $foreign = $table->foreignId('household_id')->nullable()->after('id')
                ->constrained('households');

            // With owner_id cascading the other way this is a cycle, which
            // SQL Server refuses, so there Household clears this itself.
            DB::getDriverName() === 'sqlsrv' ? $foreign->noActionOnDelete() : $foreign->nullOnDelete();
            $table->string('household_role', 16)->nullable()->after('household_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('household_id');
            $table->dropColumn('household_role');
        });

        Schema::dropIfExists('households');
    }
};
