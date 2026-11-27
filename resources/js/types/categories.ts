export type Subcategory = {
    id: number;
    name: string;
    archived: boolean;
};

export type Category = {
    id: number;
    name: string;
    icon: CategoryIconName;
    archived: boolean;
    subcategories: Subcategory[];
};

export type CategoryIconName =
    | 'house'
    | 'car'
    | 'gamepad-2'
    | 'briefcase'
    | 'heart'
    | 'shopping-cart'
    | 'utensils'
    | 'pill'
    | 'book-open'
    | 'plane'
    | 'paw-print'
    | 'gift';
