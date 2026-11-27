<?php

use App\Enums\CategoryIcon;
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
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('icon', 30);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->unique(['account_id', 'name']);
            // Lets subcategories reference (id, account_id), so a child can never point at another tenant's category.
            $table->unique(['id', 'account_id']);
            $table->index(['account_id', 'position']);
        });

        $icons = collect(CategoryIcon::cases())->map(fn (CategoryIcon $icon) => "'{$icon->value}'")->implode(', ');
        DB::statement("ALTER TABLE categories ADD CONSTRAINT categories_icon_check CHECK (icon IN ({$icons}))");

        Schema::create('subcategories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('category_id');
            $table->string('name', 60);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->foreign(['category_id', 'account_id'])
                ->references(['id', 'account_id'])->on('categories')
                ->restrictOnDelete();
            $table->unique(['category_id', 'name']);
            $table->unique(['id', 'account_id']);
            $table->index(['category_id', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subcategories');
        Schema::dropIfExists('categories');
    }
};
