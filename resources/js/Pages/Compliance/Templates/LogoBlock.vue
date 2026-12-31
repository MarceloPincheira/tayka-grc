<script setup lang="ts">
import { computed, nextTick, ref, useTemplateRef, watch } from 'vue'
import { AlignCenter, AlignLeft, AlignRight, Check, MoveHorizontal, RotateCcw } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import { logoAlignment, positionLogo, restoreLogo, type LogoPatch } from './logoPlacement'
import type { Layout } from './template'

const props = defineProps<{
    layout: Layout
    original?: Layout
    zone: Exclude<Layout['logoPosition'], 'none'>
    logo?: string | null
    readOnly?: boolean
}>()
const emit = defineEmits<{ change: [patch: LogoPatch] }>()
const active = defineModel<boolean>('active', { required:true })
const track = useTemplateRef('track')
const zoneSelect = useTemplateRef('zoneSelect')
const target = useTemplateRef<HTMLButtonElement>('target')
const visible = computed(() => !!props.logo && props.zone === props.layout.logoPosition)
const edge = computed(() => props.zone === 'header' || props.zone === 'footer')
const alignments = {
    left: ['Alinear logo a la izquierda', AlignLeft],
    center: ['Centrar logo', AlignCenter],
    right: ['Alinear logo a la derecha', AlignRight],
} as const
const pending = ref<Layout['logoAlign']>()
const align = computed(() => pending.value ?? props.layout.logoAlign)
const beside = computed(() => props.layout.logoPlacement === 'beside' && align.value !== 'center')
const last = computed(() => beside.value ? align.value === 'right' : props.layout.logoPlacement === 'below')
const imageRatio = ref<number>()
const maxHeight = computed(() => edge.value ? 44 : 320)
const width = computed(() => Math.min(props.layout.logoWidth, imageRatio.value ? maxHeight.value * imageRatio.value : Infinity))
function measure(image: HTMLImageElement) {
    if (image.naturalHeight) imageRatio.value = image.naturalWidth / image.naturalHeight
}

function update(patch: LogoPatch) {
    if (!props.readOnly) emit('change', positionLogo(props.layout, patch))
}
function changeWidth(input: HTMLInputElement) {
    if (input.validity.valid && input.value) update({logoWidth: input.valueAsNumber})
}
function finishWidth(input: HTMLInputElement) {
    update({logoWidth: input.valueAsNumber})
    nextTick(() => { input.value = String(props.layout.logoWidth) })
}

// Al cambiar de zona el control reaparece en otra parte de la hoja.
watch(visible, async shown => {
    if (!shown || !active.value || props.readOnly) return
    await nextTick()
    zoneSelect.value?.focus({preventScroll:true})
    zoneSelect.value?.scrollIntoView({block:'center'})
})
function finish() {
    active.value = false
    nextTick(() => target.value?.focus({preventScroll:true}))
}

let drag: { id:number; start:number; left:number; width:number } | undefined
let moved = false
function start(event: PointerEvent) {
    if (props.readOnly || !event.isPrimary || event.button !== 0 || !track.value) return
    const {left, width} = track.value.getBoundingClientRect()
    moved = false
    drag = {id:event.pointerId, start:event.clientX, left, width}
    target.value?.setPointerCapture(event.pointerId)
}
function move(event: PointerEvent) {
    if (drag?.id !== event.pointerId || (!moved && Math.abs(event.clientX - drag.start) < 5)) return
    moved = true
    pending.value = logoAlignment((event.clientX - drag.left) / drag.width)
}
function stop(event: PointerEvent) {
    if (drag?.id !== event.pointerId) return
    if (pending.value && event.type === 'pointerup') {
        update({logoAlign:pending.value})
        active.value = true
    }
    pending.value = undefined
    drag = undefined
}
function select(event: MouseEvent) {
    if (props.readOnly || (moved && event.detail)) return
    active.value = !active.value
    if (active.value) nextTick(() => zoneSelect.value?.focus({preventScroll:true}))
}
</script>

<template>
    <slot v-if="!visible"/>
    <template v-else>
        <div v-if="!readOnly && active" class="logo-tools @container grid min-w-0 gap-2 rounded-lg border border-line bg-soft p-2 font-sans text-sm text-ink"
            role="group" aria-label="Posición del logo">
            <div class="flex flex-wrap items-center gap-1">
                <span class="mr-auto inline-flex items-center gap-1.5 font-semibold"><MoveHorizontal :size="16" aria-hidden="true"/>Logo de la organización</span>
                <TButton v-if="original" size="sm" variant="ghost" aria-label="Restaurar logo" title="Restaurar ubicación de la plantilla" @click="update(restoreLogo(original))">
                    <template #icon><RotateCcw/></template><span class="@max-xs:sr-only">Restaurar</span>
                </TButton>
                <TButton size="sm" variant="secondary" @click="finish">
                    <template #icon><Check/></template>Listo
                </TButton>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <select ref="zoneSelect" aria-label="Zona del logo" :value="zone"
                    @change="update({logoPosition: ($event.target as HTMLSelectElement).value as Layout['logoPosition']})">
                    <option value="header">Encabezado</option>
                    <option value="before">Antes del contenido</option>
                    <option value="after">Después del contenido</option>
                    <option value="footer">Pie de página</option>
                </select>
                <select v-if="edge" aria-label="Logo y texto" :value="layout.logoPlacement ?? 'above'"
                    @change="update({logoPlacement: ($event.target as HTMLSelectElement).value as Layout['logoPlacement']})">
                    <option value="above">Encima del texto</option>
                    <option value="beside">Junto al texto</option>
                    <option value="below">Debajo del texto</option>
                </select>
                <div class="flex gap-1" role="group" aria-label="Alineación del logo">
                    <TButton v-for="([label,icon], key) in alignments" :key="key" variant="ghost" size="sm"
                        :title="label" :aria-label="label" :aria-pressed="align === key" @click="update({logoAlign:key})">
                        <template #icon><component :is="icon"/></template>
                    </TButton>
                </div>
                <label class="!flex items-center gap-1 text-xs text-muted">
                    <input aria-label="Ancho del logo en píxeles" type="number" min="40" max="320" :value="layout.logoWidth"
                        @input="changeWidth($event.target as HTMLInputElement)" @change="finishWidth($event.target as HTMLInputElement)" @keydown.enter.prevent="($event.target as HTMLInputElement).blur()">
                    px
                </label>
            </div>
            <p class="text-xs text-muted">Arrastra el logo hacia la izquierda, el centro o la derecha.</p>
        </div>
        <div ref="track" class="flex min-w-0 gap-2" :class="{
            'flex-col': !beside, 'items-center': beside || align==='center', 'justify-end': beside && align==='right',
            'items-start': !beside && align==='left', 'items-end': !beside && align==='right',
        }">
            <component :is="readOnly ? 'div' : 'button'" ref="target" :type="readOnly ? undefined : 'button'"
                :aria-label="readOnly ? undefined : 'Ajustar logo de la organización'" :aria-expanded="readOnly ? undefined : active"
                :title="readOnly ? undefined : 'Ajustar logo de la organización'" :style="{width:width+'px'}"
                class="shrink-0 rounded-sm" :class="[beside ? 'max-w-[42%]' : 'max-w-full', {
                    'order-last':last,
                    'touch-pan-y cursor-grab select-none hover:outline-2 hover:outline-offset-2 hover:outline-[#08796b] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#08796b] active:cursor-grabbing':!readOnly,
                    'outline-1 outline-offset-2 outline-dashed outline-[#08796b]':!readOnly && active,
                }]"
                @click="select" @pointerdown="start" @pointermove="move" @pointerup="stop" @pointercancel="stop" @lostpointercapture="stop">
                <img :src="logo ?? undefined" alt="Logo de la organización" :width="layout.logoWidth" draggable="false"
                    class="block h-auto w-full object-contain" :style="{maxHeight:maxHeight+'px'}" @load="measure($event.target as HTMLImageElement)">
            </component>
            <div class="min-w-0 empty:hidden" :class="beside ? 'flex-1' : 'w-full'"><slot/></div>
        </div>
    </template>
</template>

<style scoped>
@reference "../../../../css/app.css";
.logo-tools :deep(.ds-action) { @apply px-2; }
.logo-tools :deep(.ds-action[aria-pressed="true"]) { @apply bg-selected text-ink; }
.logo-tools :is(select, input) { @apply h-8 min-h-8 max-w-full rounded-md border border-slate-300 bg-white px-2 py-0 text-sm text-ink; }
.logo-tools select { @apply w-auto min-w-0 flex-1 basis-44; }
.logo-tools input { @apply w-18; }
</style>
