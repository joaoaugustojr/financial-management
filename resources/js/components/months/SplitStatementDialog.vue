<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { CalendarClock } from '@lucide/vue';
import { computed } from 'vue';
import CardStatementController from '@/actions/App/Http/Controllers/CardStatementController';
import IntegerInput from '@/components/forms/IntegerInput.vue';
import MoneyInput from '@/components/forms/MoneyInput.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { monthName, parseMonth, monthValue } from '@/lib/dates';
import { formatMoney, formatSignedMoney, inputToCents } from '@/lib/money';
import type { CardStatementData } from '@/types/generated';

const props = defineProps<{ statement: CardStatementData; month: string }>();
const emit = defineEmits<{ done: [] }>();

const form = useForm({
    down_payment: '',
    installments_count: '',
    installment: '',
});

const downPayment = computed(() => inputToCents(form.down_payment));
const count = computed(() => Number(form.installments_count) || 0);
const parcel = computed(() => inputToCents(form.installment));
const parcelsTotal = computed(() => count.value * parcel.value);
const totalPaid = computed(() => downPayment.value + parcelsTotal.value);
const interest = computed(() => totalPaid.value - props.statement.totalCents);
const deferred = computed(() => props.statement.totalCents - downPayment.value);

const monthAfter = (offset: number) => {
    const { year, month } = parseMonth(props.month);
    const index = month + offset;

    return monthValue(year + Math.floor(index / 12), ((index % 12) + 12) % 12);
};
const parcelsRange = computed(() =>
    count.value <= 1
        ? monthName(monthAfter(1))
        : `${monthName(monthAfter(1)).slice(0, 3)} a ${monthName(monthAfter(count.value)).slice(0, 3)}`,
);

const isComplete = computed(() => count.value > 0 && parcel.value > 0);

const submit = () =>
    form.post(CardStatementController.split.url(props.statement.id), {
        preserveScroll: true,
        onSuccess: () => emit('done'),
    });
</script>

<template>
    <form class="flex flex-col gap-4" @submit.prevent="submit">
        <DialogHeader>
            <DialogTitle
                >Parcelar fatura do {{ statement.cardName }}</DialogTitle
            >
            <DialogDescription
                >Informe o que o banco ofereceu. A entrada fica neste mês e as
                parcelas vão para as próximas faturas.</DialogDescription
            >
        </DialogHeader>

        <div class="grid content-start gap-2">
            <Label for="split-down-payment">Entrada</Label>
            <MoneyInput
                id="split-down-payment"
                v-model="form.down_payment"
                :invalid="!!form.errors.down_payment"
            />
            <InputError :message="form.errors.down_payment" />
        </div>
        <div class="grid grid-cols-2 gap-3">
            <div class="grid content-start gap-2">
                <Label for="split-count">Parcelas</Label>
                <IntegerInput
                    id="split-count"
                    v-model="form.installments_count"
                    :max-digits="2"
                    :invalid="!!form.errors.installments_count"
                />
                <InputError :message="form.errors.installments_count" />
            </div>
            <div class="grid content-start gap-2">
                <Label for="split-installment">Valor da parcela</Label>
                <MoneyInput
                    id="split-installment"
                    v-model="form.installment"
                    :invalid="!!form.errors.installment"
                />
                <InputError :message="form.errors.installment" />
            </div>
        </div>

        <dl
            class="grid grid-cols-2 gap-x-4 gap-y-1 rounded-lg border border-border p-4 text-sm"
        >
            <dt class="text-muted-foreground">Valor da fatura</dt>
            <dd class="text-right tabular-nums">
                {{ formatMoney(statement.totalCents) }}
            </dd>
            <dt class="text-muted-foreground">Entrada neste mês</dt>
            <dd class="text-right tabular-nums">
                {{ formatMoney(downPayment) }}
            </dd>
            <template v-if="isComplete">
                <dt class="text-muted-foreground">
                    {{ count }} × {{ formatMoney(parcel) }} ({{ parcelsRange }})
                </dt>
                <dd class="text-right tabular-nums">
                    {{ formatMoney(parcelsTotal) }}
                </dd>
                <dt class="font-medium">Total que você vai pagar</dt>
                <dd class="text-right font-semibold tabular-nums">
                    {{ formatMoney(totalPaid) }}
                </dd>
                <dt class="text-negative">Custo do parcelamento (juros)</dt>
                <dd class="text-right font-semibold text-negative tabular-nums">
                    {{ formatSignedMoney(interest) }}
                </dd>
            </template>
        </dl>
        <p v-if="isComplete" class="text-sm text-muted-foreground">
            O saldo previsto de {{ monthName(month) }} melhora
            {{ formatMoney(deferred) }}. A partir de
            {{ monthName(monthAfter(1)) }}, cada fatura traz
            {{ formatMoney(parcel) }} em Encargos financeiros.
        </p>

        <DialogFooter>
            <Button type="submit" :disabled="form.processing || !isComplete">
                <Spinner v-if="form.processing" />
                <CalendarClock v-else />
                {{ form.processing ? 'Parcelando…' : 'Parcelar fatura' }}
            </Button>
        </DialogFooter>
    </form>
</template>
