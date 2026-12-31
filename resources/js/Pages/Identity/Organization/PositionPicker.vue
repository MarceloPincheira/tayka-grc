<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, ref, useId } from 'vue'
import { Check, ChevronDown, Search, X } from 'lucide-vue-next'
import { normalize, type Entry } from './organization'

const props = defineProps<{
    label: string, placeholder: string, positions: Entry[], reserved: (number | null)[],
    kind: 'consulted' | 'informed' | 'excluded', required?: boolean,
}>()
const selection = defineModel<number[]>({
    required: true,
    // El servidor entrega los identificadores ordenados. Volver a marcar una casilla no cambia el reparto.
    set: ids => [...ids].sort((a, b) => a - b),
})
const id = useId()
const root = ref<HTMLElement>()
const trigger = ref<HTMLButtonElement>()
const panel = ref<HTMLElement>()
const open = ref(false)
const query = ref('')
const selectedIds = computed(() => new Set(selection.value))
const selected = computed(() => props.positions.filter(p => selectedIds.value.has(p.id)))
const options = computed(() => {
    const term = normalize(query.value.trim())
    return props.positions.filter(p => (selectedIds.value.has(p.id) || !props.reserved.includes(p.id))
        && (!term || normalize(p.name).includes(term)))
})
const chip = {
    consulted: 'bg-warning-soft text-warning',
    informed: 'bg-info-soft text-info',
    excluded: 'bg-track text-ink',
}

// En Chromium, al terminar un toque puede perderse la activación de Espacio.
// Conservamos el clic nativo y lo emitimos una vez si la misma casilla sigue enfocada.
let spaceTarget: EventTarget | null = null
function beginSpace(event: KeyboardEvent) {
    if (!event.repeat) spaceTarget = event.currentTarget
}
function endSpace(event: KeyboardEvent) {
    const target = spaceTarget
    spaceTarget = null
    if (target === event.currentTarget && target instanceof HTMLInputElement) target.click()
}

function remove(id: number) {
    selection.value = selection.value.filter(value => value !== id)
    trigger.value?.focus({ preventScroll: true })
}

// El formulario es desplazable. Abrir hacia el lado con más espacio sin tapar el título ni el pie.
function place() {
    const box = root.value?.getBoundingClientRect()
    const bounds = root.value?.closest('.ds-dialog-body')?.getBoundingClientRect()
    if (!box || !bounds || !panel.value) return
    const above = box.top - bounds.top
    const below = bounds.bottom - box.bottom
    const up = above > below
    Object.assign(panel.value.style, {
        left: box.left + 'px', width: box.width + 'px',
        top: up ? 'auto' : box.bottom + 4 + 'px',
        bottom: up ? window.innerHeight - box.top + 4 + 'px' : 'auto',
        maxHeight: Math.min(304, Math.max(120, Math.max(above, below) - 8)) + 'px',
    })
}

let observer: ResizeObserver | undefined
let events: AbortController | undefined
function outside(event: Event) {
    if (event.target instanceof Node && !root.value?.contains(event.target)) close()
}
function close(restore = false) {
    events?.abort()
    observer?.disconnect()
    open.value = false
    query.value = ''
    if (restore) trigger.value?.focus({ preventScroll: true })
}
async function toggle(event: MouseEvent) {
    if (open.value) return close(true)
    open.value = true
    events = new AbortController()
    const signal = events.signal
    document.addEventListener('pointerdown', outside, { signal })
    document.addEventListener('focusin', outside, { signal })
    window.addEventListener('resize', place, { signal })
    root.value?.closest('.ds-dialog-body')?.addEventListener('scroll', place, { signal })
    await nextTick()
    if (!root.value || !panel.value) return
    observer = new ResizeObserver(place)
    observer.observe(root.value)
    place()
    if (!event.detail) panel.value.querySelector('input')?.focus({ preventScroll: true })
}
onBeforeUnmount(() => close())
</script>

<template>
    <div class="grid min-w-0 gap-1.5">
        <label :for="id" class="font-medium">{{ label }}<span v-if="required" aria-hidden="true" class="ml-1 text-danger">*</span></label>
        <div ref="root" class="min-w-0" @keydown.esc="open && ($event.preventDefault(), $event.stopPropagation(), close(true))">
            <div class="ds-focus-group flex min-h-11 flex-wrap items-center gap-1.5 rounded-lg border bg-white px-2 py-1"
                :class="open ? 'border-brand' : 'border-control'">
                <button v-for="p in selected" :key="p.id" type="button" :aria-label="'Quitar a ' + p.name"
                    class="ds-touch-target inline-flex min-h-8 max-w-full items-center gap-2 rounded-md px-2 text-left text-[13px] font-medium wrap-anywhere"
                    :class="chip[kind]" @click="remove(p.id)">
                    {{ p.name }}<X aria-hidden="true" :size="15" class="shrink-0" />
                </button>
                <button :id ref="trigger" type="button" :aria-label="label + ' · ' + placeholder" :aria-expanded="open" :aria-controls="open ? id + '-menu' : undefined"
                    :aria-describedby="id + '-selection'" class="ds-touch-target ds-focus-target flex min-h-8 min-w-8 flex-1 items-center justify-between gap-2 px-1 text-left" @click="toggle">
                    <span v-if="!selected.length" class="text-muted">{{ placeholder }}</span>
                    <ChevronDown aria-hidden="true" :size="17" class="ml-auto shrink-0" :class="{ 'rotate-180': open }" />
                </button>
                <span :id="id + '-selection'" class="sr-only">{{ selected.map(p => p.name).join(', ') }}</span>
            </div>
            <div v-if="open" :id="id + '-menu'" ref="panel" role="group" :aria-label="label"
                class="fixed z-40 flex min-h-0 flex-col rounded-lg border border-line bg-white p-2 text-ink shadow-xl">
                <label class="ds-search-row flex shrink-0 items-center gap-2 px-2 pb-1.5 text-muted">
                    <Search aria-hidden="true" :size="17" />
                    <input v-model="query" type="search" aria-label="Buscar cargo" placeholder="Buscar cargo"
                        class="min-h-9 min-w-0 flex-1 bg-white text-base text-ink placeholder:text-muted sm:text-sm" @keydown.enter.prevent />
                </label>
                <div class="mt-1 grid min-h-0 overflow-y-auto overscroll-contain sm:grid-cols-2">
                    <label v-for="p in options" :key="p.id" class="relative min-w-0">
                        <input v-model="selection" type="checkbox" :value="p.id"
                            @keydown.space.prevent="beginSpace" @keyup.space.prevent="endSpace" @blur="spaceTarget = null"
                            class="peer absolute inset-0 z-10 size-full cursor-pointer opacity-0" />
                        <span class="ds-touch-target flex h-full min-h-11 items-center gap-2 rounded-md px-2 py-2 wrap-anywhere peer-focus-visible:outline-2 peer-focus-visible:-outline-offset-2 peer-focus-visible:outline-brand"
                            :class="selectedIds.has(p.id) ? 'bg-selected text-brand' : 'peer-hover:bg-soft'">
                            <span aria-hidden="true" class="grid size-4 shrink-0 place-items-center rounded-sm border"
                                :class="selectedIds.has(p.id) ? 'border-brand bg-brand text-on-brand' : 'border-muted'">
                                <Check v-if="selectedIds.has(p.id)" :size="14" :stroke-width="3" />
                            </span>
                            {{ p.name }}
                        </span>
                    </label>
                    <p v-if="!options.length" role="status" class="col-span-full px-2 py-3 text-sm text-muted">
                        {{ query.trim() ? 'No hay coincidencias.' : 'No quedan cargos disponibles.' }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
