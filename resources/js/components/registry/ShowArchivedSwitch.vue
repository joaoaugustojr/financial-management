<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';

defineProps<{ showArchived: boolean }>();

const toggle = (archived: boolean) =>
    router.reload({ data: { archived: archived ? 1 : 0 } });
</script>

<template>
    <div class="flex items-center gap-2">
        <Switch
            id="show-archived"
            :model-value="showArchived"
            @update:model-value="toggle"
        />
        <Label for="show-archived">Mostrar arquivadas</Label>
    </div>
</template>
