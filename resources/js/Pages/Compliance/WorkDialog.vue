<script setup lang="ts">
import {onMounted, ref, useId} from 'vue'
import {X} from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
const dialog=ref<HTMLDialogElement>()
const id=useId()
const props=defineProps<{title:string; wide?:boolean; dirty?:boolean}>()
function close(){
    if (dialog.value?.querySelector('form[inert], button[aria-busy="true"]')) return
    if(!props.dirty || window.confirm('Hay cambios sin guardar. ¿Quieres descartarlos y cerrar?')) dialog.value?.close()
}
defineEmits<{close:[]}>()
onMounted(()=>dialog.value?.showModal())
</script>

<template>
    <dialog ref="dialog" :aria-labelledby="id" :class="wide?'w-[min(96vw,76rem)]':'w-[min(95vw,48rem)]'" @cancel.prevent="close" class="ds-dialog m-auto rounded-panel bg-white text-ink shadow-xl backdrop:bg-slate-950/40" @close="$emit('close')">
        <header class="ds-dialog-header">
            <h2 :id class="font-display text-xl font-bold">{{title}}</h2>
            <TButton variant="ghost" aria-label="Cerrar" @click="close"><template #icon><X/></template></TButton>
        </header>
        <div class="ds-dialog-body has-[.sticky]:scroll-pb-24" tabindex="0" role="region" :aria-labelledby="id">
            <slot/>
        </div>
    </dialog>
</template>
