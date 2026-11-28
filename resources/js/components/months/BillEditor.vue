<script setup lang="ts">
import BillController from '@/actions/App/Http/Controllers/BillController';
import ClassificationFields from '@/components/forms/ClassificationFields.vue';
import DatePicker from '@/components/forms/DatePicker.vue';
import MoneyInput from '@/components/forms/MoneyInput.vue';
import InputError from '@/components/InputError.vue';
import SettleSection from '@/components/months/SettleSection.vue';
import DeleteRecordButton from '@/components/registry/DeleteRecordButton.vue';
import EditorForm from '@/components/registry/EditorForm.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useRegistryForm } from '@/composables/useRegistryForm';
import { classificationForm } from '@/lib/classification';
import { centsToInput, formatMoney } from '@/lib/money';
import type {
    BillData,
    CategoryData,
    PaymentSourceData,
    PersonData,
} from '@/types/generated';

const props = defineProps<{
    bill: BillData | null;
    month: string;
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
        due_date: bill?.dueDate ?? '',
        boleto_line: bill?.boletoLine ?? '',
    }),
    {
        store: () => BillController.store.url(props.month),
        update: (id) => BillController.update.url(id),
    },
    () => emit('done'),
);
</script>

<template>
    <EditorForm
        :title="bill ? 'Editar conta' : 'Nova conta'"
        :description="
            bill
                ? `${bill.name}${bill.isRecurring ? ' · recorrente' : ''}. As mudanças valem só para este mês.`
                : 'Uma conta avulsa, só deste mês.'
        "
        :is-editing="!!bill"
        :processing="form.processing"
        @submit="submit"
    >
        <div class="grid content-start gap-2">
            <Label for="bill-name">Nome</Label>
            <Input
                id="bill-name"
                v-model="form.name"
                maxlength="80"
                placeholder="Ex.: Conserto da geladeira"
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
                <p
                    v-if="bill?.paidCents != null"
                    class="text-xs text-muted-foreground"
                >
                    Já paga: o mês usa o valor pago,
                    {{ formatMoney(bill.paidCents) }}.
                </p>
            </div>
            <div class="grid content-start gap-2">
                <Label for="bill-due">Vencimento</Label>
                <DatePicker
                    id="bill-due"
                    v-model="form.due_date"
                    :default-month="month"
                    :invalid="!!form.errors.due_date"
                />
                <InputError :message="form.errors.due_date" />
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
        <div class="grid content-start gap-2">
            <Label for="bill-boleto">Linha digitável (opcional)</Label>
            <Input
                id="bill-boleto"
                v-model="form.boleto_line"
                inputmode="numeric"
                autocomplete="off"
                placeholder="Cole o código do boleto"
                class="tabular-nums"
                :aria-invalid="!!form.errors.boleto_line"
            />
            <InputError :message="form.errors.boleto_line" />
        </div>

        <template #secondary>
            <DeleteRecordButton
                :url="BillController.destroy.url(bill!.id)"
                title="Excluir conta?"
                description="A conta sai deste mês. Os cadastros não mudam."
                @deleted="emit('done')"
            />
        </template>
    </EditorForm>

    <SettleSection
        v-if="bill"
        :key="bill.id"
        :url="BillController.paid.url(bill.id)"
        :fields="{ amount: 'paid', date: 'paid_on' }"
        :labels="{
            title: 'Pagamento',
            amount: 'Valor pago',
            date: 'Data do pagamento',
            settle: 'Marcar como paga',
            save: 'Salvar pagamento',
            settled: 'Paga',
            undo: 'Desfazer',
        }"
        :expected-cents="bill.expectedCents"
        :settled-cents="bill.paidCents"
        :settled-on="bill.paidOn"
        @done="emit('done')"
    />
</template>
