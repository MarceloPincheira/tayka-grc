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
    <dialog ref="dialog" :aria-labelledby="id" class="m-auto max-h-[92dvh] w-[min(95vw,48rem)] rounded-panel bg-white p-5 text-ink shadow-xl backdrop:bg-slate-950/40 sm:p-7" @close="$emit('close')">
        <header class="mb-6 flex items-center justify-between gap-3">
            <h2 :id class="font-display text-xl font-bold">{{title}}</h2>
            <TButton variant="ghost" aria-label="Cerrar" @click="dialog?.close()"><template #icon><X/></template></TButton>
        </header>
        <slot/>
    </dialog>
</template>
