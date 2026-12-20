<script setup lang="ts">
import { ref } from 'vue'
import { RotateCcw } from 'lucide-vue-next'
import TButton from './TButton.vue'
import TField from './TField.vue'
import { tokens } from './tokens'

const preview = ref('')
const tabular = ref(true)
const type = tokens.typography

const headings = [
    { label: 'Página', sample: 'Matriz de riesgos', ...type.page },
    { label: 'Sección', sample: 'Plan de tratamiento', ...type.section },
    { label: 'Panel', sample: 'Controles aplicables', ...type.panel },
    { label: 'Subtítulo', sample: 'Evidencias recibidas', ...type.subtitle },
]
const body = [
    { label: 'Cuerpo', sample: 'La revisión incluye las cinco filiales del grupo.', ...type.body },
    { label: 'Etiqueta', sample: 'Responsable del control', ...type.label },
    { label: 'Ayuda', sample: 'Indica la fecha de la última revisión.', ...type.help },
]
const scale = [
    ...headings.map(row => ({ ...row, family: type.display, style: 'font-display tracking-tight' })),
    ...body.map(row => ({ ...row, family: type.sans, style: 'font-sans' })),
]
</script>

<template>
    <div class="grid min-w-0 gap-5">
        <section class="ds-panel @container">
            <h2 class="ds-title">Familias tipográficas</h2>
            <div class="mt-4 grid gap-3 @2xl:grid-cols-2">
                <div class="flex items-center gap-4 rounded-xl bg-teal-50/70 p-4 @md:gap-5">
                    <span class="font-display text-6xl font-extrabold tracking-tight text-brand" aria-hidden="true">Aa</span>
                    <div>
                        <h3 class="text-xl font-bold">{{ type.display }}</h3>
                        <p class="text-[13px] leading-5 text-muted">Títulos y subtítulos</p>
                        <code class="mt-1 block text-xs text-brand">font-display</code>
                    </div>
                </div>
                <div class="flex items-center gap-4 rounded-xl bg-soft p-4 @md:gap-5">
                    <span class="font-sans text-6xl text-ink" aria-hidden="true">Aa</span>
                    <div>
                        <h3 class="font-sans text-xl font-semibold">{{ type.sans }}</h3>
                        <p class="text-[13px] leading-5 text-muted">Textos, campos y cifras</p>
                        <code class="mt-1 block text-xs text-muted">font-sans</code>
                    </div>
                </div>
            </div>
        </section>

        <section class="ds-panel @container min-w-0" aria-labelledby="type-scale">
            <h2 id="type-scale" class="ds-title">Escala tipográfica</h2>
            <p class="ds-description">Compara el tamaño y el interlineado en píxeles. El último valor indica el peso de la fuente.</p>
            <div class="my-5 flex flex-wrap items-end gap-2">
                <div class="min-w-0 grow basis-56">
                    <TField v-model="preview" label="Texto de prueba" placeholder="Escribe para comparar los estilos"
                            maxlength="100" autocomplete="off" />
                </div>
                <TButton variant="secondary" class="min-h-11" :disabled="!preview" @click="preview = ''">
                    <template #icon><RotateCcw /></template>Restablecer
                </TButton>
            </div>
            <dl class="divide-y divide-line border-t border-line">
                <div v-for="row in scale" :key="row.label"
                     class="grid min-w-0 items-center gap-2 py-4 last:pb-0 @xl:grid-cols-[8.5rem_1fr_auto] @xl:gap-4">
                    <dt class="flex items-baseline gap-1 text-[13px] font-semibold">
                        {{ row.label }}
                        <span class="text-xs font-normal text-muted">· {{ row.family }}</span>
                    </dt>
                    <dd class="min-w-0 wrap-anywhere text-ink" :class="row.style"
                        :style="{ fontSize: row.size / 16 + 'rem', lineHeight: row.lineHeight / 16 + 'rem', fontWeight: row.weight }">
                        {{ preview.trim() || row.sample }}
                    </dd>
                    <dd class="text-xs text-muted tabular-nums">{{ row.size }} / {{ row.lineHeight }} px · {{ row.weight }}</dd>
                </div>
            </dl>
        </section>

        <section class="ds-panel @container" aria-labelledby="tabular-title">
            <div class="grid items-center gap-5 @2xl:grid-cols-2 @2xl:gap-8">
                <div>
                    <h2 id="tabular-title" class="ds-title">Cifras tabulares</h2>
                    <p class="ds-description">En tablas y porcentajes, usa <code>tabular-nums</code> para que cada dígito ocupe el mismo ancho.</p>
                    <p class="mt-3 text-xs text-muted tabular-nums">
                        {{ type.sans }} · {{ type.number.size }} / {{ type.number.lineHeight }} px · {{ type.number.weight }}
                    </p>
                    <label class="mt-3 inline-flex min-h-10 cursor-pointer items-center gap-2 font-medium">
                        <input v-model="tabular" type="checkbox" class="size-4 accent-brand" />
                        Alinear los dígitos
                    </label>
                </div>
                <table class="w-full text-right text-sm" aria-label="Ejemplo de cifras por filial">
                    <thead class="bg-soft text-xs text-muted">
                        <tr>
                            <th scope="col" class="rounded-l-lg p-2 text-left">Filial</th>
                            <th scope="col" class="p-2">Activos</th>
                            <th scope="col" class="rounded-r-lg p-2">Cuentas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line font-semibold" :class="tabular ? 'tabular-nums' : 'proportional-nums'">
                        <tr><th scope="row" class="p-2 text-left font-normal">Perú</th><td class="p-2">111</td><td class="p-2">184</td></tr>
                        <tr><th scope="row" class="p-2 text-left font-normal">Chile</th><td class="p-2">888</td><td class="p-2">611</td></tr>
                        <tr><th scope="row" class="p-2 text-left font-normal">México</th><td class="p-2">174</td><td class="p-2">283</td></tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>
