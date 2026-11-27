<script setup lang="ts">
import { Dialog, DialogScrollContent } from '@/components/ui/dialog';

const open = defineModel<boolean>('open', { required: true });
</script>

<template>
    <Dialog v-model:open="open">
        <DialogScrollContent class="bg-card sm:max-w-lg">
            <slot />
        </DialogScrollContent>
    </Dialog>
</template>
