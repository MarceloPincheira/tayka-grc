<script setup lang="ts">
import { BookOpen, FileText } from 'lucide-vue-next'
import type { DocumentVersion } from '../types'
import { availability } from './libraryContent'

defineProps<{ version: DocumentVersion; short?: boolean }>()
defineEmits<{ view: [id: number, section?: 'read'] }>()
</script>

<template>
    <button v-if="availability(version) === 'direct' || availability(version) === 'transcribed'"
        type="button" aria-haspopup="dialog"
        class="inline-flex max-w-full items-center gap-1.5 text-left font-semibold text-brand hover:underline"
        :aria-label="version.transcribed ? 'Leer transcripción de '+version.title+' · v'+version.number : 'Leer versión '+version.number+' de '+version.title"
        @click="$emit('view', version.id, 'read')">
        <BookOpen aria-hidden="true" class="size-4 shrink-0"/>
        <span class="[overflow-wrap:anywhere]">{{ short ? 'Leer versión '+version.number : version.title }}</span>
    </button>
    <button v-else type="button" aria-haspopup="dialog"
        class="inline-flex max-w-full items-center gap-1.5 text-left font-semibold hover:underline"
        :aria-label="'Abrir ficha de '+version.title+' · v'+version.number" @click="$emit('view', version.id)">
        <FileText aria-hidden="true" class="size-4 shrink-0 text-muted"/>
        <span class="[overflow-wrap:anywhere]">{{ short ? 'Abrir ficha' : version.title }}</span>
    </button>
</template>
