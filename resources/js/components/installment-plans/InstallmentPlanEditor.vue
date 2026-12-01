<script setup lang="ts">
import InstallmentPlanController from '@/actions/App/Http/Controllers/InstallmentPlanController';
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
    InstallmentPlanData,
    PaymentSourceData,
    PersonData,
} from '@/types/generated';

const props = defineProps<{
    plan: InstallmentPlanData | null;
    categories: CategoryData[];
    people: PersonData[];
    paymentSources: PaymentSourceData[];
}>();
const emit = defineEmits<{ done: [] }>();

const { form, submit } = useRegistryForm(
    () => props.plan,
    (plan) => ({
        name: plan?.name ?? '',
        ...classificationForm(plan?.classification ?? null),
        installment: plan ? centsToInput(plan.installmentCents) : '',
        installments_count: plan?.installmentsCount.toString() ?? '',
        first_month: plan ? monthToInput(plan.firstMonth) : currentMonthInput(),
        due_day: plan?.dueDay?.toString() ?? '',
        reimbursed_by_id: plan?.reimbursedById?.toString() ?? null,
    }),
    {
        store: () => InstallmentPlanController.store.url(),
        update: (id) => InstallmentPlanController.update.url(id),
    },
    () => emit('done'),
);
</script>

<template>
    <EditorForm
        :title="plan ? 'Editar parcelamento' : 'Novo parcelamento'"
        :description="
            plan?.name ??
            'Financiamento, boleto, carnê. Cada mês aberto ganha a parcela, com k/n calculado.'
        "
        :record-id="plan?.id ?? null"
        :processing="form.processing"
        @submit="submit"
    >
        <div class="grid content-start gap-2">
            <Label for="plan-name">Nome</Label>
            <Input
                id="plan-name"
                v-model="form.name"
                maxlength="80"
                placeholder="Ex.: Financiamento do carro"
                :aria-invalid="!!form.errors.name"
            />
            <InputError :message="form.errors.name" />
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div class="grid content-start gap-2">
                <Label for="plan-installment">Valor da parcela</Label>
                <MoneyInput
                    id="plan-installment"
                    v-model="form.installment"
                    :invalid="!!form.errors.installment"
                />
                <InputError :message="form.errors.installment" />
            </div>
            <div class="grid content-start gap-2">
                <Label for="plan-count">Nº de parcelas</Label>
                <IntegerInput
                    id="plan-count"
                    v-model="form.installments_count"
                    :max-digits="3"
                    :invalid="!!form.errors.installments_count"
                />
                <InputError :message="form.errors.installments_count" />
            </div>
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div class="grid content-start gap-2">
                <Label for="plan-first">Primeira parcela</Label>
                <MonthPicker
                    id="plan-first"
                    v-model="form.first_month"
                    :invalid="!!form.errors.first_month"
                />
                <InputError :message="form.errors.first_month" />
            </div>
            <div class="grid content-start gap-2">
                <Label for="plan-due">Dia de vencimento</Label>
                <IntegerInput
                    id="plan-due"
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

        <template #secondary="{ id }">
            <DeleteRecordButton
                :url="InstallmentPlanController.destroy.url(id)"
                title="Excluir parcelamento?"
                description="As parcelas futuras deixam de entrar nos meses. Meses já abertos não mudam."
                @deleted="emit('done')"
            />
        </template>
    </EditorForm>
</template>
