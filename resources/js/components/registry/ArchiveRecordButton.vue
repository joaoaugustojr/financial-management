<script setup lang="ts">
import { Archive } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { setArchived } from '@/lib/registry';

const props = defineProps<{ url: string }>();
const emit = defineEmits<{ archived: [] }>();
</script>

<template>
    <Button
        type="button"
        variant="ghost"
        class="text-negative hover:text-negative"
        @click="setArchived(props.url, true, () => emit('archived'))"
    >
        <Archive />
        Arquivar
    </Button>
</template>
