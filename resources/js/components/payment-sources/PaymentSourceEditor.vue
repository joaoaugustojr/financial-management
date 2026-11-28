<script setup lang="ts">
import { computed } from 'vue';
import PaymentSourceController from '@/actions/App/Http/Controllers/PaymentSourceController';
import OptionSelect from '@/components/forms/OptionSelect.vue';
import InputError from '@/components/InputError.vue';
import ArchiveRecordButton from '@/components/registry/ArchiveRecordButton.vue';
import EditorForm from '@/components/registry/EditorForm.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useRegistryForm } from '@/composables/useRegistryForm';
import { paymentKinds } from '@/lib/paymentKinds';
import type { PaymentKind, PaymentSourceData } from '@/types/generated';

const props = defineProps<{ source: PaymentSourceData | null }>();
const emit = defineEmits<{ done: [] }>();

const { form, submit } = useRegistryForm(
    () => props.source,
    (source) => ({
        name: source?.name ?? '',
        kind: (source?.kind ?? 'credit_card') as PaymentKind,
        closing_day: source?.closingDay?.toString() ?? '',
        due_day: source?.dueDay?.toString() ?? '',
    }),
    {
        store: () => PaymentSourceController.store.url(),
        update: (id) => PaymentSourceController.update.url(id),
    },
    () => emit('done'),
);

const kindOptions = Object.entries(paymentKinds).map(([value, kind]) => ({
    value,
    label: kind.label,
}));
const kind = computed({
    get: () => form.kind as string | null,
    set: (value) => (form.kind = value as PaymentKind),
});
</script>

<template>
    <EditorForm
        :title="
            source ? 'Editar forma de pagamento' : 'Nova forma de pagamento'
        "
        :description="
            source?.name ??
            'Cartões precisam dos dias de fechamento e vencimento.'
        "
        :is-editing="!!source"
        :processing="form.processing"
        @submit="submit"
    >
        <div class="grid content-start gap-2">
            <Label for="source-name">Nome</Label>
            <Input
                id="source-name"
                v-model="form.name"
                maxlength="60"
                placeholder="Ex.: Nubank"
                :aria-invalid="!!form.errors.name"
            />
            <InputError :message="form.errors.name" />
        </div>
        <div class="grid content-start gap-2">
            <Label for="source-kind">Tipo</Label>
            <OptionSelect
                id="source-kind"
                v-model="kind"
                :options="kindOptions"
            />
            <InputError :message="form.errors.kind" />
        </div>
        <div v-if="form.kind === 'credit_card'" class="grid grid-cols-2 gap-3">
            <div class="grid content-start gap-2">
                <Label for="source-closing">Dia de fechamento</Label>
                <Input
                    id="source-closing"
                    v-model="form.closing_day"
                    type="number"
                    min="1"
                    max="31"
                    inputmode="numeric"
                    :aria-invalid="!!form.errors.closing_day"
                />
                <InputError :message="form.errors.closing_day" />
            </div>
            <div class="grid content-start gap-2">
                <Label for="source-due">Dia de vencimento</Label>
                <Input
                    id="source-due"
                    v-model="form.due_day"
                    type="number"
                    min="1"
                    max="31"
                    inputmode="numeric"
                    :aria-invalid="!!form.errors.due_day"
                />
                <InputError :message="form.errors.due_day" />
            </div>
        </div>

        <template #secondary>
            <ArchiveRecordButton
                :url="PaymentSourceController.archived.url(source!.id)"
                @archived="emit('done')"
            />
        </template>
    </EditorForm>
</template>
