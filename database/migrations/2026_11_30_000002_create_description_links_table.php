<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('description_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            // Normalized by App\Support\CardStatements\CardDescription::key().
            $table->string('description');
            $table->unsignedBigInteger('subcategory_id');
            $table->unsignedBigInteger('person_id')->nullable();
            $table->unsignedBigInteger('reimbursed_by_id')->nullable();
            $table->timestamps();

            $table->foreign(['subcategory_id', 'account_id'])->references(['id', 'account_id'])->on('subcategories')->restrictOnDelete();
            $table->foreign(['person_id', 'account_id'])->references(['id', 'account_id'])->on('people')->restrictOnDelete();
            $table->foreign(['reimbursed_by_id', 'account_id'])->references(['id', 'account_id'])->on('people')->restrictOnDelete();
            $table->unique(['account_id', 'description']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('description_links');
    }
};
