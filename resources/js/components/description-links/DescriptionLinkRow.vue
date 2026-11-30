<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import { ref } from 'vue';
import DescriptionLinkController from '@/actions/App/Http/Controllers/DescriptionLinkController';
import PersonPicker from '@/components/card-statements/PersonPicker.vue';
import SubcategoryPicker from '@/components/card-statements/SubcategoryPicker.vue';
import type { NewSubcategory } from '@/components/card-statements/SubcategoryPicker.vue';
import DeleteRecordButton from '@/components/registry/DeleteRecordButton.vue';
import { useCategorize } from '@/composables/useCategorize';
import type {
    CategoryData,
    DescriptionLinkData,
    PersonData,
} from '@/types/generated';

const props = defineProps<{
    link: DescriptionLinkData;
    categories: CategoryData[];
    people: PersonData[];
}>();

const { createSubcategory, createPerson } = useCategorize();

const isSubcategoryOpen = ref(false);
const isPersonOpen = ref(false);
const isReimbursedOpen = ref(false);

const save = (changes: {
    subcategory_id?: number;
    person_id?: number | null;
    reimbursed_by_id?: number | null;
}) =>
    router.patch(
        DescriptionLinkController.update.url(props.link.id),
        {
            subcategory_id: props.link.subcategoryId,
            person_id: props.link.personId,
            reimbursed_by_id: props.link.reimbursedById,
            ...changes,
        },
        {
            preserveScroll: true,
            preserveState: true,
            onError: (errors) =>
                toast.error(
                    Object.values(errors)[0] ?? 'Não foi possível salvar.',
                ),
        },
    );

const saveNewSubcategory = (subcategory: NewSubcategory) =>
    createSubcategory(subcategory, (id) => save({ subcategory_id: id }));
</script>

<template>
    <li
        class="flex flex-col gap-3 border-b border-border px-6 py-3 last:border-b-0 hover:bg-muted lg:flex-row lg:items-center"
    >
        <span class="min-w-0 flex-1 truncate font-medium">{{
            link.description
        }}</span>
        <div class="grid gap-2 sm:grid-cols-3 lg:w-xl lg:shrink-0">
            <SubcategoryPicker
                v-model:open="isSubcategoryOpen"
                :categories="categories"
                :subcategory-id="link.subcategoryId"
                @pick="(id) => save({ subcategory_id: id })"
                @create="saveNewSubcategory"
            />
            <PersonPicker
                v-model:open="isPersonOpen"
                :people="people"
                :person-id="link.personId"
                none-label="Eu"
                label="Para quem"
                @pick="(id) => save({ person_id: id })"
                @create="
                    (name) =>
                        createPerson(name, (id) => save({ person_id: id }))
                "
            />
            <span :class="link.reimbursedById !== null && 'text-third-party'">
                <PersonPicker
                    v-model:open="isReimbursedOpen"
                    :people="people"
                    :person-id="link.reimbursedById"
                    none-label="Ninguém"
                    label="Reembolsado por"
                    @pick="(id) => save({ reimbursed_by_id: id })"
                    @create="
                        (name) =>
                            createPerson(name, (id) =>
                                save({ reimbursed_by_id: id }),
                            )
                    "
                />
            </span>
        </div>
        <DeleteRecordButton
            :url="DescriptionLinkController.destroy.url(link.id)"
            :title="`Remover o vínculo “${link.description}”?`"
            description="Na próxima importação, lançamentos com essa descrição chegam sem subcategoria. Os lançamentos já importados não mudam."
        />
    </li>
</template>
