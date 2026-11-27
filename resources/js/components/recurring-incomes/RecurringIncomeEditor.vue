<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Check, Plus, Trash2 } from '@lucide/vue';
import { computed, watch } from 'vue';
import RecurringIncomeController from '@/actions/App/Http/Controllers/RecurringIncomeController';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import MoneyInput from '@/components/forms/MoneyInput.vue';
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
import type { RecurringIncome } from '@/types/recurringIncomes';

const props = defineProps<{ income: RecurringIncome | null }>();
const emit = defineEmits<{ deleted: [] }>();

const thisMonth = new Date().toISOString().slice(0, 7);

const form = useForm({
    name: '',
    expected: '',
    day_of_month: '',
    starts_month: thisMonth,
    ends_month: '',
});

const isEditing = computed(() => props.income !== null);

watch(
    () => props.income,
    (income) => {
        form.clearErrors();
        form.defaults({
            name: income?.name ?? '',
            expected: income ? centsToInput(income.expectedCents) : '',
            day_of_month: income ? String(income.dayOfMonth) : '',
            starts_month: income ? monthToInput(income.startsMonth) : thisMonth,
            ends_month: monthToInput(income?.endsMonth ?? null),
        });
        form.reset();
    },
    { immediate: true },
);

const submit = () => {
    const request = form.transform((data) => ({
        ...data,
        ends_month: data.ends_month || null,
    }));

    if (props.income) {
        request.patch(RecurringIncomeController.update.url(props.income.id), {
            preserveScroll: true,
        });

        return;
    }

    request.post(RecurringIncomeController.store.url(), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
    });
};

const destroy = () => {
    if (props.income) {
        router.delete(RecurringIncomeController.destroy.url(props.income.id), {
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
                isEditing ? 'Editar receita' : 'Nova receita recorrente'
            }}</CardTitle>
            <CardDescription>{{
                isEditing
                    ? income?.name
                    : 'Entra sozinha em todo mês aberto. Receitas avulsas são lançadas no próprio mês.'
            }}</CardDescription>
        </CardHeader>
        <form @submit.prevent="submit">
            <CardContent class="flex flex-col gap-4">
                <div class="grid gap-2">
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
                    <div class="grid gap-2">
                        <Label for="income-expected">Valor previsto</Label>
                        <MoneyInput
                            id="income-expected"
                            v-model="form.expected"
                            :invalid="!!form.errors.expected"
                        />
                        <InputError :message="form.errors.expected" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="income-day">Dia do mês</Label>
                        <Input
                            id="income-day"
                            v-model="form.day_of_month"
                            type="number"
                            min="1"
                            max="31"
                            inputmode="numeric"
                            :aria-invalid="!!form.errors.day_of_month"
                        />
                        <InputError :message="form.errors.day_of_month" />
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="grid gap-2">
                        <Label for="income-start">Início</Label>
                        <Input
                            id="income-start"
                            v-model="form.starts_month"
                            type="month"
                            :aria-invalid="!!form.errors.starts_month"
                        />
                        <InputError :message="form.errors.starts_month" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="income-end">Fim (opcional)</Label>
                        <Input
                            id="income-end"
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
                    title="Excluir receita recorrente?"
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
