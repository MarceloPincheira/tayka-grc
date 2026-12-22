<script setup lang="ts">
import { Presentation, Video } from 'lucide-vue-next'
import { shortDate } from '../shared/types'
import type { Material } from '../shared/training'

defineProps<{ material: Material; courseId: number }>()
</script>

<template>
    <div class="grid min-w-0 gap-3">
        <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm">
            <span class="mr-auto text-muted">Versión {{ material.version }} · {{ shortDate(material.created_at) }}</span>
            <a v-if="material.presentation" class="inline-flex items-center gap-2 py-1 font-semibold text-brand hover:underline"
                :href="'/capacitacion/' + courseId + '/material/' + material.version + '/presentacion'">
                <Presentation :size="17" aria-hidden="true" /> Descargar presentación PDF
            </a>
            <a v-if="material.video_url" :href="material.video_url" target="_blank" rel="noopener noreferrer"
                class="inline-flex items-center gap-2 py-1 font-semibold text-brand hover:underline">
                <Video :size="17" aria-hidden="true" /> Ver video <span class="sr-only">en otra pestaña</span>
            </a>
        </div>
        <div class="max-h-[50dvh] overflow-y-auto rounded-lg bg-soft p-4 leading-7 whitespace-pre-line sm:px-5" role="region"
            :aria-label="'Material de estudio de la versión ' + material.version" tabindex="0">{{ material.material }}</div>
    </div>
</template>
