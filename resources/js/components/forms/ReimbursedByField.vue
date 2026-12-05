<script setup lang="ts">
import { computed } from 'vue';
import OptionSelect from '@/components/forms/OptionSelect.vue';
import InputError from '@/components/InputError.vue';
import { Label } from '@/components/ui/label';
import type { PersonData } from '@/types/generated';

const props = defineProps<{
    people: PersonData[];
    error?: string;
}>();

const model = defineModel<string | null>({ required: true });

const personOptions = computed(() =>
    props.people.map((person) => ({
        value: String(person.id),
        label: person.name,
    })),
);
</script>

<template>
    <div class="grid content-start gap-2">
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
