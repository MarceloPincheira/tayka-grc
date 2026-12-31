<script setup lang="ts">
import {computed, nextTick, onMounted, ref, useId} from 'vue'
import {Maximize, Minimize, X} from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
const dialog=ref<HTMLDialogElement>()
const body = ref<HTMLElement>()
const maximized = ref(false)
const sizeAction = computed(() => maximized.value ? 'Restaurar' : 'Maximizar')
const id=useId()
const props=defineProps<{title:string; wide?:boolean; reading?:boolean; panel?:boolean; dirty?:boolean; cancelMessage?:string}>()
const size = computed(() => {
    if (maximized.value) return 'm-0 h-dvh max-h-dvh w-full max-w-full overflow-clip rounded-none'
    if (props.panel) return 'my-0 mr-0 ml-auto h-dvh max-h-dvh w-full max-w-full sm:w-[min(94vw,46rem)] sm:rounded-l-panel'
    if (props.reading) return 'm-auto rounded-panel w-[min(96vw,60rem)] has-[[data-paper-orientation=landscape]]:w-[min(96vw,80rem)]'
    return ['m-auto rounded-panel', props.wide ? 'w-[min(96vw,76rem)]' : 'w-[min(95vw,48rem)]']
})
async function toggleSize() {
    maximized.value = !maximized.value
    if (!maximized.value || props.dirty) return

    await nextTick()
    const content = body.value
    if (!content || content.querySelector('details[open]')) return
    // Acercar la hoja solo si todavía se ven las acciones que la preceden.
    const preview = content.querySelector('[data-document-preview]')
    if (preview && preview.getBoundingClientRect().top > content.getBoundingClientRect().top) {
        preview.scrollIntoView({ block: 'start' })
    }
}
function close(explicit = false){
    if (dialog.value?.querySelector('form[inert], button[aria-busy="true"]')) return
    if ((explicit || props.dirty) && !window.confirm(props.cancelMessage ?? 'Hay cambios sin guardar. ¿Quieres descartarlos y cerrar?')) return
    dialog.value?.close()
}
function editorEscape(event: KeyboardEvent) {
    // El editor de texto intercepta Escape antes del evento cancel del diálogo.
    if (props.reading && event.defaultPrevented && !event.isComposing
        && event.target instanceof HTMLElement && event.target.isContentEditable) close()
}
const cancel = () => close(true)
defineEmits<{close:[]}>()
onMounted(()=>dialog.value?.showModal())
</script>

<template>
    <dialog ref="dialog" :aria-labelledby="id" :class="size"
        class="ds-dialog bg-white text-ink shadow-xl backdrop:bg-slate-950/40"
        @keydown.esc="editorEscape" @cancel.prevent="close()" @close="$emit('close')">
        <header class="ds-dialog-header" :class="{ 'gap-1': reading, 'border-b border-line px-3 py-2 sm:px-5': maximized }">
            <h2 :id class="font-display font-bold" :class="maximized ? 'text-base leading-tight' : 'text-xl'">{{title}}</h2>
            <TButton v-if="reading" variant="ghost" class="ml-auto size-10 p-0" :aria-label="sizeAction" :title="sizeAction" @click="toggleSize">
                <template #icon><Minimize v-if="maximized"/><Maximize v-else/></template>
            </TButton>
            <TButton variant="ghost" :class="{ 'size-10 p-0': reading }" aria-label="Cerrar" @click="close()"><template #icon><X/></template></TButton>
        </header>
        <div v-if="$slots.header" class="max-h-[30dvh] shrink-0 overflow-y-auto overscroll-contain">
            <slot name="header" :cancel/>
        </div>
        <div ref="body" :class="{ 'grow max-sm:overflow-x-hidden': panel,
            'flex-1 px-2 sm:px-5 [container-type:size] [--reader-height:100cqh] [&_[data-document-preview]]:overscroll-auto': maximized }"
            class="ds-dialog-body has-[.sticky]:scroll-pb-24 has-[.sticky]:pb-0" tabindex="0" role="region" :aria-labelledby="id">
            <slot :cancel/>
        </div>
    </dialog>
</template>
