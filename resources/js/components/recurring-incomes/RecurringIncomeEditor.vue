<script setup lang="ts">
import RecurringIncomeController from '@/actions/App/Http/Controllers/RecurringIncomeController';
import MoneyInput from '@/components/forms/MoneyInput.vue';
import IntegerInput from '@/components/forms/IntegerInput.vue';
import MonthPicker from '@/components/forms/MonthPicker.vue';
import InputError from '@/components/InputError.vue';
import DeleteRecordButton from '@/components/registry/DeleteRecordButton.vue';
import EditorForm from '@/components/registry/EditorForm.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useRegistryForm } from '@/composables/useRegistryForm';
import { centsToInput } from '@/lib/money';
import { currentMonthInput, monthToInput } from '@/lib/dates';
import type { RecurringIncomeData } from '@/types/generated';

const props = defineProps<{ income: RecurringIncomeData | null }>();
const emit = defineEmits<{ done: [] }>();

const { form, submit } = useRegistryForm(
    () => props.income,
    (income) => ({
        name: income?.name ?? '',
        expected: income ? centsToInput(income.expectedCents) : '',
        day_of_month: income?.dayOfMonth.toString() ?? '',
        starts_month: income
            ? monthToInput(income.startsMonth)
            : currentMonthInput(),
        ends_month: monthToInput(income?.endsMonth ?? null),
    }),
    {
        store: () => RecurringIncomeController.store.url(),
        update: (id) => RecurringIncomeController.update.url(id),
    },
    () => emit('done'),
);
</script>

<template>
    <EditorForm
        :title="income ? 'Editar receita' : 'Nova receita recorrente'"
        :description="
            income?.name ??
            'Entra sozinha em todo mês aberto. Receitas avulsas são lançadas no próprio mês.'
        "
        :record-id="income?.id ?? null"
        :processing="form.processing"
        @submit="submit"
    >
        <div class="grid content-start gap-2">
            <Label for="income-name">Descrição</Label>
            <Input
                id="income-name"
                v-model="form.name"
                maxlength="80"
                placeholder="Ex.: Empresa A"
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
            </div>
            <div class="grid content-start gap-2">
                <Label for="income-day">Dia do mês</Label>
                <IntegerInput
                    id="income-day"
                    v-model="form.day_of_month"
                    :max-digits="2"
                    :invalid="!!form.errors.day_of_month"
                />
                <InputError :message="form.errors.day_of_month" />
            </div>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div class="grid content-start gap-2">
                <Label for="income-start">Início</Label>
                <MonthPicker
                    id="income-start"
                    v-model="form.starts_month"
                    :invalid="!!form.errors.starts_month"
                />
                <InputError :message="form.errors.starts_month" />
            </div>
            <div class="grid content-start gap-2">
                <Label for="income-end">Fim (opcional)</Label>
                <MonthPicker
                    id="income-end"
                    v-model="form.ends_month"
                    :invalid="!!form.errors.ends_month"
                    optional
                    placeholder="Sem fim"
                />
                <InputError :message="form.errors.ends_month" />
            </div>
        </div>

        <template #secondary="{ id }">
            <DeleteRecordButton
                :url="RecurringIncomeController.destroy.url(id)"
                title="Excluir receita recorrente?"
                description="Ela deixa de entrar nos próximos meses. Meses já abertos não mudam."
                @deleted="emit('done')"
            />
        </template>
    </EditorForm>
</template>
