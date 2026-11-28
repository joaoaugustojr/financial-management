<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { registrySections } from '@/lib/registry';

defineProps<{ title: string; description: string }>();

const { isCurrentUrl } = useCurrentUrl();
</script>

<template>
    <div class="flex flex-col gap-4 pb-2">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p
                    class="text-xs font-medium tracking-wider text-muted-foreground uppercase"
                >
                    Cadastros
                </p>
                <h1 class="mt-1 text-3xl font-semibold tracking-tight">
                    {{ title }}
                </h1>
                <p class="mt-2 text-base text-muted-foreground">
                    {{ description }}
                </p>
            </div>
            <slot name="actions" />
        </div>

        <nav
            aria-label="Cadastros"
            class="flex max-w-full gap-0.5 self-start overflow-x-auto rounded-lg bg-muted p-0.5"
        >
            <Link
                v-for="section in registrySections"
                :key="section.label"
                :href="section.href"
                :aria-current="isCurrentUrl(section.href) ? 'page' : undefined"
                :class="[
                    'flex h-8 shrink-0 items-center rounded-md px-3 text-sm font-medium transition-colors',
                    isCurrentUrl(section.href)
                        ? 'bg-card text-foreground shadow-sm dark:bg-input'
                        : 'text-muted-foreground hover:text-foreground',
                ]"
            >
                {{ section.label }}
            </Link>
        </nav>
    </div>
</template>
