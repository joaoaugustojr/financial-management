<script setup lang="ts">
import { REGISTRY_EDITOR_ID } from '@/composables/useEditorFocus';
</script>

<template>
    <div class="flex flex-col gap-4 lg:flex-row lg:items-start">
        <div class="flex min-w-0 flex-col gap-4 lg:flex-1">
            <slot />
        </div>
        <aside
            :id="REGISTRY_EDITOR_ID"
            class="scroll-mt-20 lg:sticky lg:top-24 lg:w-96"
        >
            <slot name="editor" />
        </aside>
    </div>
</template>
