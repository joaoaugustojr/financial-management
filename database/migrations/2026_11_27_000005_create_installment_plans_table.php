<?php

use App\Enums\InstallmentOrigin;
use App\Models\InstallmentPlan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('installment_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('origin', 20)->default(InstallmentOrigin::Manual->value);
            $table->string('name', 80);
            $table->unsignedBigInteger('subcategory_id')->nullable();
            $table->unsignedBigInteger('person_id')->nullable();
            $table->unsignedBigInteger('payment_source_id');
            $table->bigInteger('installment_cents');
            $table->unsignedSmallInteger('installments_count');
            $table->date('first_month');
            $table->unsignedTinyInteger('due_day')->nullable();
            // Card plans are matched on import by this normalized description (App\Support\CardStatements\CardDescription::groupKey()).
            $table->string('description_key')->nullable();
            $table->timestamps();

            $table->foreign(['subcategory_id', 'account_id'])->references(['id', 'account_id'])->on('subcategories')->restrictOnDelete();
            $table->foreign(['person_id', 'account_id'])->references(['id', 'account_id'])->on('people')->restrictOnDelete();
            $table->foreign(['payment_source_id', 'account_id'])->references(['id', 'account_id'])->on('payment_sources')->restrictOnDelete();
            $table->index(['account_id', 'first_month']);
            $table->index(['account_id', 'payment_source_id', 'first_month']);
            $table->unique(['id', 'account_id']);
        });

        $origins = collect(InstallmentOrigin::cases())->map(fn (InstallmentOrigin $origin) => "'{$origin->value}'")->implode(', ');
        $manual = InstallmentOrigin::Manual->value;
        $card = InstallmentOrigin::Card->value;

        DB::statement("ALTER TABLE installment_plans ADD CONSTRAINT installment_plans_origin_check CHECK (origin IN ({$origins}))");
        $max = InstallmentPlan::MAX_INSTALLMENTS;
        DB::statement("ALTER TABLE installment_plans ADD CONSTRAINT installment_plans_amount_check CHECK (installment_cents > 0 AND installments_count BETWEEN 1 AND {$max})");
        DB::statement('ALTER TABLE installment_plans ADD CONSTRAINT installment_plans_month_check CHECK (extract(day from first_month) = 1)');
        // Manual plans become their own payable, so they need a due day; card ones follow the invoice.
        // A card plan is created on import before anyone categorizes it.
        DB::statement("ALTER TABLE installment_plans ADD CONSTRAINT installment_plans_subcategory_check CHECK (origin <> '{$manual}' OR subcategory_id IS NOT NULL)");
        DB::statement("ALTER TABLE installment_plans ADD CONSTRAINT installment_plans_description_key_check CHECK (origin <> '{$card}' OR description_key IS NOT NULL)");
        DB::statement("ALTER TABLE installment_plans ADD CONSTRAINT installment_plans_due_day_check CHECK ((origin <> '{$manual}' OR due_day IS NOT NULL) AND (due_day IS NULL OR due_day BETWEEN 1 AND 31))");
    }

    public function down(): void
    {
        Schema::dropIfExists('installment_plans');
    }
};
