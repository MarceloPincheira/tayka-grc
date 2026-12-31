<script setup lang="ts">
import { X } from 'lucide-vue-next'

const props = defineProps<{ inputId: string; label: string }>()
const text = defineModel<string>({ required: true })

function clear() {
    text.value = ''
    document.getElementById(props.inputId)?.focus({ preventScroll: true })
}
</script>

<template>
    <button v-if="text" type="button" :aria-label="label" :aria-controls="inputId"
        class="ds-touch-target grid size-11 shrink-0 place-items-center rounded-lg text-muted hover:text-brand focus-visible:-outline-offset-4 disabled:hidden"
        @mousedown.prevent @click="clear">
        <X :size="17" aria-hidden="true" />
    </button>
</template>
