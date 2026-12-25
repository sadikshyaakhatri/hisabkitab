<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The user's own say over the quick-add row.
 *
 * A row here is either a pinned shortcut (shown first, with whatever name and
 * amount the user chose) or, when is_hidden is set, an instruction to stop
 * suggesting that category and amount. Everything else on the row is still
 * learned from spending, so a new account needs none of this.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('quick_add_shortcuts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('category', 32);
            $table->decimal('amount', 12, 2);
            $table->string('label')->nullable();
            $table->boolean('is_hidden')->default(false);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            // One decision per category/amount pair: pinned or hidden, not both.
            $table->unique(['user_id', 'category', 'amount']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quick_add_shortcuts');
    }
};
