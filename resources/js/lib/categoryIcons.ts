import {
    BookOpen,
    Briefcase,
    Car,
    Gamepad2,
    Gift,
    Heart,
    House,
    PawPrint,
    Pill,
    Plane,
    ShoppingCart,
    Utensils,
} from '@lucide/vue';
import type { Component } from 'vue';
import type { CategoryIconName } from '@/types/categories';

export const categoryIcons: {
    value: CategoryIconName;
    label: string;
    icon: Component;
}[] = [
    { value: 'house', label: 'Casa', icon: House },
    { value: 'car', label: 'Carro', icon: Car },
    { value: 'gamepad-2', label: 'Lazer', icon: Gamepad2 },
    { value: 'briefcase', label: 'Trabalho', icon: Briefcase },
    { value: 'heart', label: 'Família', icon: Heart },
    { value: 'shopping-cart', label: 'Compras', icon: ShoppingCart },
    { value: 'utensils', label: 'Alimentação', icon: Utensils },
    { value: 'pill', label: 'Saúde', icon: Pill },
    { value: 'book-open', label: 'Estudos', icon: BookOpen },
    { value: 'plane', label: 'Viagem', icon: Plane },
    { value: 'paw-print', label: 'Pets', icon: PawPrint },
    { value: 'gift', label: 'Presentes', icon: Gift },
];

export function categoryIcon(name: CategoryIconName): Component {
    return (
        categoryIcons.find((option) => option.value === name) ??
        categoryIcons[0]
    ).icon;
}
