<script setup lang="ts">
import { Search } from '@lucide/vue';
import { Input } from '@/components/ui/input';

defineProps<{ label: string }>();

const model = defineModel<string>({ required: true });
</script>

<template>
    <div class="relative w-full sm:w-72">
        <Search
            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
            aria-hidden="true"
        />
        <Input
            v-model="model"
            class="pl-9"
            :placeholder="`${label}…`"
            :aria-label="label"
        />
    </div>
</template>
