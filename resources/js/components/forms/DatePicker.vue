<script setup lang="ts">
import { CalendarDays } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import CalendarPopover from '@/components/forms/CalendarPopover.vue';
import PickerButton from '@/components/forms/PickerButton.vue';
import { Button } from '@/components/ui/button';
import {
    formatDate,
    formatMonthLong,
    monthValue,
    parseMonth,
    todayInput,
} from '@/lib/dates';
import { cn } from '@/lib/utils';

const props = defineProps<{
    id: string;
    invalid?: boolean;
    optional?: boolean;
    placeholder?: string;
    defaultMonth?: string;
}>();
const model = defineModel<string>({ required: true });

const WEEKDAYS = ['D', 'S', 'T', 'Q', 'Q', 'S', 'S'];

const isOpen = ref(false);
const shown = ref(parseMonth(todayInput()));

watch(isOpen, (open) => {
    if (open) {
        shown.value = parseMonth(
            model.value || props.defaultMonth || todayInput(),
        );
    }
});

const days = computed(() => {
    const { year, month } = shown.value;
    const prefix = monthValue(year, month);

    return {
        leading: new Date(Date.UTC(year, month, 1)).getUTCDay(),
        dates: Array.from(
            { length: new Date(Date.UTC(year, month + 1, 0)).getUTCDate() },
            (_, index) => `${prefix}-${String(index + 1).padStart(2, '0')}`,
        ),
    };
});

const step = (delta: number) => {
    const total = shown.value.year * 12 + shown.value.month + delta;
    shown.value = { year: Math.floor(total / 12), month: total % 12 };
};

const choose = (value: string) => {
    model.value = value;
    isOpen.value = false;
};
</script>

<template>
    <CalendarPopover
        v-model:open="isOpen"
        :title="formatMonthLong(monthValue(shown.year, shown.month))"
        :step-labels="['Mês anterior', 'Próximo mês']"
        today-label="Hoje"
        :optional="optional"
        @step="step"
        @clear="choose('')"
        @today="choose(todayInput())"
    >
        <template #trigger>
            <PickerButton
                :id="id"
                :aria-invalid="invalid"
                :is-empty="!model"
                :icon="CalendarDays"
            >
                <span class="tabular-nums">{{
                    model ? formatDate(model) : (placeholder ?? 'Escolher data')
                }}</span>
            </PickerButton>
        </template>
        <div
            class="mt-3 grid grid-cols-7 gap-1 text-center text-xs text-muted-foreground"
            aria-hidden="true"
        >
            <span v-for="(weekday, index) in WEEKDAYS" :key="index">{{
                weekday
            }}</span>
        </div>
        <div class="mt-1 grid grid-cols-7 gap-1">
            <span v-for="blank in days.leading" :key="`blank-${blank}`" />
            <Button
                v-for="date in days.dates"
                :key="date"
                type="button"
                size="icon-sm"
                :variant="model === date ? 'default' : 'ghost'"
                :class="
                    cn(
                        'font-normal tabular-nums',
                        model !== date && date === todayInput() && 'bg-accent',
                    )
                "
                :aria-label="formatDate(date)"
                :aria-pressed="model === date"
                @click="choose(date)"
            >
                {{ Number(date.slice(8, 10)) }}
            </Button>
        </div>
    </CalendarPopover>
</template>
