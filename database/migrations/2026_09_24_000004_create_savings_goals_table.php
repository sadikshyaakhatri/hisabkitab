<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Saving towards something dated — Dashain, Tihar, a wedding.
 *
 * The target date is a Bikram Sambat date the user picks, so the app can say
 * how many months are left and what to set aside each one.
 */
return new class () extends Migration {
    public function up(): void
    {
        Schema::create('savings_goals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('name');
            $table->decimal('target_amount', 12, 2);
            $table->string('target_nepali_date', 10);
            $table->date('target_english_date');
            $table->timestamps();

            $table->index(['user_id', 'target_english_date']);
        });

        Schema::create('savings_contributions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('savings_goal_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('nepali_date', 10);
            $table->date('english_date');
            $table->timestamps();

            $table->index('savings_goal_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('savings_contributions');
        Schema::dropIfExists('savings_goals');
    }
};
