<script setup lang="ts">
import AppHeader from '@/components/AppHeader.vue';
import { Toaster } from '@/components/ui/sonner';
</script>

<template>
    <div class="flex min-h-screen w-full flex-col">
        <AppHeader />
        <main
            class="mx-auto flex h-full w-full max-w-7xl flex-1 flex-col gap-3 px-4 pt-5 pb-16 md:gap-4 md:px-8 md:pt-8 md:pb-20"
        >
            <slot />
        </main>
        <Toaster />
    </div>
</template>
