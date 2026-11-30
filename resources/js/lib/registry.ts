import { router } from '@inertiajs/vue3';
import CategoryController from '@/actions/App/Http/Controllers/CategoryController';
import DescriptionLinkController from '@/actions/App/Http/Controllers/DescriptionLinkController';
import InstallmentPlanController from '@/actions/App/Http/Controllers/InstallmentPlanController';
import PaymentSourceController from '@/actions/App/Http/Controllers/PaymentSourceController';
import PersonController from '@/actions/App/Http/Controllers/PersonController';
import RecurringBillController from '@/actions/App/Http/Controllers/RecurringBillController';
import RecurringIncomeController from '@/actions/App/Http/Controllers/RecurringIncomeController';

/** Every registry screen: the tabs, and what lights up "Cadastros" in the menu. */
export const registrySections = [
    { label: 'Categorias', href: CategoryController.index() },
    { label: 'Pessoas', href: PersonController.index() },
    { label: 'Formas de pagamento', href: PaymentSourceController.index() },
    { label: 'Recorrentes', href: RecurringBillController.index() },
    { label: 'Parcelamentos', href: InstallmentPlanController.index() },
    { label: 'Receitas', href: RecurringIncomeController.index() },
    { label: 'Vínculos', href: DescriptionLinkController.index() },
];

export function isRegistryUrl(path: string): boolean {
    return registrySections.some((section) =>
        path.startsWith(section.href.url),
    );
}

export function setArchived(
    url: string,
    archived: boolean,
    onSuccess?: () => void,
) {
    router.patch(url, { archived }, { preserveScroll: true, onSuccess });
}
