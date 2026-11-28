<script setup lang="ts">
import IncomeController from '@/actions/App/Http/Controllers/IncomeController';
import DatePicker from '@/components/forms/DatePicker.vue';
import MoneyInput from '@/components/forms/MoneyInput.vue';
import InputError from '@/components/InputError.vue';
import SettleSection from '@/components/months/SettleSection.vue';
import DeleteRecordButton from '@/components/registry/DeleteRecordButton.vue';
import EditorForm from '@/components/registry/EditorForm.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useRegistryForm } from '@/composables/useRegistryForm';
import { centsToInput, formatMoney } from '@/lib/money';
import type { IncomeData } from '@/types/generated';

const props = defineProps<{ income: IncomeData | null; month: string }>();
const emit = defineEmits<{ done: [] }>();

const { form, submit } = useRegistryForm(
    () => props.income,
    (income) => ({
        name: income?.name ?? '',
        expected: income ? centsToInput(income.expectedCents) : '',
        expected_on: income?.expectedOn ?? '',
    }),
    {
        store: () => IncomeController.store.url(props.month),
        update: (id) => IncomeController.update.url(id),
    },
    () => emit('done'),
);
</script>

<template>
    <EditorForm
        :title="income ? 'Editar receita' : 'Nova receita'"
        :description="
            income
                ? `${income.name}${income.isRecurring ? ' · recorrente' : ''}. As mudanças valem só para este mês.`
                : 'Uma receita avulsa, só deste mês.'
        "
        :is-editing="!!income"
        :processing="form.processing"
        @submit="submit"
    >
        <div class="grid content-start gap-2">
            <Label for="income-name">Descrição</Label>
            <Input
                id="income-name"
                v-model="form.name"
                maxlength="80"
                placeholder="Ex.: Serviço extra"
                :aria-invalid="!!form.errors.name"
            />
            <InputError :message="form.errors.name" />
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div class="grid content-start gap-2">
                <Label for="income-expected">Valor previsto</Label>
                <MoneyInput
                    id="income-expected"
                    v-model="form.expected"
                    :invalid="!!form.errors.expected"
                />
                <InputError :message="form.errors.expected" />
                <p
                    v-if="income?.receivedCents != null"
                    class="text-xs text-muted-foreground"
                >
                    Já recebida: o mês usa o valor recebido,
                    {{ formatMoney(income.receivedCents) }}.
                </p>
            </div>
            <div class="grid content-start gap-2">
                <Label for="income-date">Data prevista (opcional)</Label>
                <DatePicker
                    id="income-date"
                    v-model="form.expected_on"
                    :default-month="month"
                    :invalid="!!form.errors.expected_on"
                    optional
                    placeholder="Sem data"
                />
                <InputError :message="form.errors.expected_on" />
            </div>
        </div>

        <template #secondary>
            <DeleteRecordButton
                :url="IncomeController.destroy.url(income!.id)"
                title="Excluir receita?"
                description="A receita sai deste mês. Os cadastros não mudam."
                @deleted="emit('done')"
            />
        </template>
    </EditorForm>

    <SettleSection
        v-if="income"
        :key="income.id"
        :url="IncomeController.received.url(income.id)"
        :fields="{ amount: 'received', date: 'received_on' }"
        :labels="{
            title: 'Recebimento',
            amount: 'Valor recebido',
            date: 'Data do recebimento',
            settle: 'Marcar como recebida',
            save: 'Salvar recebimento',
            settled: 'Recebida',
            undo: 'Desfazer',
        }"
        :expected-cents="income.expectedCents"
        :settled-cents="income.receivedCents"
        :settled-on="income.receivedOn"
        @done="emit('done')"
    />
</template>
