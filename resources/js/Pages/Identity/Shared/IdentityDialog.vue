<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, useId, watch } from 'vue'
import { X } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'

const props = defineProps<{
    title: string, submit: string, busy: boolean, disabled?: boolean, danger?: boolean,
    errors: Record<string, string>,
}>()
defineEmits<{ close: [], save: [] }>()
const dialog = ref<HTMLDialogElement>()
const titleId = useId()
onMounted(() => {
    dialog.value?.showModal()
    dialog.value?.querySelector<HTMLElement>(props.danger ? 'footer button' : 'input:enabled, select:enabled')?.focus()
})
onBeforeUnmount(() => dialog.value?.close())
watch(() => props.busy, busy => {
    if (!busy && Object.keys(props.errors).length) dialog.value?.querySelector<HTMLElement>('[role=alert]')?.focus()
}, { flush: 'post' })
</script>

<template>
    <dialog ref="dialog" :aria-labelledby="titleId"
        class="ds-dialog m-auto w-[min(94vw,40rem)] rounded-panel bg-white text-ink shadow-xl backdrop:bg-slate-950/40"
        @cancel="busy && $event.preventDefault()" @close="$emit('close')">
        <header class="ds-dialog-header">
            <h2 :id="titleId" class="ds-title">{{ title }}</h2>
            <TButton variant="ghost" aria-label="Cerrar" :disabled="busy" @click="dialog?.close()">
                <template #icon><X /></template>
            </TButton>
        </header>
        <form class="flex min-h-0 flex-col wrap-anywhere" @submit.prevent="!busy && !disabled && $emit('save')">
            <div class="ds-dialog-body grid grid-cols-1 gap-4 pb-4 sm:pb-4">
                <slot />
                <p v-if="Object.keys(errors).length" tabindex="-1" role="alert" class="text-danger">{{ Object.values(errors).join(' ') }}</p>
            </div>
            <footer class="flex shrink-0 flex-wrap justify-end gap-2 border-t border-line px-5 py-4 sm:px-7">
                <TButton variant="secondary" :disabled="busy" @click="dialog?.close()">Cancelar</TButton>
                <TButton type="submit" :variant="danger ? 'danger' : 'primary'" :loading="busy" :disabled>{{ submit }}</TButton>
            </footer>
        </form>
    </dialog>
</template>
