<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('budgets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Bikram Sambat month and year, so budgets line up with the
            // Nepali month the user actually sees in the app.
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');

            // Null means the overall budget for the month; a value scopes
            // the budget to a single spending category.
            $table->string('category', 32)->nullable();

            $table->decimal('amount', 12, 2);
            $table->timestamps();

            $table->index(['user_id', 'year', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budgets');
    }
};
