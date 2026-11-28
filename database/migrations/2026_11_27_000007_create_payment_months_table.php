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
        Schema::create('payment_months', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->date('payment_month');
            $table->timestamps();

            // Bills and incomes reference (account_id, payment_month), so a row can only land in an opened month of its own account.
            $table->unique(['account_id', 'payment_month']);
        });

        DB::statement('ALTER TABLE payment_months ADD CONSTRAINT payment_months_month_check CHECK (extract(day from payment_month) = 1)');

        Schema::create('bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->date('payment_month');
            $table->string('name', 80);
            $table->unsignedBigInteger('subcategory_id');
            $table->unsignedBigInteger('person_id')->nullable();
            $table->unsignedBigInteger('payment_source_id');
            $table->bigInteger('expected_cents');
            $table->bigInteger('paid_cents')->nullable();
            $table->date('due_date');
            $table->date('paid_on')->nullable();
            // Set once the daily auto-debit run has marked it paid, so an undo is not redone the next day.
            $table->timestamp('auto_debited_at')->nullable();
            $table->string('boleto_line', 48)->nullable();
            $table->unsignedBigInteger('recurring_bill_id')->nullable();
            $table->unsignedBigInteger('installment_plan_id')->nullable();
            $table->timestamps();

            $table->foreign(['account_id', 'payment_month'])->references(['account_id', 'payment_month'])->on('payment_months')->restrictOnDelete();
            $table->foreign(['subcategory_id', 'account_id'])->references(['id', 'account_id'])->on('subcategories')->restrictOnDelete();
            $table->foreign(['person_id', 'account_id'])->references(['id', 'account_id'])->on('people')->restrictOnDelete();
            $table->foreign(['payment_source_id', 'account_id'])->references(['id', 'account_id'])->on('payment_sources')->restrictOnDelete();
            // Opening a month twice must not copy the same recurring bill or installment again.
            $table->unique(['account_id', 'payment_month', 'recurring_bill_id']);
            $table->unique(['account_id', 'payment_month', 'installment_plan_id']);
            $table->index(['account_id', 'due_date']);
        });

        // Deleting a registry row keeps the month's own copy; SET NULL (column) leaves account_id alone.
        DB::statement('ALTER TABLE bills ADD CONSTRAINT bills_recurring_bill_foreign FOREIGN KEY (recurring_bill_id, account_id) REFERENCES recurring_bills (id, account_id) ON DELETE SET NULL (recurring_bill_id)');
        DB::statement('ALTER TABLE bills ADD CONSTRAINT bills_installment_plan_foreign FOREIGN KEY (installment_plan_id, account_id) REFERENCES installment_plans (id, account_id) ON DELETE SET NULL (installment_plan_id)');
        DB::statement('ALTER TABLE bills ADD CONSTRAINT bills_amount_check CHECK (expected_cents >= 0 AND (paid_cents IS NULL OR paid_cents >= 0))');
        DB::statement('ALTER TABLE bills ADD CONSTRAINT bills_payment_check CHECK ((paid_cents IS NULL) = (paid_on IS NULL))');
        DB::statement('ALTER TABLE bills ADD CONSTRAINT bills_origin_check CHECK (recurring_bill_id IS NULL OR installment_plan_id IS NULL)');
        DB::statement("ALTER TABLE bills ADD CONSTRAINT bills_boleto_line_check CHECK (boleto_line IS NULL OR boleto_line ~ '^[0-9]{47,48}$')");

        Schema::create('incomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->date('payment_month');
            $table->string('name', 80);
            $table->bigInteger('expected_cents');
            $table->bigInteger('received_cents')->nullable();
            $table->date('expected_on')->nullable();
            $table->date('received_on')->nullable();
            $table->unsignedBigInteger('recurring_income_id')->nullable();
            $table->timestamps();

            $table->foreign(['account_id', 'payment_month'])->references(['account_id', 'payment_month'])->on('payment_months')->restrictOnDelete();
            $table->unique(['account_id', 'payment_month', 'recurring_income_id']);
        });

        DB::statement('ALTER TABLE incomes ADD CONSTRAINT incomes_recurring_income_foreign FOREIGN KEY (recurring_income_id, account_id) REFERENCES recurring_incomes (id, account_id) ON DELETE SET NULL (recurring_income_id)');
        DB::statement('ALTER TABLE incomes ADD CONSTRAINT incomes_amount_check CHECK (expected_cents >= 0 AND (received_cents IS NULL OR received_cents >= 0))');
        DB::statement('ALTER TABLE incomes ADD CONSTRAINT incomes_receipt_check CHECK ((received_cents IS NULL) = (received_on IS NULL))');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('incomes');
        Schema::dropIfExists('bills');
        Schema::dropIfExists('payment_months');
    }
};
