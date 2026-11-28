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
        Schema::create('recurring_bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->unsignedBigInteger('subcategory_id');
            $table->unsignedBigInteger('person_id')->nullable();
            $table->unsignedBigInteger('payment_source_id');
            $table->bigInteger('expected_cents');
            $table->unsignedTinyInteger('due_day');
            $table->date('starts_month');
            $table->date('ends_month')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign(['subcategory_id', 'account_id'])->references(['id', 'account_id'])->on('subcategories')->restrictOnDelete();
            $table->foreign(['person_id', 'account_id'])->references(['id', 'account_id'])->on('people')->restrictOnDelete();
            $table->foreign(['payment_source_id', 'account_id'])->references(['id', 'account_id'])->on('payment_sources')->restrictOnDelete();
            $table->index(['account_id', 'is_active']);
            $table->unique(['id', 'account_id']);
        });

        DB::statement('ALTER TABLE recurring_bills ADD CONSTRAINT recurring_bills_amount_check CHECK (expected_cents >= 0)');
        DB::statement('ALTER TABLE recurring_bills ADD CONSTRAINT recurring_bills_due_day_check CHECK (due_day BETWEEN 1 AND 31)');
        DB::statement('ALTER TABLE recurring_bills ADD CONSTRAINT recurring_bills_months_check CHECK (extract(day from starts_month) = 1 AND (ends_month IS NULL OR (extract(day from ends_month) = 1 AND ends_month >= starts_month)))');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('recurring_bills');
    }
};
