<script setup lang="ts">
import { nextTick, ref } from 'vue'
import { Pencil } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import WorkDialog from '../../Compliance/Shared/WorkDialog.vue'

defineProps<{ title: string; primary?: boolean }>()
const emit = defineEmits<{ open: [] }>()
const opened = ref(false)
const dirty = ref(false)
let trigger: HTMLElement | null

function open(event: MouseEvent) {
    trigger = event.currentTarget as HTMLElement
    dirty.value = false
    emit('open')
    opened.value = true
}
async function close() {
    opened.value = false
    await nextTick()
    trigger?.focus({ preventScroll: true })
}
</script>

<template>
    <TButton :variant="primary ? 'primary' : 'secondary'" class="justify-self-start" aria-haspopup="dialog" @click="open">
        <template #icon><Pencil /></template>{{ title }}
    </TButton>
    <WorkDialog v-if="opened" :title :dirty @input="dirty = true" @close="close">
        <slot :saved="close" />
    </WorkDialog>
</template>
