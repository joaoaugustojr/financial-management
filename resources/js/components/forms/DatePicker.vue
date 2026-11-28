<script setup lang="ts">
import { CalendarDays, ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import PickerButton from '@/components/forms/PickerButton.vue';
import { Button } from '@/components/ui/button';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { formatDate, monthName, parseMonth, todayInput } from '@/lib/dates';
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

const pad = (value: number) => String(value).padStart(2, '0');

const days = computed(() => {
    const { year, month } = shown.value;
    const leading = new Date(Date.UTC(year, month, 1)).getUTCDay();
    const count = new Date(Date.UTC(year, month + 1, 0)).getUTCDate();

    return {
        leading,
        dates: Array.from(
            { length: count },
            (_, index) => `${year}-${pad(month + 1)}-${pad(index + 1)}`,
        ),
    };
});

const title = computed(
    () => `${monthName(shown.value.month)} de ${shown.value.year}`,
);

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
    <Popover v-model:open="isOpen">
        <PopoverTrigger as-child>
            <PickerButton
                :id="props.id"
                :aria-invalid="props.invalid"
                :is-empty="!model"
                :icon="CalendarDays"
            >
                <span class="tabular-nums">{{
                    model
                        ? formatDate(model)
                        : (props.placeholder ?? 'Escolher data')
                }}</span>
            </PickerButton>
        </PopoverTrigger>
        <PopoverContent class="w-72 p-3" align="start">
            <div class="flex items-center justify-between">
                <Button
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    aria-label="Mês anterior"
                    @click="step(-1)"
                >
                    <ChevronLeft />
                </Button>
                <span class="text-sm font-semibold first-letter:uppercase">{{
                    title
                }}</span>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    aria-label="Próximo mês"
                    @click="step(1)"
                >
                    <ChevronRight />
                </Button>
            </div>
            <div
                class="mt-3 grid grid-cols-7 gap-1 text-center text-xs text-muted-foreground"
                aria-hidden="true"
            >
                <span v-for="(weekday, index) in WEEKDAYS" :key="index">{{
                    weekday
                }}</span>
            </div>
            <div class="mt-1 grid grid-cols-7 gap-1" role="grid">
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
                            model !== date &&
                                date === todayInput() &&
                                'bg-accent',
                        )
                    "
                    :aria-label="formatDate(date)"
                    :aria-pressed="model === date"
                    @click="choose(date)"
                >
                    {{ Number(date.slice(8, 10)) }}
                </Button>
            </div>
            <div class="mt-3 flex justify-between border-t border-border pt-3">
                <Button
                    v-if="props.optional"
                    type="button"
                    variant="ghost"
                    size="sm"
                    @click="choose('')"
                >
                    Limpar
                </Button>
                <span v-else></span>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    @click="choose(todayInput())"
                >
                    Hoje
                </Button>
            </div>
        </PopoverContent>
    </Popover>
</template>
