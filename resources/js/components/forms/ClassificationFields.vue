<script setup lang="ts">
import { computed } from 'vue';
import OptionSelect from '@/components/forms/OptionSelect.vue';
import SubcategorySelect from '@/components/forms/SubcategorySelect.vue';
import InputError from '@/components/InputError.vue';
import { Label } from '@/components/ui/label';
import type {
    CategoryData,
    PaymentSourceData,
    PersonData,
} from '@/types/generated';

const props = defineProps<{
    categories: CategoryData[];
    people: PersonData[];
    paymentSources: PaymentSourceData[];
    errors: Partial<Record<ClassificationField, string>>;
}>();

type ClassificationField = 'subcategory_id' | 'person_id' | 'payment_source_id';

const subcategoryId = defineModel<string>('subcategoryId', { required: true });
const personId = defineModel<string | null>('personId', { required: true });
const paymentSourceId = defineModel<string | null>('paymentSourceId', {
    required: true,
});

const personOptions = computed(() =>
    props.people.map((p) => ({ value: String(p.id), label: p.name })),
);
const sourceOptions = computed(() =>
    props.paymentSources.map((s) => ({ value: String(s.id), label: s.name })),
);
</script>

<template>
    <div class="grid content-start gap-2">
        <Label for="field-subcategory">Subcategoria</Label>
        <SubcategorySelect
            id="field-subcategory"
            v-model="subcategoryId"
            :categories="categories"
            :invalid="!!errors.subcategory_id"
        />
        <InputError :message="errors.subcategory_id" />
    </div>
    <div class="grid content-start gap-2">
        <Label for="field-source">Forma de pagamento</Label>
        <OptionSelect
            id="field-source"
            v-model="paymentSourceId"
            :options="sourceOptions"
            placeholder="Escolher"
            :invalid="!!errors.payment_source_id"
        />
        <InputError :message="errors.payment_source_id" />
    </div>
    <div class="grid content-start gap-2">
        <Label for="field-person">Para quem</Label>
        <OptionSelect
            id="field-person"
            v-model="personId"
            :options="personOptions"
            none-label="Eu (sem pessoa)"
        />
        <InputError :message="errors.person_id" />
    </div>
</template>
