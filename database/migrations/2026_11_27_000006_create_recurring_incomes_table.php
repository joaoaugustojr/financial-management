<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('recurring_incomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->bigInteger('expected_cents');
            $table->unsignedTinyInteger('day_of_month');
            $table->date('starts_month');
            $table->date('ends_month')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['account_id', 'is_active']);
            $table->unique(['id', 'account_id']);
        });

        DB::statement('ALTER TABLE recurring_incomes ADD CONSTRAINT recurring_incomes_amount_check CHECK (expected_cents > 0)');
        DB::statement('ALTER TABLE recurring_incomes ADD CONSTRAINT recurring_incomes_day_check CHECK (day_of_month BETWEEN 1 AND 31)');
        DB::statement('ALTER TABLE recurring_incomes ADD CONSTRAINT recurring_incomes_months_check CHECK (extract(day from starts_month) = 1 AND (ends_month IS NULL OR (extract(day from ends_month) = 1 AND ends_month >= starts_month)))');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recurring_incomes');
    }
};
