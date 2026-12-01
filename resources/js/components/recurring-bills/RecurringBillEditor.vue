<script setup lang="ts">
import RecurringBillController from '@/actions/App/Http/Controllers/RecurringBillController';
import ClassificationFields from '@/components/forms/ClassificationFields.vue';
import MoneyInput from '@/components/forms/MoneyInput.vue';
import IntegerInput from '@/components/forms/IntegerInput.vue';
import MonthPicker from '@/components/forms/MonthPicker.vue';
import ReimbursedByField from '@/components/forms/ReimbursedByField.vue';
import InputError from '@/components/InputError.vue';
import DeleteRecordButton from '@/components/registry/DeleteRecordButton.vue';
import EditorForm from '@/components/registry/EditorForm.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useRegistryForm } from '@/composables/useRegistryForm';
import { classificationForm } from '@/lib/classification';
import { centsToInput } from '@/lib/money';
import { currentMonthInput, monthToInput } from '@/lib/dates';
import type {
    CategoryData,
    PaymentSourceData,
    PersonData,
    RecurringBillData,
} from '@/types/generated';

const props = defineProps<{
    bill: RecurringBillData | null;
    categories: CategoryData[];
    people: PersonData[];
    paymentSources: PaymentSourceData[];
}>();
const emit = defineEmits<{ done: [] }>();

const { form, submit } = useRegistryForm(
    () => props.bill,
    (bill) => ({
        name: bill?.name ?? '',
        ...classificationForm(bill?.classification ?? null),
        expected: bill ? centsToInput(bill.expectedCents) : '',
        due_day: bill?.dueDay.toString() ?? '',
        starts_month: bill
            ? monthToInput(bill.startsMonth)
            : currentMonthInput(),
        ends_month: monthToInput(bill?.endsMonth ?? null),
        reimbursed_by_id: bill?.reimbursedById?.toString() ?? null,
    }),
    {
        store: () => RecurringBillController.store.url(),
        update: (id) => RecurringBillController.update.url(id),
    },
    () => emit('done'),
);
</script>

<template>
    <EditorForm
        :title="bill ? 'Editar conta recorrente' : 'Nova conta recorrente'"
        :description="bill?.name ?? 'Entra sozinha em todo mês aberto.'"
        :record-id="bill?.id ?? null"
        :processing="form.processing"
        @submit="submit"
    >
        <div class="grid content-start gap-2">
            <Label for="bill-name">Nome</Label>
            <Input
                id="bill-name"
                v-model="form.name"
                maxlength="80"
                placeholder="Ex.: Energia"
                :aria-invalid="!!form.errors.name"
            />
            <InputError :message="form.errors.name" />
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div class="grid content-start gap-2">
                <Label for="bill-expected">Valor previsto</Label>
                <MoneyInput
                    id="bill-expected"
                    v-model="form.expected"
                    :invalid="!!form.errors.expected"
                />
                <InputError :message="form.errors.expected" />
            </div>
            <div class="grid content-start gap-2">
                <Label for="bill-due">Dia de vencimento</Label>
                <IntegerInput
                    id="bill-due"
                    v-model="form.due_day"
                    :max-digits="2"
                    :invalid="!!form.errors.due_day"
                />
                <InputError :message="form.errors.due_day" />
            </div>
        </div>
        <ClassificationFields
            v-model:subcategory-id="form.subcategory_id"
            v-model:person-id="form.person_id"
            v-model:payment-source-id="form.payment_source_id"
            :categories="categories"
            :people="people"
            :payment-sources="paymentSources"
            :errors="form.errors"
        />
        <ReimbursedByField
            v-model="form.reimbursed_by_id"
            :people="people"
            :payment-sources="paymentSources"
            :payment-source-id="form.payment_source_id"
            :error="form.errors.reimbursed_by_id"
        />
        <div class="grid grid-cols-2 gap-3">
            <div class="grid content-start gap-2">
                <Label for="bill-start">Início</Label>
                <MonthPicker
                    id="bill-start"
                    v-model="form.starts_month"
                    :invalid="!!form.errors.starts_month"
                />
                <InputError :message="form.errors.starts_month" />
            </div>
            <div class="grid content-start gap-2">
                <Label for="bill-end">Fim (opcional)</Label>
                <MonthPicker
                    id="bill-end"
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
                :url="RecurringBillController.destroy.url(id)"
                title="Excluir conta recorrente?"
                description="Ela deixa de entrar nos próximos meses. Meses já abertos não mudam."
                @deleted="emit('done')"
            />
        </template>
    </EditorForm>
</template>
