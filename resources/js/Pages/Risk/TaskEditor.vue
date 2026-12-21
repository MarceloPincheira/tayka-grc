<script setup lang="ts">
import { ref } from 'vue'
const props = defineProps<{ title: string; secondary?: boolean }>()
const panel = ref<HTMLDetailsElement>()
function close() {
    if (panel.value) panel.value.open = false
}
function back() {
    close()
    const trigger = props.secondary ? panel.value?.querySelector('summary') : document.getElementById('tarea-registro')
    trigger?.focus()
}
function toggle(event: Event) {
    if (!panel.value?.open) return
    event.preventDefault()
    back()
}
defineExpose({ close })
</script>

<template>
    <details ref="panel" name="editar-registro" class="group/editor scroll-mt-4" :class="{ 'hidden open:block': !secondary }"
        @keydown.esc.stop.prevent="back">
        <summary class="font-semibold text-brand" @click="toggle">
            {{ title }}<span v-if="!secondary" class="ml-2 text-xs">Cerrar formulario</span>
        </summary>
        <slot />
    </details>
</template>
