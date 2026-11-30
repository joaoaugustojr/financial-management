<script setup lang="ts">
import { CalendarDays } from '@lucide/vue';
import { ref, watch } from 'vue';
import CalendarPopover from '@/components/forms/CalendarPopover.vue';
import PickerButton from '@/components/forms/PickerButton.vue';
import { Button } from '@/components/ui/button';
import {
    currentMonthInput,
    formatMonthLong,
    monthValue,
    parseMonth,
    shortMonthName,
} from '@/lib/dates';
import { cn } from '@/lib/utils';

const props = defineProps<{
    id?: string;
    invalid?: boolean;
    optional?: boolean;
    placeholder?: string;
}>();
const model = defineModel<string>({ required: true });

const isOpen = ref(false);
const shownYear = ref(parseMonth(currentMonthInput()).year);

watch(isOpen, (open) => {
    if (open) {
        shownYear.value = parseMonth(model.value || currentMonthInput()).year;
    }
});

const valueFor = (index: number) => monthValue(shownYear.value, index);

const choose = (value: string) => {
    model.value = value;
    isOpen.value = false;
};
</script>

<template>
    <CalendarPopover
        v-model:open="isOpen"
        :title="String(shownYear)"
        :step-labels="['Ano anterior', 'Próximo ano']"
        today-label="Este mês"
        :optional="optional"
        @step="shownYear += $event"
        @clear="choose('')"
        @today="choose(currentMonthInput())"
    >
        <template #trigger>
            <slot name="trigger">
                <PickerButton
                    :id="props.id"
                    :aria-invalid="props.invalid"
                    :is-empty="!model"
                    :icon="CalendarDays"
                >
                    <span class="first-letter:uppercase">{{
                        model
                            ? formatMonthLong(model)
                            : (props.placeholder ?? 'Escolher mês')
                    }}</span>
                </PickerButton>
            </slot>
        </template>
        <div class="mt-3 grid grid-cols-4 gap-1">
            <Button
                v-for="index in 12"
                :key="index"
                type="button"
                size="sm"
                :variant="model === valueFor(index - 1) ? 'default' : 'ghost'"
                :class="
                    cn(
                        'font-normal',
                        model !== valueFor(index - 1) &&
                            valueFor(index - 1) === currentMonthInput() &&
                            'bg-accent',
                    )
                "
                :aria-pressed="model === valueFor(index - 1)"
                @click="choose(valueFor(index - 1))"
            >
                {{ shortMonthName(index - 1) }}
            </Button>
        </div>
    </CalendarPopover>
</template>
