<script setup lang="ts">
import { computed } from 'vue';
import PaymentSourceController from '@/actions/App/Http/Controllers/PaymentSourceController';
import OptionSelect from '@/components/forms/OptionSelect.vue';
import IntegerInput from '@/components/forms/IntegerInput.vue';
import InputError from '@/components/InputError.vue';
import ArchiveRecordButton from '@/components/registry/ArchiveRecordButton.vue';
import EditorForm from '@/components/registry/EditorForm.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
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
        imports_statements: source?.importsStatements ?? true,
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
        :record-id="source?.id ?? null"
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
                <IntegerInput
                    id="source-closing"
                    v-model="form.closing_day"
                    :max-digits="2"
                    :invalid="!!form.errors.closing_day"
                />
                <InputError :message="form.errors.closing_day" />
            </div>
            <div class="grid content-start gap-2">
                <Label for="source-due">Dia de vencimento</Label>
                <IntegerInput
                    id="source-due"
                    v-model="form.due_day"
                    :max-digits="2"
                    :invalid="!!form.errors.due_day"
                />
                <InputError :message="form.errors.due_day" />
            </div>
        </div>
        <div
            v-if="form.kind === 'credit_card'"
            class="flex items-start justify-between gap-4"
        >
            <div class="grid gap-1">
                <Label for="source-imports">Importar fatura por arquivo</Label>
                <p class="text-sm text-muted-foreground">
                    {{
                        form.imports_statements
                            ? 'O mês espera o CSV; o que está cadastrado neste cartão chega pela fatura.'
                            : 'Recorrentes e parcelamentos deste cartão entram como contas ao abrir o mês.'
                    }}
                </p>
            </div>
            <Switch id="source-imports" v-model="form.imports_statements" />
        </div>

        <template #secondary="{ id }">
            <ArchiveRecordButton
                :url="PaymentSourceController.archived.url(id)"
                @archived="emit('done')"
            />
        </template>
    </EditorForm>
</template>
