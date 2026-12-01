<script setup lang="ts">
import { computed, watch } from 'vue';
import OptionSelect from '@/components/forms/OptionSelect.vue';
import InputError from '@/components/InputError.vue';
import { Label } from '@/components/ui/label';
import type { PaymentSourceData, PersonData } from '@/types/generated';

const props = defineProps<{
    people: PersonData[];
    paymentSources: PaymentSourceData[];
    paymentSourceId: string | null;
    error?: string;
}>();

const model = defineModel<string | null>({ required: true });

const isOnCard = computed(
    () =>
        props.paymentSources.find(
            (source) => String(source.id) === props.paymentSourceId,
        )?.kind === 'credit_card',
);
const personOptions = computed(() =>
    props.people.map((person) => ({
        value: String(person.id),
        label: person.name,
    })),
);

watch(isOnCard, (onCard) => {
    if (!onCard) {
        model.value = null;
    }
});
</script>

<template>
    <div v-if="isOnCard" class="grid content-start gap-2">
        <Label for="field-reimbursed">Reembolsado por</Label>
        <div :class="model !== null && 'text-third-party'">
            <OptionSelect
                id="field-reimbursed"
                v-model="model"
                :options="personOptions"
                none-label="Ninguém"
                :invalid="!!error"
            />
        </div>
        <InputError :message="error" />
    </div>
</template>
