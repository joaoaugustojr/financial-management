<?php

namespace App\Actions\Categories;

use App\Enums\CategoryIcon;
use App\Models\Account;
use App\Models\Category;
use App\Support\Tenancy\CurrentAccount;

class CreateDefaultCategoriesAction
{
    /**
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

    public function __construct(
        private CurrentAccount $currentAccount,
    ) {}

    public function handle(Account $account): void
    {
        $this->currentAccount->runAs($account->id, function (): void {
            foreach (self::DEFAULTS as $name => [$icon, $subcategories]) {
                $category = Category::create(['name' => $name, 'icon' => $icon]);

                foreach ($subcategories as $subcategory) {
                    $category->subcategories()->create(['name' => $subcategory]);
                }
            }
        });
    }
}
