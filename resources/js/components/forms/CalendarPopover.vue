<script setup lang="ts">
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';

defineProps<{
    title: string;
    stepLabels: [previous: string, next: string];
    todayLabel: string;
    optional?: boolean;
}>();
defineEmits<{ step: [delta: number]; clear: []; today: [] }>();
const isOpen = defineModel<boolean>('open', { required: true });
</script>

<template>
    <Popover v-model:open="isOpen">
        <PopoverTrigger as-child>
            <slot name="trigger" />
        </PopoverTrigger>
        <PopoverContent class="w-72 p-3" align="start">
            <div class="flex items-center justify-between">
                <Button
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    :aria-label="stepLabels[0]"
                    @click="$emit('step', -1)"
                >
                    <ChevronLeft />
                </Button>
                <span
                    class="text-sm font-semibold tabular-nums first-letter:uppercase"
                    >{{ title }}</span
                >
                <Button
                    type="button"
                    variant="ghost"
                    size="icon-sm"
                    :aria-label="stepLabels[1]"
                    @click="$emit('step', 1)"
                >
                    <ChevronRight />
                </Button>
            </div>
            <slot />
            <div class="mt-3 flex justify-between border-t border-border pt-3">
                <Button
                    v-if="optional"
                    type="button"
                    variant="ghost"
                    size="sm"
                    @click="$emit('clear')"
                >
                    Limpar
                </Button>
                <span v-else></span>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    @click="$emit('today')"
                >
                    {{ todayLabel }}
                </Button>
            </div>
        </PopoverContent>
    </Popover>
</template>
