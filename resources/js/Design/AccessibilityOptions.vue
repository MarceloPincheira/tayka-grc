<script setup lang="ts">
import { Contrast, Type, PauseCircle } from 'lucide-vue-next'
import { accessibility, storageWarning, updateAccessibility } from './accessibility'

const settings = [
    { key: 'contrast', label: 'Mayor contraste', icon: Contrast },
    { key: 'text', label: 'Texto ampliado', icon: Type },
    { key: 'motion', label: 'Reducir movimiento', icon: PauseCircle },
] as const
</script>

<template>
    <fieldset class="grid min-w-0 gap-1" aria-label="Accesibilidad">
        <legend class="sr-only">Accesibilidad</legend>
        <label v-for="item in settings" :key="item.key"
            class="flex min-h-11 cursor-pointer items-center gap-2.5 rounded-lg px-2 py-2 font-medium hover:bg-soft has-checked:bg-selected">
            <component :is="item.icon" :size="18" aria-hidden="true" class="shrink-0" />
            {{ item.label }}
            <input type="checkbox" class="ml-auto size-5 shrink-0 cursor-pointer accent-brand"
                :checked="accessibility[item.key]" @change="updateAccessibility({ [item.key]: ($event.target as HTMLInputElement).checked })" />
        </label>
        <p role="status" class="mt-1 px-2 text-xs leading-5 text-muted">
            {{ storageWarning ? 'Tu navegador impide guardar los ajustes. Solo se aplican en esta página.' : 'Estos ajustes se guardan en este navegador.' }}
        </p>
        <button type="button" class="min-h-11 justify-self-start rounded-lg px-2 text-sm font-semibold text-brand underline underline-offset-4 hover:bg-soft"
            @click="updateAccessibility()">Restablecer ajustes</button>
    </fieldset>
</template>
