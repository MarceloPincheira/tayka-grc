<script setup lang="ts">
import { ref } from 'vue'
import { FileSpreadsheet, FileText, FolderOpen } from 'lucide-vue-next'
import { tokens } from './tokens'

const selected = ref(16)
const documents = [
    { label: 'Matriz de permisos', icon: FileSpreadsheet },
    { label: 'Acta de revisión', icon: FileText },
    { label: 'Evidencias', icon: FolderOpen },
]

const radii = [
    { value: '6 px', usage: 'Selector', utility: 'rounded-md' },
    { value: '8 px', usage: 'Campo', utility: 'rounded-lg' },
    { value: '12 px', usage: 'Tabla', utility: 'rounded-xl' },
    { value: '14 px', usage: 'Panel', utility: 'rounded-panel' },
    { value: '16 px', usage: 'Diálogo', utility: 'rounded-2xl' },
    { value: 'Pleno', usage: 'Estado', utility: 'rounded-full' },
]

const shadows = [
    { usage: 'Superficie plana', utility: 'shadow-none', layers: [] },
    { usage: 'Opción activa', utility: 'shadow-sm', layers: ['1 / 3 / 0', '1 / 2 / −1'] },
    { usage: 'Menú flotante', utility: 'shadow-md', layers: ['4 / 6 / −1', '2 / 4 / −2'] },
    { usage: 'Diálogo', utility: 'shadow-xl', layers: ['20 / 25 / −5', '8 / 10 / −6'] },
]
</script>

<template>
    <div class="grid min-w-0 gap-5">
        <section class="ds-panel @container">
            <h2 class="ds-title">Escala de 4 px</h2>
            <p class="ds-description">Elige una medida para ver cómo cambia la separación entre los elementos de una lista.</p>
            <div class="mt-5 grid gap-5 @2xl:grid-cols-2 @2xl:gap-8">
                <fieldset class="grid min-w-0 gap-1">
                    <legend class="sr-only">Separación entre elementos</legend>
                    <label v-for="gap in tokens.spacing" :key="gap"
                           class="flex min-h-9 cursor-pointer items-center gap-3 rounded-lg px-3 hover:bg-soft has-checked:bg-teal-50 has-checked:text-brand">
                        <input v-model="selected" type="radio" name="spacing" :value="gap" :aria-label="gap + ' px'" class="size-4 shrink-0 accent-brand" />
                        <span class="w-12 text-[13px] font-semibold tabular-nums">{{ gap }} px</span>
                        <span class="h-3 shrink-0 rounded-xs bg-brand" aria-hidden="true" :style="{ width: gap + 'px' }"></span>
                        <code class="ml-auto text-xs text-muted">gap-{{ gap / 4 }}</code>
                    </label>
                </fieldset>
                <figure class="flex flex-col rounded-xl border border-line bg-soft p-4 @2xl:p-5">
                    <figcaption class="flex flex-wrap items-center justify-between gap-2">
                        <span class="ds-label">Vista previa</span>
                        <span class="text-[13px] font-semibold text-brand tabular-nums" role="status">
                            gap-{{ selected / 4 }} · {{ selected }} px
                        </span>
                    </figcaption>
                    <div class="grid grow items-center py-5">
                        <ul aria-label="Ejemplo de separación" class="grid" :style="{ gap: selected + 'px' }">
                            <li v-for="item in documents" :key="item.label"
                                class="flex min-h-12 items-center gap-3 rounded-lg border border-line bg-white px-4 py-2 font-medium">
                                <component :is="item.icon" :size="18" class="shrink-0 text-brand" aria-hidden="true" />
                                {{ item.label }}
                            </li>
                        </ul>
                    </div>
                    <p class="text-xs leading-5 text-muted">Cada barra de la escala mide el espacio que queda entre dos filas.</p>
                </figure>
            </div>
        </section>

        <section class="ds-panel @container">
            <h2 class="ds-title">Radios de esquina</h2>
            <ul class="mt-5 grid grid-cols-2 gap-x-3 gap-y-5 text-center @sm:grid-cols-3 @3xl:grid-cols-6">
                <li v-for="radius in radii" :key="radius.utility">
                    <div class="mb-3 grid h-20 place-items-center rounded-lg bg-soft">
                        <div class="grid h-11 w-20 place-items-center border border-brand bg-teal-50 text-[13px] font-semibold text-brand"
                             :class="radius.utility">{{ radius.value }}</div>
                    </div>
                    <p class="font-medium">{{ radius.usage }}</p>
                    <code class="text-xs text-muted">{{ radius.utility }}</code>
                </li>
            </ul>
        </section>

        <section class="ds-panel @container">
            <h2 class="ds-title">Sombras</h2>
            <p class="ds-description">Cada línea indica el desplazamiento vertical, el desenfoque y la expansión en píxeles. Ambas capas usan negro al 10 %.</p>
            <ul class="mt-5 grid gap-4 text-center @xs:grid-cols-2 @3xl:grid-cols-4">
                <li v-for="shadow in shadows" :key="shadow.utility">
                    <div class="mb-3 grid h-28 place-items-center rounded-xl bg-soft">
                        <div class="h-14 w-3/5 rounded-lg bg-white" :class="shadow.utility" aria-hidden="true"></div>
                    </div>
                    <p class="font-semibold">{{ shadow.usage }}</p>
                    <code class="text-xs text-brand">{{ shadow.utility }}</code>
                    <div class="mt-2 text-xs leading-5 text-muted tabular-nums">
                        <p v-if="!shadow.layers.length">Sin sombra</p>
                        <p v-for="layer in shadow.layers" :key="layer">{{ layer }} px</p>
                    </div>
                </li>
            </ul>
        </section>
    </div>
</template>
