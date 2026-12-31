<script setup lang="ts">
import { Accessibility, X } from 'lucide-vue-next'
import { ref, useId } from 'vue'
import AccessibilityOptions from './AccessibilityOptions.vue'

defineProps<{ showLabel?: boolean }>()
const dialog = ref<HTMLDialogElement>()
const title = useId()
</script>

<template>
    <button type="button" class="flex min-h-11 min-w-11 items-center justify-center gap-2 rounded-lg text-sm font-semibold text-brand hover:bg-soft"
        aria-haspopup="dialog" aria-label="Accesibilidad" title="Accesibilidad" @click="dialog?.showModal()">
        <Accessibility :size="20" aria-hidden="true" />
        <span v-if="showLabel">Accesibilidad</span>
    </button>
    <dialog ref="dialog" :aria-labelledby="title"
        class="ds-dialog m-auto w-[min(94vw,25rem)] rounded-panel bg-white text-ink shadow-xl backdrop:bg-slate-950/40">
        <header class="ds-dialog-header">
            <h2 :id="title" class="ds-title">Accesibilidad</h2>
            <button type="button" aria-label="Cerrar ajustes" class="grid size-11 place-items-center rounded-lg text-brand hover:bg-soft"
                @click="dialog?.close()"><X :size="20" aria-hidden="true" /></button>
        </header>
        <div class="ds-dialog-body"><AccessibilityOptions /></div>
    </dialog>
</template>
