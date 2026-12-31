<script setup lang="ts">
import { Check, Monitor, Moon, Sun } from 'lucide-vue-next'
import { ref } from 'vue'
import { useAppearance } from '../useAppearance'
import AccessibilityOptions from './AccessibilityOptions.vue'
import type { Preference } from '../appearance'

const props = defineProps<{ compact?: boolean }>()
const emit = defineEmits<{ selected: [] }>()
const { preference, mode, choose, saving, error, source } = useAppearance()
const group = ref<HTMLElement>()
const options = [
    { key: 'light', name: 'Claro', icon: Sun },
    { key: 'dark', name: 'Oscuro', icon: Moon },
    { key: 'system', name: 'Sistema', icon: Monitor },
] as const

async function select(value: Preference, close = true) {
    if (saving.value) return
    const success = await choose(value, props.compact ? 'menu' : 'profile')
    if (success && close) emit('selected')
}

function move(event: KeyboardEvent, index: number) {
    const target = {
        ArrowUp: index - 1, ArrowLeft: index - 1, ArrowDown: index + 1, ArrowRight: index + 1,
        Home: 0, End: options.length - 1,
    }[event.key]
    if (target === undefined) return
    event.preventDefault()
    if (saving.value) return
    const next = (target + options.length) % options.length
    group.value?.querySelectorAll('button')[next]?.focus()
    void select(options[next].key, false)
}
</script>

<template>
    <div ref="group" role="radiogroup" aria-label="Apariencia" :aria-busy="saving"
        class="grid" :class="compact ? 'gap-1' : 'gap-2 @[24rem]:grid-cols-3'">
        <button v-for="(option, index) in options" :key="option.key" type="button" role="radio"
            :aria-checked="preference === option.key" :tabindex="preference === option.key ? 0 : -1"
            :aria-disabled="saving" :aria-label="option.name"
            class="flex min-h-11 items-center rounded-lg text-left font-medium hover:bg-soft aria-checked:bg-selected aria-checked:text-brand-hover motion-safe:transition-colors"
            :class="compact ? 'gap-3 px-3 py-2' : 'gap-2 border border-line px-2.5 py-3 aria-checked:border-brand'"
            @click="select(option.key)" @keydown="move($event, index)">
            <component :is="option.icon" :size="18" aria-hidden="true" />
            <span>{{ option.name }}</span>
            <Check v-if="preference === option.key" class="ml-auto shrink-0" :size="17" aria-hidden="true" />
        </button>
    </div>
    <p v-if="error && source === (compact ? 'menu' : 'profile')" role="alert" class="mt-3 px-1 text-sm text-danger">{{ error }}</p>
    <p v-else class="mt-3 text-xs leading-5 text-muted" :class="{ 'border-t border-line px-2 pt-3': compact }" aria-live="polite">
        <template v-if="saving">Guardando apariencia…</template>
        <template v-else-if="preference === 'system'">Según tu dispositivo · {{ mode === 'dark' ? 'Oscuro' : 'Claro' }}</template>
        <template v-else>Preferencia guardada en tu cuenta.</template>
    </p>
    <div class="mt-3 border-t border-line pt-3">
        <h3 class="mb-1 px-2 font-display font-bold">Accesibilidad</h3>
        <AccessibilityOptions />
    </div>
</template>
