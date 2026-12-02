<?php

use App\Enums\PaymentKind;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Whether a card's invoice arrives by file import. Cards already in use keep doing so;
     * a card that doesn't brings its registry rows into the month as bills.
     */
    public function up(): void
    {
        Schema::table('payment_sources', function (Blueprint $table) {
            $table->boolean('imports_statements')->default(false)->after('due_day');
        });

        $card = PaymentKind::CreditCard->value;
        DB::table('payment_sources')->where('kind', $card)->update(['imports_statements' => true]);
        DB::statement("ALTER TABLE payment_sources ADD CONSTRAINT payment_sources_imports_statements_check CHECK (kind = '{$card}' OR imports_statements = false)");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE payment_sources DROP CONSTRAINT payment_sources_imports_statements_check');

        Schema::table('payment_sources', function (Blueprint $table) {
            $table->dropColumn('imports_statements');
        });
    }
};
