<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Check, Pencil, Undo2 } from '@lucide/vue';
import { ref } from 'vue';
import DatePicker from '@/components/forms/DatePicker.vue';
import MoneyInput from '@/components/forms/MoneyInput.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { formatDate, todayInput } from '@/lib/dates';
import { centsToInput, formatMoney } from '@/lib/money';

const props = defineProps<{
    url: string;
    fields: { amount: string; date: string };
    labels: {
        title: string;
        amount: string;
        date: string;
        settle: string;
        save: string;
        settled: string;
        undo: string;
    };
    expectedCents: number;
    settledCents: number | null;
    settledOn: string | null;
}>();
const emit = defineEmits<{ done: [] }>();

const isChanging = ref(false);

const form = useForm({
    amount: centsToInput(props.settledCents ?? props.expectedCents),
    date: props.settledOn ?? todayInput(),
});

const settle = () =>
    form
        .transform((data) => ({
            [props.fields.amount]: data.amount,
            [props.fields.date]: data.date,
        }))
        .patch(props.url, {
            preserveScroll: true,
            onSuccess: () => emit('done'),
        });

const undo = () =>
    router.patch(
        props.url,
        { [props.fields.amount]: null, [props.fields.date]: null },
        { preserveScroll: true, onSuccess: () => emit('done') },
    );

const errorFor = (field: string) =>
    (form.errors as Record<string, string | undefined>)[field];
</script>

<template>
    <section
        class="flex flex-col gap-4 rounded-lg border border-border p-4"
        :aria-label="labels.title"
    >
        <div
            v-if="settledOn !== null && settledCents !== null && !isChanging"
            class="flex flex-wrap items-center justify-between gap-3"
        >
            <p class="text-sm">
                {{ labels.settled }} em
                <span class="font-medium tabular-nums">{{
                    formatDate(settledOn)
                }}</span>
                ·
                <span class="font-semibold tabular-nums">{{
                    formatMoney(settledCents)
                }}</span>
            </p>
            <div class="flex flex-wrap gap-2">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    @click="isChanging = true"
                >
                    <Pencil />
                    Alterar
                </Button>
                <Button type="button" variant="outline" size="sm" @click="undo">
                    <Undo2 />
                    {{ labels.undo }}
                </Button>
            </div>
        </div>
        <template v-else>
            <h3 class="text-sm font-semibold">{{ labels.title }}</h3>
            <div class="grid grid-cols-2 gap-3">
                <div class="grid content-start gap-2">
                    <Label for="settle-amount">{{ labels.amount }}</Label>
                    <MoneyInput
                        id="settle-amount"
                        v-model="form.amount"
                        :invalid="!!errorFor(fields.amount)"
                    />
                    <InputError :message="errorFor(fields.amount)" />
                </div>
                <div class="grid content-start gap-2">
                    <Label for="settle-date">{{ labels.date }}</Label>
                    <DatePicker
                        id="settle-date"
                        v-model="form.date"
                        :invalid="!!errorFor(fields.date)"
                    />
                    <InputError :message="errorFor(fields.date)" />
                </div>
            </div>
            <Button
                type="button"
                class="self-end"
                :disabled="form.processing"
                @click="settle"
            >
                <Spinner v-if="form.processing" />
                <Check v-else />
                {{ isChanging ? labels.save : labels.settle }}
            </Button>
        </template>
    </section>
</template>
