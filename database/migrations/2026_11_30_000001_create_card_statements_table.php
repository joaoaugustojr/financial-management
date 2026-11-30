<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('card_statements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->date('payment_month');
            $table->unsignedBigInteger('payment_source_id');
            $table->date('due_date');
            $table->bigInteger('paid_cents')->nullable();
            $table->date('paid_on')->nullable();
            // Set when the invoice is paid in installments: this month pays only the down payment.
            $table->bigInteger('down_payment_cents')->nullable();
            $table->unsignedBigInteger('split_plan_id')->nullable();
            $table->timestamps();

            $table->foreign(['split_plan_id', 'account_id'])->references(['id', 'account_id'])->on('installment_plans')->restrictOnDelete();
            $table->foreign(['account_id', 'payment_month'])->references(['account_id', 'payment_month'])->on('payment_months')->restrictOnDelete();
            $table->foreign(['payment_source_id', 'account_id'])->references(['id', 'account_id'])->on('payment_sources')->restrictOnDelete();
            $table->unique(['account_id', 'payment_month', 'payment_source_id']);
            $table->unique(['id', 'account_id']);
        });

        DB::statement('ALTER TABLE card_statements ADD CONSTRAINT card_statements_amount_check CHECK (paid_cents IS NULL OR paid_cents >= 0)');
        DB::statement('ALTER TABLE card_statements ADD CONSTRAINT card_statements_payment_check CHECK ((paid_cents IS NULL) = (paid_on IS NULL))');
        DB::statement('ALTER TABLE card_statements ADD CONSTRAINT card_statements_split_check CHECK ((down_payment_cents IS NULL) = (split_plan_id IS NULL) AND (down_payment_cents IS NULL OR down_payment_cents >= 0))');

        Schema::create('card_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('card_statement_id');
            $table->date('posted_on');
            $table->string('description');
            // Refunds (e.g. IOF returned) come in negative.
            $table->bigInteger('amount_cents');
            $table->unsignedSmallInteger('installment_number')->nullable();
            $table->unsignedSmallInteger('installments_count')->nullable();
            // Position among identical rows of the same file, so two equal purchases on one day stay two and a reimport adds nothing.
            $table->unsignedSmallInteger('occurrence');
            $table->unsignedBigInteger('subcategory_id')->nullable();
            $table->unsignedBigInteger('person_id')->nullable();
            $table->unsignedBigInteger('reimbursed_by_id')->nullable();
            $table->unsignedBigInteger('installment_plan_id')->nullable();
            // Set when the import categorized it from a remembered link, not by hand.
            $table->boolean('is_from_link')->default(false);
            $table->timestamps();

            $table->foreign(['card_statement_id', 'account_id'])->references(['id', 'account_id'])->on('card_statements')->cascadeOnDelete();
            $table->foreign(['subcategory_id', 'account_id'])->references(['id', 'account_id'])->on('subcategories')->restrictOnDelete();
            $table->foreign(['person_id', 'account_id'])->references(['id', 'account_id'])->on('people')->restrictOnDelete();
            $table->foreign(['reimbursed_by_id', 'account_id'])->references(['id', 'account_id'])->on('people')->restrictOnDelete();
            $table->unique(['card_statement_id', 'posted_on', 'description', 'amount_cents', 'occurrence']);
        });

        DB::statement('ALTER TABLE card_transactions ADD CONSTRAINT card_transactions_installment_check CHECK (installment_number IS NULL AND installments_count IS NULL OR installment_number BETWEEN 1 AND installments_count)');
        DB::statement('ALTER TABLE card_transactions ADD CONSTRAINT card_transactions_occurrence_check CHECK (occurrence >= 1)');
        DB::statement('ALTER TABLE card_transactions ADD CONSTRAINT card_transactions_installment_plan_foreign FOREIGN KEY (installment_plan_id, account_id) REFERENCES installment_plans (id, account_id) ON DELETE SET NULL (installment_plan_id)');
        DB::statement('ALTER TABLE card_transactions ADD CONSTRAINT card_transactions_link_check CHECK (NOT is_from_link OR subcategory_id IS NOT NULL)');
    }

    public function down(): void
    {
        Schema::dropIfExists('card_transactions');
        Schema::dropIfExists('card_statements');
    }
};
