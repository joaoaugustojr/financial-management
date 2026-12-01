<?php

use App\Enums\InstallmentOrigin;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Who pays back a manual plan or a recurring bill charged on my card. Card plans take
     * it from their latest imported parcel.
     */
    public function up(): void
    {
        foreach (['installment_plans', 'recurring_bills'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->unsignedBigInteger('reimbursed_by_id')->nullable()->after('person_id');
                $table->foreign(['reimbursed_by_id', 'account_id'])->references(['id', 'account_id'])->on('people')->restrictOnDelete();
            });
        }

        $manual = InstallmentOrigin::Manual->value;
        DB::statement("ALTER TABLE installment_plans ADD CONSTRAINT installment_plans_reimbursed_by_check CHECK (origin = '{$manual}' OR reimbursed_by_id IS NULL)");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE installment_plans DROP CONSTRAINT installment_plans_reimbursed_by_check');

        foreach (['installment_plans', 'recurring_bills'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropForeign(['reimbursed_by_id', 'account_id']);
                $table->dropColumn('reimbursed_by_id');
            });
        }
    }
};
