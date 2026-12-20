<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
defineProps<{ title: string; description?: string }>()
</script>
<template>
    <Head :title="title"/>
    <header class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-[32px] leading-10 font-extrabold">{{ title }}</h1>
            <p v-if="description" class="ds-description">{{ description }}</p>
        </div>
        <slot/>
    </header>
</template>
