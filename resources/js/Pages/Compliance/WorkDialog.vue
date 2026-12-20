<script setup lang="ts">
import {onMounted, ref, useId} from 'vue'
import {X} from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
const dialog=ref<HTMLDialogElement>()
const id=useId()
defineProps<{title:string}>()
defineEmits<{close:[]}>()
onMounted(()=>dialog.value?.showModal())
</script>

<template>
    <dialog ref="dialog" :aria-labelledby="id" class="ds-dialog m-auto w-[min(95vw,48rem)] rounded-panel bg-white text-ink shadow-xl backdrop:bg-slate-950/40" @close="$emit('close')">
        <header class="ds-dialog-header">
            <h2 :id class="font-display text-xl font-bold">{{title}}</h2>
            <TButton variant="ghost" aria-label="Cerrar" @click="dialog?.close()"><template #icon><X/></template></TButton>
        </header>
        <div class="ds-dialog-body" tabindex="0" role="region" :aria-labelledby="id">
            <slot/>
        </div>
    </dialog>
</template>
