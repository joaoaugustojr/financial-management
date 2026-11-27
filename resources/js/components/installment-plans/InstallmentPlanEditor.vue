<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Check, Plus, Trash2 } from '@lucide/vue';
import { computed, watch } from 'vue';
import InstallmentPlanController from '@/actions/App/Http/Controllers/InstallmentPlanController';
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
import type { InstallmentPlan } from '@/types/installmentPlans';

const props = defineProps<{
    plan: InstallmentPlan | null;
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
    installment: '',
    installments_count: '',
    first_month: thisMonth,
    due_day: '',
});

const isEditing = computed(() => props.plan !== null);
const personOptions = computed(() => [
    { value: NOBODY, label: 'Eu (sem pessoa)' },
    ...props.people.map((p) => ({ value: String(p.id), label: p.name })),
]);
const sourceOptions = computed(() =>
    props.paymentSources.map((s) => ({ value: String(s.id), label: s.name })),
);

watch(
    () => props.plan,
    (plan) => {
        form.clearErrors();
        form.defaults({
            name: plan?.name ?? '',
            subcategory_id: plan ? String(plan.subcategoryId) : '',
            person_id: plan?.personId ? String(plan.personId) : NOBODY,
            payment_source_id: plan ? String(plan.paymentSourceId) : '',
            installment: plan ? centsToInput(plan.installmentCents) : '',
            installments_count: plan ? String(plan.installmentsCount) : '',
            first_month: plan ? monthToInput(plan.firstMonth) : thisMonth,
            due_day: plan?.dueDay ? String(plan.dueDay) : '',
        });
        form.reset();
    },
    { immediate: true },
);

const submit = () => {
    const request = form.transform((data) => ({
        ...data,
        person_id: data.person_id === NOBODY ? null : data.person_id,
    }));

    if (props.plan) {
        request.patch(InstallmentPlanController.update.url(props.plan.id), {
            preserveScroll: true,
        });

        return;
    }

    request.post(InstallmentPlanController.store.url(), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};

const destroy = () => {
    if (props.plan) {
        router.delete(InstallmentPlanController.destroy.url(props.plan.id), {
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
                isEditing ? 'Editar parcelamento' : 'Novo parcelamento'
            }}</CardTitle>
            <CardDescription>{{
                isEditing
                    ? plan?.name
                    : 'Financiamento, boleto, carnê. Cada mês aberto ganha a parcela, com k/n calculado.'
            }}</CardDescription>
        </CardHeader>
        <form @submit.prevent="submit">
            <CardContent class="flex flex-col gap-4">
                <div class="grid gap-2">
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
                <div class="grid gap-2">
                    <Label for="plan-subcategory">Subcategoria</Label>
                    <SubcategorySelect
                        id="plan-subcategory"
                        v-model="form.subcategory_id"
                        :categories="categories"
                        :invalid="!!form.errors.subcategory_id"
                    />
                    <InputError :message="form.errors.subcategory_id" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="grid gap-2">
                        <Label for="plan-installment">Valor da parcela</Label>
                        <MoneyInput
                            id="plan-installment"
                            v-model="form.installment"
                            :invalid="!!form.errors.installment"
                        />
                        <InputError :message="form.errors.installment" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="plan-count">Nº de parcelas</Label>
                        <Input
                            id="plan-count"
                            v-model="form.installments_count"
                            type="number"
                            min="1"
                            max="600"
                            inputmode="numeric"
                            :aria-invalid="!!form.errors.installments_count"
                        />
                        <InputError :message="form.errors.installments_count" />
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="grid gap-2">
                        <Label for="plan-first">Primeira parcela</Label>
                        <Input
                            id="plan-first"
                            v-model="form.first_month"
                            type="month"
                            :aria-invalid="!!form.errors.first_month"
                        />
                        <InputError :message="form.errors.first_month" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="plan-due">Dia de vencimento</Label>
                        <Input
                            id="plan-due"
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
                    <Label for="plan-source">Forma de pagamento</Label>
                    <OptionSelect
                        id="plan-source"
                        v-model="form.payment_source_id"
                        :options="sourceOptions"
                        placeholder="Escolher"
                        :invalid="!!form.errors.payment_source_id"
                    />
                    <InputError :message="form.errors.payment_source_id" />
                </div>
                <div class="grid gap-2">
                    <Label for="plan-person">Para quem</Label>
                    <OptionSelect
                        id="plan-person"
                        v-model="form.person_id"
                        :options="personOptions"
                    />
                    <InputError :message="form.errors.person_id" />
                </div>
            </CardContent>
            <CardFooter class="mt-6 flex justify-between gap-2">
                <ConfirmDialog
                    v-if="isEditing"
                    title="Excluir parcelamento?"
                    description="As parcelas futuras deixam de entrar nos meses. Meses já abertos não mudam."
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
