<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Check, Plus, Trash2 } from '@lucide/vue';
import { computed, watch } from 'vue';
import RecurringBillController from '@/actions/App/Http/Controllers/RecurringBillController';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import MoneyInput from '@/components/forms/MoneyInput.vue';
import OptionSelect from '@/components/forms/OptionSelect.vue';
import SubcategorySelect from '@/components/forms/SubcategorySelect.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { centsToInput } from '@/lib/money';
import { monthToInput } from '@/lib/months';
import type { Category } from '@/types/categories';
import type { PaymentSource } from '@/types/paymentSources';
import type { Person } from '@/types/people';
import type { RecurringBill } from '@/types/recurringBills';

const props = defineProps<{
    bill: RecurringBill | null;
    categories: Category[];
    people: Person[];
    paymentSources: PaymentSource[];
}>();
const emit = defineEmits<{ deleted: [] }>();

const NOBODY = 'none';
const thisMonth = new Date().toISOString().slice(0, 7);

const form = useForm({
    name: '',
    subcategory_id: '',
    person_id: NOBODY,
    payment_source_id: '',
    expected: '',
    due_day: '',
    starts_month: thisMonth,
    ends_month: '',
});

const isEditing = computed(() => props.bill !== null);
const personOptions = computed(() => [
    { value: NOBODY, label: 'Eu (sem pessoa)' },
    ...props.people.map((p) => ({ value: String(p.id), label: p.name })),
]);
const sourceOptions = computed(() =>
    props.paymentSources.map((s) => ({ value: String(s.id), label: s.name })),
);

watch(
    () => props.bill,
    (bill) => {
        form.clearErrors();
        form.defaults({
            name: bill?.name ?? '',
            subcategory_id: bill ? String(bill.subcategoryId) : '',
            person_id: bill?.personId ? String(bill.personId) : NOBODY,
            payment_source_id: bill ? String(bill.paymentSourceId) : '',
            expected: bill ? centsToInput(bill.expectedCents) : '',
            due_day: bill ? String(bill.dueDay) : '',
            starts_month: bill ? monthToInput(bill.startsMonth) : thisMonth,
            ends_month: monthToInput(bill?.endsMonth ?? null),
        });
        form.reset();
    },
    { immediate: true },
);

const submit = () => {
    const request = form.transform((data) => ({
        ...data,
        person_id: data.person_id === NOBODY ? null : data.person_id,
        ends_month: data.ends_month || null,
    }));

    if (props.bill) {
        request.patch(RecurringBillController.update.url(props.bill.id), {
            preserveScroll: true,
        });

        return;
    }

    request.post(RecurringBillController.store.url(), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};

const destroy = () => {
    if (props.bill) {
        router.delete(RecurringBillController.destroy.url(props.bill.id), {
            preserveScroll: true,
            onSuccess: () => emit('deleted'),
        });
    }
};
</script>

<template>
    <Card>
        <CardHeader>
            <CardTitle>{{
                isEditing ? 'Editar conta recorrente' : 'Nova conta recorrente'
            }}</CardTitle>
            <CardDescription>{{
                isEditing ? bill?.name : 'Entra sozinha em todo mês aberto.'
            }}</CardDescription>
        </CardHeader>
        <form @submit.prevent="submit">
            <CardContent class="flex flex-col gap-4">
                <div class="grid gap-2">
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
                <div class="grid gap-2">
                    <Label for="bill-subcategory">Subcategoria</Label>
                    <SubcategorySelect
                        id="bill-subcategory"
                        v-model="form.subcategory_id"
                        :categories="categories"
                        :invalid="!!form.errors.subcategory_id"
                    />
                    <InputError :message="form.errors.subcategory_id" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="grid gap-2">
                        <Label for="bill-expected">Valor previsto</Label>
                        <MoneyInput
                            id="bill-expected"
                            v-model="form.expected"
                            :invalid="!!form.errors.expected"
                        />
                        <InputError :message="form.errors.expected" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="bill-due">Dia de vencimento</Label>
                        <Input
                            id="bill-due"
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
                <div class="grid gap-2">
                    <Label for="bill-source">Forma de pagamento</Label>
                    <OptionSelect
                        id="bill-source"
                        v-model="form.payment_source_id"
                        :options="sourceOptions"
                        placeholder="Escolher"
                        :invalid="!!form.errors.payment_source_id"
                    />
                    <InputError :message="form.errors.payment_source_id" />
                </div>
                <div class="grid gap-2">
                    <Label for="bill-person">Para quem</Label>
                    <OptionSelect
                        id="bill-person"
                        v-model="form.person_id"
                        :options="personOptions"
                    />
                    <InputError :message="form.errors.person_id" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="grid gap-2">
                        <Label for="bill-start">Início</Label>
                        <Input
                            id="bill-start"
                            v-model="form.starts_month"
                            type="month"
                            :aria-invalid="!!form.errors.starts_month"
                        />
                        <InputError :message="form.errors.starts_month" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="bill-end">Fim (opcional)</Label>
                        <Input
                            id="bill-end"
                            v-model="form.ends_month"
                            type="month"
                            :aria-invalid="!!form.errors.ends_month"
                        />
                        <InputError :message="form.errors.ends_month" />
                    </div>
                </div>
            </CardContent>
            <CardFooter class="mt-6 flex justify-between gap-2">
                <ConfirmDialog
                    v-if="isEditing"
                    title="Excluir conta recorrente?"
                    description="Ela deixa de entrar nos próximos meses. Meses já abertos não mudam."
                    confirm-label="Excluir"
                    @confirm="destroy"
                >
                    <Button
                        type="button"
                        variant="ghost"
                        class="text-negative hover:text-negative"
                    >
                        <Trash2 />
                        Excluir
                    </Button>
                </ConfirmDialog>
                <span v-else></span>
                <Button type="submit" :disabled="form.processing">
                    <Spinner v-if="form.processing" />
                    <component :is="isEditing ? Check : Plus" v-else />
                    {{ isEditing ? 'Salvar' : 'Criar' }}
                </Button>
            </CardFooter>
        </form>
    </Card>
</template>
