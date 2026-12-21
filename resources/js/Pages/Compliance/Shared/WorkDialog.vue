<script setup lang="ts">
import {onMounted, ref, useId} from 'vue'
import {X} from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
const dialog=ref<HTMLDialogElement>()
const id=useId()
const props=defineProps<{title:string; wide?:boolean; panel?:boolean; dirty?:boolean}>()
function close(){
    if (dialog.value?.querySelector('form[inert], button[aria-busy="true"]')) return
    if(!props.dirty || window.confirm('Hay cambios sin guardar. ¿Quieres descartarlos y cerrar?')) dialog.value?.close()
}
defineEmits<{close:[]}>()
onMounted(()=>dialog.value?.showModal())
</script>

<template>
    <dialog ref="dialog" :aria-labelledby="id"
        :class="panel
            ? 'my-0 mr-0 ml-auto h-dvh max-h-dvh w-full max-w-full sm:w-[min(94vw,46rem)] sm:rounded-l-panel'
            : ['m-auto rounded-panel',wide?'w-[min(96vw,76rem)]':'w-[min(95vw,48rem)]']" @cancel.prevent="close" class="ds-dialog bg-white text-ink shadow-xl backdrop:bg-slate-950/40" @close="$emit('close')">
        <header class="ds-dialog-header">
            <h2 :id class="font-display text-xl font-bold">{{title}}</h2>
            <TButton variant="ghost" aria-label="Cerrar" @click="close"><template #icon><X/></template></TButton>
        </header>
        <div v-if="$slots.header" class="max-h-[30dvh] shrink-0 overflow-y-auto overscroll-contain">
            <slot name="header"/>
        </div>
        <div :class="{ 'grow': panel }" class="ds-dialog-body has-[.sticky]:scroll-pb-24 has-[.sticky]:pb-0" tabindex="0" role="region" :aria-labelledby="id">
            <slot/>
        </div>
    </dialog>
</template>
