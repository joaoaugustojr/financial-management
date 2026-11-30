import { router, usePage } from '@inertiajs/vue3';
import CategoryController from '@/actions/App/Http/Controllers/CategoryController';
import PersonController from '@/actions/App/Http/Controllers/PersonController';
import SubcategoryController from '@/actions/App/Http/Controllers/SubcategoryController';
import type { NewSubcategory } from '@/components/forms/SubcategoryPicker.vue';
import { showFirstError } from '@/lib/flashToast';
import { sameName } from '@/lib/names';
import type { CategoryData, PersonData } from '@/types/generated';

const visitOptions = {
    preserveScroll: true,
    preserveState: true,
    onError: showFirstError,
};

/**
 * Creates a subcategory (and its new category) or a person typed into a picker, then hands
 * the new id to the caller once the page props have it.
 */
export function useCreateOptions() {
    const page = usePage<{
        categories: CategoryData[];
        people: PersonData[];
    }>();

    const createSubcategory = (
        subcategory: NewSubcategory,
        onCreated: (subcategoryId: number) => void,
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
                            onCreated(created.id);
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
        name: string,
        onCreated: (personId: number) => void,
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
                        onCreated(person.id);
                    }
                },
            },
        );

    return { createSubcategory, createPerson };
}
