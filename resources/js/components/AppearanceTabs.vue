<script setup lang="ts">
import { Monitor, Moon, Sun } from '@lucide/vue';
import { useAppearance } from '@/composables/useAppearance';

const { appearance, updateAppearance } = useAppearance();

const tabs = [
    { value: 'system', Icon: Monitor, label: 'Sistema' },
    { value: 'light', Icon: Sun, label: 'Claro' },
    { value: 'dark', Icon: Moon, label: 'Escuro' },
] as const;
</script>

<template>
    <div
        role="radiogroup"
        aria-label="Tema"
        class="inline-flex h-9 items-center gap-0.5 rounded-lg bg-muted p-0.5"
    >
        <button
            v-for="{ value, Icon, label } in tabs"
            :key="value"
            type="button"
            role="radio"
            :aria-checked="appearance === value"
            @click="updateAppearance(value)"
            :class="[
                'flex h-8 items-center gap-1.5 rounded-md px-2.5 text-sm font-medium transition-colors',
                appearance === value
                    ? 'bg-card text-foreground shadow-sm'
                    : 'text-muted-foreground hover:text-foreground',
            ]"
        >
            <component :is="Icon" class="size-4" aria-hidden="true" />
            <span>{{ label }}</span>
        </button>
    </div>
</template>
