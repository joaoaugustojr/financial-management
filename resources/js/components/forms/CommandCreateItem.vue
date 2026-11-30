<script setup lang="ts">
import { Plus } from '@lucide/vue';
import { computed } from 'vue';
import { CommandItem, useCommand } from '@/components/ui/command';
import { sameName } from '@/lib/names';

const props = defineProps<{ label: string; existing: string[] }>();
const emit = defineEmits<{ create: [name: string] }>();

const { filterState } = useCommand();
const name = computed(() => filterState.search.trim());
const exists = computed(() =>
    props.existing.some((existing) => sameName(existing, name.value)),
);
</script>

<template>
    <CommandItem
        v-if="name && !exists"
        :key="name"
        :value="name"
        @select="(event) => emit('create', String(event.detail.value))"
    >
        <Plus aria-hidden="true" />
        <span class="truncate">{{ label }} <strong>“{{ name }}”</strong></span>
    </CommandItem>
</template>
