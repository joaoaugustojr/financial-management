<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * What people owe me beyond the "reembolsado por" card charges, which stay derived
     * from card_transactions, and what they paid back. Neither belongs to an opened month.
     */
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('person_id');
            $table->string('description', 80);
            $table->bigInteger('amount_cents');
            $table->date('lent_on');
            $table->date('due_on')->nullable();
            $table->timestamps();

            $table->foreign(['person_id', 'account_id'])->references(['id', 'account_id'])->on('people')->restrictOnDelete();
            $table->index(['account_id', 'person_id']);
        });

        DB::statement('ALTER TABLE loans ADD CONSTRAINT loans_amount_check CHECK (amount_cents > 0)');
        DB::statement('ALTER TABLE loans ADD CONSTRAINT loans_due_check CHECK (due_on IS NULL OR due_on >= lent_on)');

        Schema::create('repayments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('person_id');
            $table->bigInteger('amount_cents');
            $table->date('received_on');
            $table->timestamps();

            $table->foreign(['person_id', 'account_id'])->references(['id', 'account_id'])->on('people')->restrictOnDelete();
            $table->index(['account_id', 'person_id']);
        });

        DB::statement('ALTER TABLE repayments ADD CONSTRAINT repayments_amount_check CHECK (amount_cents > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('repayments');
        Schema::dropIfExists('loans');
    }
};
