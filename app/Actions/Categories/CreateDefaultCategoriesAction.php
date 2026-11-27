<?php

namespace App\Actions\Categories;

use App\Enums\CategoryIcon;
use App\Models\Account;
use App\Models\Category;
use Illuminate\Support\Facades\DB;

class CreateDefaultCategoriesAction
{
    /**
     * Generic starting list for a new account; every name can be edited later.
     *
     * @var array<string, array{CategoryIcon, list<string>}>
     */
    private const DEFAULTS = [
        'Casa' => [CategoryIcon::House, ['Supermercado', 'Limpeza', 'Moradia', 'Energia', 'Água', 'Gás', 'Internet']],
        'Transporte' => [CategoryIcon::Car, ['Combustível', 'Manutenção', 'Seguro', 'Estacionamento']],
        'Alimentação' => [CategoryIcon::Utensils, ['Restaurantes', 'Delivery']],
        'Saúde' => [CategoryIcon::Pill, ['Farmácia', 'Consultas', 'Plano de saúde']],
        'Lazer' => [CategoryIcon::Gamepad, ['Streaming', 'Passeios']],
        'Educação' => [CategoryIcon::Book, ['Escola', 'Cursos']],
        'Compras' => [CategoryIcon::Cart, ['Roupas', 'Casa e decoração']],
    ];

    public function handle(Account $account): void
    {
        DB::transaction(function () use ($account): void {
            $position = 0;

            foreach (self::DEFAULTS as $name => [$icon, $subcategories]) {
                $category = new Category(['name' => $name, 'icon' => $icon, 'position' => $position++]);
                $category->account_id = $account->id;
                $category->save();

                foreach ($subcategories as $index => $subcategory) {
                    $category->subcategories()->make(['name' => $subcategory, 'position' => $index])
                        ->forceFill(['account_id' => $account->id])
                        ->save();
                }
            }
        });
    }
}
