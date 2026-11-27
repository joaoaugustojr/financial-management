<?php

use App\Enums\PaymentKind;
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
        Schema::create('payment_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('kind', 20);
            $table->unsignedTinyInteger('closing_day')->nullable();
            $table->unsignedTinyInteger('due_day')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->unique(['account_id', 'name']);
            $table->unique(['id', 'account_id']);
        });

        $kinds = collect(PaymentKind::cases())->map(fn (PaymentKind $kind) => "'{$kind->value}'")->implode(', ');
        $card = PaymentKind::CreditCard->value;

        DB::statement("ALTER TABLE payment_sources ADD CONSTRAINT payment_sources_kind_check CHECK (kind IN ({$kinds}))");
        DB::statement('ALTER TABLE payment_sources ADD CONSTRAINT payment_sources_days_check CHECK (closing_day BETWEEN 1 AND 31 AND due_day BETWEEN 1 AND 31 OR closing_day IS NULL AND due_day IS NULL)');
        // A credit card needs both days (they define which invoice a purchase falls in); other kinds have none.
        DB::statement("ALTER TABLE payment_sources ADD CONSTRAINT payment_sources_card_days_check CHECK ((kind = '{$card}') = (closing_day IS NOT NULL))");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_sources');
    }
};
