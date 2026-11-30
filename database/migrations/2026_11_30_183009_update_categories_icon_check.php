<?php

use App\Enums\CategoryIcon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Rebuilds the icon check from the enum, so icons added to CategoryIcon become valid.
     */
    public function up(): void
    {
        $icons = collect(CategoryIcon::cases())->map(fn (CategoryIcon $icon) => "'{$icon->value}'")->implode(', ');

        DB::statement('ALTER TABLE categories DROP CONSTRAINT categories_icon_check');
        DB::statement("ALTER TABLE categories ADD CONSTRAINT categories_icon_check CHECK (icon IN ({$icons}))");
    }
};
