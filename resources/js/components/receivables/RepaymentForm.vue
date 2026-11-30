<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Check, Info } from '@lucide/vue';
import { computed, nextTick, ref, watch } from 'vue';
import RepaymentController from '@/actions/App/Http/Controllers/RepaymentController';
import DatePicker from '@/components/forms/DatePicker.vue';
import MoneyInput from '@/components/forms/MoneyInput.vue';
import OptionSelect from '@/components/forms/OptionSelect.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useClearErrorsOnChange } from '@/composables/useClearErrorsOnChange';
import { todayInput } from '@/lib/dates';
import { inputToCents } from '@/lib/money';
import { repaymentPreview } from '@/lib/receivables';
import type { ReceivablePersonData } from '@/types/generated';

const props = defineProps<{ debtors: ReceivablePersonData[] }>();
const personId = defineModel<number | null>('personId', { required: true });

const form = useForm({
    debtor_id: '',
    amount: '',
    received_on: todayInput(),
});

const options = computed(() =>
    props.debtors
        .filter((person) => person.openCents > 0)
        .map((person) => ({ value: String(person.id), label: person.name })),
);

const root = ref<HTMLElement | null>(null);

watch(
    personId,
    async (id) => {
        form.debtor_id = id === null ? '' : String(id);

        if (id === null || !root.value) {
            return;
        }

        await nextTick();
        root.value.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        root.value.querySelector<HTMLElement>('#repayment-amount')?.focus();
    },
    { immediate: true },
);
useClearErrorsOnChange(form);
watch(
    () => form.debtor_id,
    (id) => {
        personId.value = id ? Number(id) : null;
        form.clearErrors('amount');
    },
);

const person = computed(
    () => props.debtors.find((debtor) => debtor.id === personId.value) ?? null,
);
const preview = computed(() => {
    const cents = form.amount ? inputToCents(form.amount) : 0;

    return person.value && cents > 0
        ? repaymentPreview(person.value, cents)
        : null;
});

const submit = () =>
    form.post(RepaymentController.store.url(), {
        preserveScroll: true,
        onSuccess: () => form.reset('amount'),
    });
</script>

<template>
    <section
        ref="root"
        class="rounded-xl border border-border bg-card shadow-sm"
    >
        <div class="px-6 pt-6">
            <h2 class="text-base font-semibold tracking-tight">
                Registrar recebimento
            </h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Abate primeiro o valor mais antigo
            </p>
        </div>
        <form class="flex flex-col gap-4 p-6" @submit.prevent="submit">
            <div class="grid content-start gap-2">
                <Label for="repayment-person">Pessoa</Label>
                <OptionSelect
                    id="repayment-person"
                    v-model="form.debtor_id"
                    :options="options"
                    placeholder="Quem pagou"
                    :invalid="!!form.errors.debtor_id"
                />
                <InputError :message="form.errors.debtor_id" />
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div class="grid content-start gap-2">
                    <Label for="repayment-amount">Valor</Label>
                    <MoneyInput
                        id="repayment-amount"
                        v-model="form.amount"
                        :invalid="!!form.errors.amount"
                    />
                    <InputError :message="form.errors.amount" />
                </div>
                <div class="grid content-start gap-2">
                    <Label for="repayment-date">Data</Label>
                    <DatePicker
                        id="repayment-date"
                        v-model="form.received_on"
                        :invalid="!!form.errors.received_on"
                    />
                    <InputError :message="form.errors.received_on" />
                </div>
            </div>
            <p
                v-if="preview"
                class="flex gap-2 rounded-lg bg-muted p-3 text-sm"
                aria-live="polite"
            >
                <Info
                    class="mt-0.5 size-4 shrink-0 text-muted-foreground"
                    aria-hidden="true"
                />
                <span>{{ preview }}</span>
            </p>
            <Button
                type="submit"
                class="w-full"
                :disabled="form.processing || options.length === 0"
            >
                <Spinner v-if="form.processing" />
                <Check v-else />
                {{ form.processing ? 'Registrando…' : 'Registrar' }}
            </Button>
        </form>
    </section>
</template>
