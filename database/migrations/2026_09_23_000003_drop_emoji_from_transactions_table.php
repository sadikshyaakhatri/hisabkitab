<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Transactions are labelled with category icons now, so the per-row emoji
 * the user could pick is no longer read anywhere.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->dropColumn('emoji');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table): void {
            $table->string('emoji', 16)->nullable()->after('description');
        });
    }
};
