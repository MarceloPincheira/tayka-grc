<script setup lang="ts">
import { Monitor, Moon, Sun, X } from 'lucide-vue-next'
import { nextTick, onBeforeUnmount, ref, useId } from 'vue'
import { useAppearance } from '../useAppearance'
import AppearanceOptions from './AppearanceOptions.vue'

const { preference, error, source } = useAppearance()
const icons = { light: Sun, dark: Moon, system: Monitor }
const root = ref<HTMLElement>()
const trigger = ref<HTMLButtonElement>()
const id = useId()
const open = ref(false)

function outside(event: Event) {
    if (event.target instanceof Node && !root.value?.contains(event.target)) close()
}

function close(restore = false) {
    if (!open.value) return
    open.value = false
    if (source.value === 'menu') error.value = ''
    document.removeEventListener('pointerdown', outside)
    document.removeEventListener('focusin', outside)
    if (restore) trigger.value?.focus({ preventScroll: true })
}

async function toggle() {
    if (open.value) return close(true)
    open.value = true
    document.addEventListener('pointerdown', outside)
    document.addEventListener('focusin', outside)
    await nextTick()
    root.value?.querySelector<HTMLElement>('[aria-checked="true"]')?.focus({ preventScroll: true })
}
onBeforeUnmount(() => close())
</script>

<template>
    <div ref="root" class="relative shrink-0" @keydown.esc.stop.prevent="close(true)">
        <button ref="trigger" type="button" aria-label="Apariencia" title="Apariencia" :aria-expanded="open"
            :aria-controls="open ? id : undefined" @click="toggle"
            class="grid size-11 place-items-center rounded-lg text-ink hover:bg-soft aria-expanded:bg-selected aria-expanded:text-brand">
            <component :is="icons[preference]" :size="20" aria-hidden="true" />
        </button>
        <div v-if="open" :id class="fixed inset-x-3 top-16 z-40 max-h-[calc(100dvh-5rem)] overflow-auto rounded-panel border border-line bg-white p-3 shadow-xl sm:absolute sm:inset-x-auto sm:top-full sm:right-0 sm:mt-2 sm:w-64">
            <p class="px-3 pt-1 pb-3 font-display font-bold">Apariencia</p>
            <AppearanceOptions compact @selected="close(true)" />
        </div>
        <div v-else-if="error && source === 'menu'" class="fixed inset-x-3 top-16 z-40 flex items-center gap-2 rounded-panel border border-danger bg-danger-soft p-3 text-sm text-danger shadow-xl sm:left-auto sm:right-6 sm:w-80">
            <span role="alert">{{ error }}</span>
            <button type="button" class="grid size-11 shrink-0 place-items-center rounded-lg" aria-label="Cerrar aviso de apariencia" @click="error = ''">
                <X :size="18" aria-hidden="true" />
            </button>
        </div>
    </div>
</template>
