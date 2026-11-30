import { router, usePage } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import CardTransactionController from '@/actions/App/Http/Controllers/CardTransactionController';
import CategoryController from '@/actions/App/Http/Controllers/CategoryController';
import PersonController from '@/actions/App/Http/Controllers/PersonController';
import SubcategoryController from '@/actions/App/Http/Controllers/SubcategoryController';
import type { NewSubcategory } from '@/components/card-statements/SubcategoryPicker.vue';
import type { CategoryData, PersonData } from '@/types/generated';

export type Changes = {
    subcategory_id?: number;
    person_id?: number | null;
    reimbursed_by_id?: number | null;
};

export type PersonField = 'person_id' | 'reimbursed_by_id';

const sameName = (a: string, b: string) =>
    a.localeCompare(b, 'pt-BR', { sensitivity: 'base' }) === 0;

const visitOptions = {
    preserveScroll: true,
    preserveState: true,
    onError: (errors: Record<string, string>) =>
        toast.error(Object.values(errors)[0] ?? 'Não foi possível salvar.'),
};

export function useCategorize() {
    const page = usePage<{
        categories: CategoryData[];
        people: PersonData[];
    }>();

    const apply = (ids: number[], changes: Changes, onDone?: () => void) =>
        router.patch(
            CardTransactionController.categorize.url(),
            { ids, ...changes },
            { ...visitOptions, onSuccess: () => onDone?.() },
        );

    const createSubcategory = (
        ids: number[],
        subcategory: NewSubcategory,
        onDone?: () => void,
    ) => {
        const createIn = (categoryId: number) =>
            router.post(
                SubcategoryController.store.url(categoryId),
                { name: subcategory.name },
                {
                    ...visitOptions,
                    onSuccess: () => {
                        const created = page.props.categories
                            .find((category) => category.id === categoryId)
                            ?.subcategories.find((sub) =>
                                sameName(sub.name, subcategory.name),
                            );

                        if (created) {
                            apply(ids, { subcategory_id: created.id }, onDone);
                        }
                    },
                },
            );

        if (subcategory.categoryId !== null) {
            createIn(subcategory.categoryId);

            return;
        }

        router.post(
            CategoryController.store.url(),
            { name: subcategory.categoryName, icon: 'tag' },
            {
                ...visitOptions,
                onSuccess: () => {
                    const category = page.props.categories.find((category) =>
                        sameName(category.name, subcategory.categoryName ?? ''),
                    );

                    if (category) {
                        createIn(category.id);
                    }
                },
            },
        );
    };

    const createPerson = (
        ids: number[],
        field: PersonField,
        name: string,
        onDone?: () => void,
    ) =>
        router.post(
            PersonController.store.url(),
            { name },
            {
                ...visitOptions,
                onSuccess: () => {
                    const person = page.props.people.find((person) =>
                        sameName(person.name, name),
                    );

                    if (person) {
                        apply(ids, { [field]: person.id }, onDone);
                    }
                },
            },
        );

    return { apply, createSubcategory, createPerson };
}
