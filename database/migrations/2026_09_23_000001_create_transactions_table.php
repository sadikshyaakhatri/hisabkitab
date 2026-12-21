<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 16);
            $table->decimal('amount', 12, 2);
            $table->string('category', 32);
            $table->string('description')->nullable();
            $table->string('emoji', 16)->nullable();

            // Nepali date is what the user sees; the English date drives
            // all sorting, grouping and range queries.
            $table->string('nepali_date', 10);
            $table->date('english_date');

            $table->timestamps();

            $table->index(['user_id', 'english_date']);
            $table->index(['user_id', 'type']);
            $table->index(['user_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
