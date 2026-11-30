import {
    Baby,
    Banknote,
    BookOpen,
    Briefcase,
    Car,
    Gamepad2,
    Gem,
    Gift,
    Heart,
    House,
    HouseHeart,
    PawPrint,
    Pill,
    Plane,
    ShoppingCart,
    Tag,
    UsersRound,
    Utensils,
} from '@lucide/vue';
import type { Component } from 'vue';
import type { CategoryIcon } from '@/types/generated';

export const categoryIcons: Record<
    CategoryIcon,
    { label: string; icon: Component }
> = {
    house: { label: 'Casa', icon: House },
    car: { label: 'Carro', icon: Car },
    'gamepad-2': { label: 'Lazer', icon: Gamepad2 },
    briefcase: { label: 'Trabalho', icon: Briefcase },
    heart: { label: 'Família', icon: Heart },
    'shopping-cart': { label: 'Compras', icon: ShoppingCart },
    utensils: { label: 'Alimentação', icon: Utensils },
    pill: { label: 'Saúde', icon: Pill },
    'book-open': { label: 'Estudos', icon: BookOpen },
    plane: { label: 'Viagem', icon: Plane },
    'paw-print': { label: 'Pets', icon: PawPrint },
    gift: { label: 'Presentes', icon: Gift },
    banknote: { label: 'Dinheiro', icon: Banknote },
    baby: { label: 'Filhos', icon: Baby },
    'users-round': { label: 'Casal', icon: UsersRound },
    gem: { label: 'Esposa', icon: Gem },
    'house-heart': { label: 'Lar', icon: HouseHeart },
    tag: { label: 'Outros', icon: Tag },
};

export function categoryIcon(name: CategoryIcon): Component {
    return categoryIcons[name].icon;
}
