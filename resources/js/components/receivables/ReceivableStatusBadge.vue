<script setup lang="ts">
import { computed } from 'vue';
import StatusBadge from '@/components/months/StatusBadge.vue';
import { receivableStatuses } from '@/lib/receivables';
import type { ReceivableStatus } from '@/types/generated';

const props = defineProps<{ status: ReceivableStatus }>();

const shown = computed(() => receivableStatuses[props.status]);
</script>

<template>
    <StatusBadge v-if="shown.tone" :tone="shown.tone" :label="shown.label" />
    <span
        v-else
        class="inline-flex h-6 items-center rounded-md border border-border px-2 text-xs font-medium"
        >{{ shown.label }}</span
    >
</template>
