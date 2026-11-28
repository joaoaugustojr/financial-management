<script setup lang="ts">
import { CalendarDays, ChevronLeft, ChevronRight } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import PickerButton from '@/components/forms/PickerButton.vue';
import { currentMonthInput } from '@/lib/months';
import { cn } from '@/lib/utils';

const props = defineProps<{
    id: string;
    invalid?: boolean;
    optional?: boolean;
    placeholder?: string;
}>();
const model = defineModel<string>({ required: true });

const MONTHS = [
    'jan',
    'fev',
    'mar',
    'abr',
    'mai',
    'jun',
    'jul',
    'ago',
    'set',
    'out',
    'nov',
    'dez',
];
const LONG = new Intl.DateTimeFormat('pt-BR', {
    month: 'long',
    year: 'numeric',
    timeZone: 'UTC',
});

const isOpen = ref(false);
const shownYear = ref(new Date().getFullYear());

watch(isOpen, (open) => {
    if (open) {
        shownYear.value = Number(
            (model.value || currentMonthInput()).slice(0, 4),
        );
    }
});

const label = computed(() =>
    model.value ? LONG.format(new Date(`${model.value}-01T00:00:00Z`)) : '',
);

const valueFor = (index: number) =>
    `${shownYear.value}-${String(index + 1).padStart(2, '0')}`;

const choose = (value: string) => {
    model.value = value;
    isOpen.value = false;
};
</script>

<template>
    <Popover v-model:open="isOpen">
        <PopoverTrigger as-child>
            <slot name="trigger" :label="label">
                <PickerButton
                    :id="props.id"
                    :aria-invalid="props.invalid"
                    :is-empty="!label"
                    :icon="CalendarDays"
                >
                    <span class="first-letter:uppercase">{{
                        label || (props.placeholder ?? 'Escolher mês')
                    }}</span>
                </PickerButton>
            </slot>
        </PopoverTrigger>
        <PopoverContent class="w-72 p-3" align="start">
            <div class="flex items-center justify-between">
                <Button
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    aria-label="Ano anterior"
                    @click="shownYear--"
                >
                    <ChevronLeft />
                </Button>
                <span class="text-sm font-semibold tabular-nums">{{
                    shownYear
                }}</span>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    aria-label="Próximo ano"
                    @click="shownYear++"
                >
                    <ChevronRight />
                </Button>
            </div>
            <div class="mt-3 grid grid-cols-4 gap-1" role="grid">
                <Button
                    v-for="(month, index) in MONTHS"
                    :key="month"
                    type="button"
                    size="sm"
                    :variant="model === valueFor(index) ? 'default' : 'ghost'"
                    :class="
                        cn(
                            'font-normal',
                            model !== valueFor(index) &&
                                valueFor(index) === currentMonthInput() &&
                                'bg-accent',
                        )
                    "
                    :aria-pressed="model === valueFor(index)"
                    @click="choose(valueFor(index))"
                >
                    {{ month }}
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
                    @click="choose(currentMonthInput())"
                >
                    Este mês
                </Button>
            </div>
        </PopoverContent>
    </Popover>
</template>
