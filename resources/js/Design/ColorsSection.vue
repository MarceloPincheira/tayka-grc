<script setup lang="ts">
import { computed, reactive } from 'vue'
import { ArrowLeftRight, Check, ChevronDown, Copy } from 'lucide-vue-next'
import TStatus from './TStatus.vue'
import { textContrast } from './contrast'
import { guideColors as colors } from './tokens'
import { useCopy } from './useCopy'

const { copy, copied, failed } = useCopy()
const brand = {
    title: 'Marca y acentos',
    items: [
        { key: 'ink', name: 'Tinta', usage: 'Títulos y datos' },
        { key: 'brand', name: 'Verde Tayka GRC', usage: 'Acciones y enlaces' },
        { key: 'mint', name: 'Menta', usage: 'Avance destacado', accent: true },
        { key: 'sun', name: 'Sol', usage: 'Hitos', accent: true },
        { key: 'coral', name: 'Coral', usage: 'Gráficos', accent: true },
    ],
}
const groups = [
    {
        title: 'Neutros e interacción',
        description: 'Combina los neutros para separar el contenido. El botón principal cambia de tono al pasar el cursor y al pulsarlo.',
        layout: '@xl:grid-cols-3',
        items: [
            { key: 'muted', name: 'Texto secundario' },
            { key: 'line', name: 'Separadores' },
            { key: 'brand-hover', name: 'Al pasar el cursor' },
            { key: 'soft', name: 'Fondo de página' },
            { key: 'white', name: 'Fondo de paneles' },
            { key: 'brand-active', name: 'Al pulsar' },
        ],
    },
    {
        title: 'Estados',
        description: 'Usa cada color sobre su fondo y acompáñalo con un icono y una palabra que expliquen el estado.',
        layout: '@3xl:grid-cols-4',
        items: [
            { key: 'success', name: 'Aprobada' },
            { key: 'warning', name: 'Por vencer' },
            { key: 'danger', name: 'Vencida' },
            { key: 'info', name: 'En revisión' },
        ].flatMap(item => [item, { key: item.key + '-soft', name: 'Fondo · ' + item.name }]),
    },
]
const fields = [
    { key: 'text', label: 'Color del texto' },
    { key: 'background', label: 'Color de fondo' },
] as const
const pair = reactive({ text: 'brand', background: 'white' })
const contrast = computed(() => textContrast(colors[pair.text], colors[pair.background]))
const checks = computed(() => [
    { label: 'Texto normal', min: '4,5:1', passes: contrast.value.normal },
    { label: 'Texto grande', min: '3:1', passes: contrast.value.large },
])

function swapColors() {
    [pair.text, pair.background] = [pair.background, pair.text]
}
</script>

<template>
    <div class="grid min-w-0 gap-5">
        <p role="status" class="sr-only">{{ copied && 'Se copió ' + copied }}</p>
        <p role="alert" class="sr-only">{{ failed && 'No se pudo copiar ' + failed }}</p>

        <section class="ds-panel @container">
            <h2 class="ds-title">{{ brand.title }}</h2>
            <p class="ds-description">Selecciona una muestra para copiar su valor hexadecimal.</p>
            <ul class="mt-5 grid grid-cols-6 gap-x-2 gap-y-4 @xs:gap-x-3 @xl:grid-cols-5 @3xl:gap-4">
                <li v-for="color in brand.items" :key="color.key" class="@xl:col-span-1"
                    :class="color.accent ? 'col-span-2' : 'col-span-3'">
                    <button type="button" :aria-label="'Copiar ' + colors[color.key] + ', ' + color.name"
                            class="group block w-full rounded-xl text-left" @click="copy(colors[color.key])">
                        <span class="mb-3 flex h-20 items-end rounded-xl p-3 font-mono text-xs font-medium @xl:h-24"
                              :style="{ backgroundColor: colors[color.key] }"
                              :class="color.accent ? 'text-inverse' : 'text-on-brand'">
                            {{ color.key }}
                        </span>
                        <span class="block font-semibold group-hover:text-brand">{{ color.name }}</span>
                        <span class="mt-1 flex items-center gap-1 text-xs text-muted">
                            <template v-if="copied === colors[color.key]">
                                <Check aria-hidden="true" :size="14" class="text-brand" /> Copiado
                            </template>
                            <span v-else-if="failed === colors[color.key]" class="text-danger">Error al copiar</span>
                            <template v-else>
                                <code>{{ colors[color.key] }}</code>
                                <Copy :size="13" class="hidden group-hover:text-brand @xs:block" aria-hidden="true" />
                            </template>
                        </span>
                    </button>
                    <p class="mt-1 text-xs leading-5 text-muted">{{ color.usage }}</p>
                </li>
            </ul>
        </section>

        <section class="ds-panel @container" aria-labelledby="contrast-title">
            <h2 id="contrast-title" class="ds-title">Contraste de texto</h2>
            <div class="mt-4 grid items-end gap-3 @md:grid-cols-[1fr_auto_1fr]">
                <template v-for="field in fields" :key="field.key">
                    <label class="grid min-w-0 gap-1.5">
                        <span class="ds-label">{{ field.label }}</span>
                        <span class="relative flex min-w-0 items-center">
                            <span class="pointer-events-none absolute left-3 size-5 rounded-md border border-ink/10"
                                  :style="{ backgroundColor: colors[pair[field.key]] }"></span>
                            <select v-model="pair[field.key]" class="ds-input w-full min-w-0 cursor-pointer appearance-none truncate pr-9 pl-10">
                                <optgroup v-for="group in [brand, ...groups]" :key="group.title" :label="group.title">
                                    <option v-for="item in group.items" :key="item.key" :value="item.key">{{ item.name }} · {{ colors[item.key] }}</option>
                                </optgroup>
                            </select>
                            <ChevronDown class="pointer-events-none absolute right-3 text-muted" :size="16" aria-hidden="true" />
                        </span>
                    </label>
                    <button v-if="field.key === 'text'" type="button" title="Intercambiar colores" aria-label="Intercambiar colores"
                            class="grid size-11 place-items-center justify-self-center rounded-lg border border-line text-brand hover:bg-soft"
                            @click="swapColors">
                        <ArrowLeftRight :size="17" class="rotate-90 @md:rotate-0" aria-hidden="true" />
                    </button>
                </template>
            </div>
            <div class="mt-5 grid gap-5 @2xl:grid-cols-2 @2xl:gap-8">
                <div class="grid min-h-32 content-center gap-1 rounded-xl border border-ink/10 p-5 text-center"
                     :style="{ color: colors[pair.text], backgroundColor: colors[pair.background] }" aria-hidden="true">
                    <p class="font-display text-2xl font-bold tracking-tight">Gestión de accesos</p>
                    <p class="text-sm">Hay dos evidencias por revisar.</p>
                </div>
                <div class="grid content-center gap-2" role="status" aria-atomic="true">
                    <div class="flex items-center justify-between gap-2 border-b border-line pb-2">
                        <span class="ds-label">Contraste WCAG AA</span>
                        <strong class="font-display text-2xl font-extrabold tabular-nums">{{ contrast.ratio.toFixed(2).replace('.', ',') }}:1</strong>
                    </div>
                    <div v-for="check in checks" :key="check.label" class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-[13px]">{{ check.label }} <span class="text-muted">· {{ check.min }}</span></span>
                        <TStatus :tone="check.passes ? 'success' : 'danger'">{{ check.passes ? 'Cumple' : 'No cumple' }}</TStatus>
                    </div>
                </div>
            </div>
            <p class="mt-4 text-xs leading-5 text-muted">El texto grande empieza en 24 px con peso normal o en 18,67 px en negrita.</p>
        </section>

        <section v-for="group in groups" :key="group.title" class="ds-panel @container">
            <h2 class="ds-title">{{ group.title }}</h2>
            <p class="ds-description">{{ group.description }}</p>
            <ul class="mt-5 grid gap-x-4 gap-y-5 @sm:grid-cols-2" :class="group.layout">
                <li v-for="color in group.items" :key="color.key">
                    <button type="button" class="group flex w-full items-center gap-3 rounded-lg text-left"
                            :aria-label="'Copiar ' + colors[color.key] + ', ' + color.name" :title="'--color-' + color.key"
                            @click="copy(colors[color.key])">
                        <span class="size-11 shrink-0 rounded-lg border border-ink/10" :style="{ backgroundColor: colors[color.key] }"></span>
                        <span class="grid gap-1">
                            <span class="text-[13px] font-semibold group-hover:text-brand">{{ color.name }}</span>
                            <span class="flex items-center gap-1.5 text-xs text-muted">
                                <template v-if="copied === colors[color.key]">
                                    <Check aria-hidden="true" :size="14" class="text-brand" /> Copiado
                                </template>
                                <span v-else-if="failed === colors[color.key]" class="text-danger">Error al copiar</span>
                                <template v-else>
                                    <code>{{ colors[color.key] }}</code>
                                    <Copy :size="13" class="group-hover:text-brand" aria-hidden="true" />
                                </template>
                            </span>
                        </span>
                    </button>
                </li>
            </ul>
        </section>
    </div>
</template>
