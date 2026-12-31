<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue'
import { Search, CornerDownLeft, X } from 'lucide-vue-next'
import { sections } from './navigation'

const dialog = ref<HTMLDialogElement>()
const input = ref<HTMLInputElement>()
const query = ref('')
const position = ref(0)
const shortcut = /Mac|iPhone|iPad/.test(navigator.platform) ? '⌘ K' : 'Ctrl K'
const normalize = (text: string) => text.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase()
const results = computed(() => sections.filter(item =>
    normalize([item.name, item.id, item.group, item.description].join(' ')).includes(normalize(query.value.trim())),
))

function open() {
    query.value = ''
    position.value = 0
    dialog.value?.showModal()
    input.value?.focus()
}
function shortcutKey(event: KeyboardEvent) {
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k' && !document.querySelector('dialog[open]')) {
        event.preventDefault()
        open()
    }
}
async function move(step: number) {
    if (!results.value.length) return
    position.value = (position.value + step + results.value.length) % results.value.length
    await nextTick()
    dialog.value?.querySelector('[aria-selected=true]')?.scrollIntoView({ block: 'nearest' })
}
function select(index: number) {
    const item = results.value[index]
    if (!item) return
    dialog.value?.close()
    window.location.hash = item.id
}
onMounted(() => window.addEventListener('keydown', shortcutKey))
onUnmounted(() => window.removeEventListener('keydown', shortcutKey))
</script>

<template>
    <button aria-haspopup="dialog" aria-keyshortcuts="Meta+k Control+k" @click="open"
        class="flex h-10 items-center gap-2.5 rounded-lg border border-control px-2.5 text-[13px] text-muted hover:border-brand sm:w-52 sm:bg-soft xl:w-60 2xl:w-64">
        <Search :size="17" aria-hidden="true" />
        <span class="sr-only sm:not-sr-only">Buscar en la guía</span>
        <kbd aria-hidden="true" class="ml-auto hidden rounded border border-line bg-white px-1.5 py-0.5 font-sans text-xs sm:block">{{ shortcut }}</kbd>
    </button>
    <dialog ref="dialog" aria-label="Buscar en la guía" class="ds-dialog mx-auto mt-[12dvh] max-h-[76dvh] w-[min(34rem,100%_-_2rem)] rounded-2xl bg-white text-ink shadow-xl backdrop:bg-inverse/45">
        <div class="ds-dialog-header border-b border-line px-4 py-3">
            <label class="ds-search-row flex min-w-0 grow items-center gap-2">
                <Search :size="20" class="shrink-0 text-muted" aria-hidden="true"/>
                <input ref="input" v-model="query" type="search" aria-label="Buscar sección" placeholder="Buscar sección o componente"
                       class="min-w-0 grow py-2 text-base"
                       aria-controls="options" :aria-activedescendant="results[position]?.id && 'option-' + results[position].id"
                       @input="position = 0" @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.enter.prevent="select(position)"/>
            </label>
            <button aria-label="Cerrar búsqueda" class="p-2 text-muted" @click="dialog?.close()"><X :size="18"/></button>
        </div>
        <div class="ds-dialog-body max-h-[52dvh] p-2">
            <div id="options" role="listbox" aria-label="Secciones">
                <div v-for="(item, index) in results" :id="'option-' + item.id" :key="item.id"
                     role="option" :aria-selected="index === position" @click="select(index)" @mousemove="position = index"
                     class="flex cursor-pointer items-center gap-3 rounded-lg p-3 font-medium wrap-anywhere aria-selected:bg-selected aria-selected:text-brand-hover aria-selected:outline-2 aria-selected:-outline-offset-2 aria-selected:outline-brand">
                    <component :is="item.icon" :size="18" aria-hidden="true" />{{ item.name }}
                    <CornerDownLeft v-if="index === position" :size="15" class="ml-auto" aria-hidden="true"/>
                </div>
            </div>
            <p v-if="!results.length" role="status" class="px-4 pt-2 pb-4 text-muted">Sin coincidencias. Prueba con «botones» o «colores».</p>
        </div>
    </dialog>
</template>
