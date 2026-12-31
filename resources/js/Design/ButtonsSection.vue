<script setup lang="ts">
import { computed, onUnmounted, ref } from 'vue'
import { Check, Download, Eye, Plus, Trash2 } from 'lucide-vue-next'
import TButton from './TButton.vue'
import TCode from './TCode.vue'

const actions = [
    { variant: 'primary', label: 'Primario', text: 'Crear control', icon: Plus, name: 'Plus' },
    { variant: 'secondary', label: 'Secundario', text: 'Exportar', icon: Download, name: 'Download' },
    { variant: 'ghost', label: 'Discreto', text: 'Ver detalle', icon: Eye, name: 'Eye' },
    { variant: 'danger', label: 'Destructivo', text: 'Eliminar', icon: Trash2, name: 'Trash2' },
] as const

const sizes = { sm: 'Pequeño', md: 'Mediano', lg: 'Grande' }
const states = { default: 'Activo', loading: 'En carga', disabled: 'Desactivado' }
const selected = ref(0)
const action = computed(() => actions[selected.value])
const size = ref<keyof typeof sizes>('md')
const state = ref<keyof typeof states>('default')
const showIcon = ref(true)
const busy = ref(false)
const complete = ref(false)
let timer: ReturnType<typeof setTimeout>

function resetPreview() {
    clearTimeout(timer)
    busy.value = false
    complete.value = false
}

function simulate() {
    complete.value = false
    busy.value = true
    timer = setTimeout(() => {
        busy.value = false
        complete.value = true
    }, 1000)
}

onUnmounted(resetPreview)

const code = computed(() => {
    const { variant, name, text } = action.value
    const attribute = state.value === 'default' ? '' : ' ' + state.value
    const icon = showIcon.value ? `\n    <template #icon><${name} /></template>` : ''
    return `<TButton variant="${variant}" size="${size.value}"${attribute}>${icon}
    ${text}
</TButton>`
})
</script>

<template>
    <div class="grid min-w-0 gap-5">
        <section class="ds-panel">
            <h2 class="ds-title">Variantes</h2>
            <p class="ds-description">Elige una acción para probarla en la vista previa.</p>
            <div class="mt-5 grid gap-3 min-[380px]:grid-cols-2 xl:grid-cols-4">
                <div
                    v-for="(item, index) in actions" :key="item.variant"
                    class="grid justify-items-center gap-3 rounded-xl border px-1 py-5"
                    :class="selected === index ? 'border-brand bg-teal-50/50' : 'border-line bg-soft'"
                >
                    <TButton
                        :variant="item.variant"
                        :aria-pressed="selected === index"
                        class="max-sm:px-2"
                        @click="selected = index; resetPreview()"
                    >
                        <template #icon><component :is="item.icon" /></template>
                        {{ item.text }}
                    </TButton>
                    <span class="ds-label">{{ item.label }}</span>
                </div>
            </div>
        </section>

        <section class="ds-panel min-w-0">
            <h2 class="ds-title">Vista previa</h2>
            <p class="ds-description">Prueba el botón activo para simular una operación. Los datos se mantienen intactos.</p>
            <div class="my-5 grid gap-5 lg:grid-cols-2">
                <fieldset class="min-w-0">
                    <legend class="ds-label mb-2">Tamaño</legend>
                    <div class="flex flex-wrap gap-1 rounded-lg bg-track p-1">
                        <label v-for="(label, key) in sizes" :key="key" class="grow cursor-pointer">
                            <input v-model="size" type="radio" name="button-size" :value="key" class="peer sr-only" @change="resetPreview" />
                            <span class="block rounded-md px-2 py-2 text-center text-[13px] font-medium text-slate-600 peer-checked:bg-white peer-checked:text-brand peer-checked:shadow-sm peer-focus-visible:outline-2 peer-focus-visible:outline-teal-700">{{ label }}</span>
                        </label>
                    </div>
                </fieldset>
                <fieldset class="min-w-0">
                    <legend class="ds-label mb-2">Estado</legend>
                    <div class="flex flex-wrap gap-1 rounded-lg bg-track p-1">
                        <label v-for="(label, key) in states" :key="key" class="grow cursor-pointer">
                            <input v-model="state" type="radio" name="button-state" :value="key" class="peer sr-only" @change="resetPreview" />
                            <span class="block rounded-md px-2 py-2 text-center text-[13px] font-medium text-slate-600 peer-checked:bg-white peer-checked:text-brand peer-checked:shadow-sm peer-focus-visible:outline-2 peer-focus-visible:outline-teal-700">{{ label }}</span>
                        </label>
                    </div>
                </fieldset>
            </div>
            <label class="mb-2 flex min-h-12 w-fit cursor-pointer items-center gap-2 text-sm font-medium">
                <input v-model="showIcon" type="checkbox" class="size-4 accent-brand" @change="resetPreview">
                Mostrar icono
            </label>
            <div class="mb-4 grid min-h-36 place-items-center rounded-xl border border-line bg-soft" role="group" aria-label="Botón de prueba">
                <div class="grid justify-items-center gap-2 pt-6">
                    <TButton
                        :variant="action.variant" :size="size"
                        :loading="busy || state === 'loading'" :disabled="state === 'disabled'"
                        @click="simulate"
                    >
                        <template v-if="showIcon" #icon><component :is="action.icon" /></template>
                        {{ action.text }}
                    </TButton>
                    <p role="status" class="flex min-h-5 items-center gap-1.5 text-xs font-medium text-brand">
                        <template v-if="complete"><Check :size="15" aria-hidden="true" /> Simulación completada</template>
                        <template v-else-if="busy || state === 'loading'">Procesando…</template>
                    </p>
                </div>
            </div>
            <TCode :code="code" />
        </section>
    </div>
</template>
