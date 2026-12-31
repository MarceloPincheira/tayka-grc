<script setup lang="ts">
import { computed, nextTick, ref, shallowRef, useId, watch } from 'vue'
import { Check, Search } from 'lucide-vue-next'
import { filterOptions, menuPosition, moveOption } from './selectMenu'
import { useSelectMenu } from './useSelectMenu'
import TClearSearch from './TClearSearch.vue'

const { menu, panel, close } = useSelectMenu()
const id = useId()
const search = ref<HTMLInputElement>()
const query = ref('')
const active = ref(-1)
const keyboard = ref(false)

function readOptions(field: HTMLSelectElement) {
    return Array.from(field.options, option => ({
        option, index: option.index, label: option.label, selected: option.selected,
        group: option.closest('optgroup')?.label,
        disabled: option.matches(':disabled'),
    })).filter(item => !item.option.closest('[hidden]'))
}

const options = shallowRef<ReturnType<typeof readOptions>>([])
const results = computed(() => filterOptions(options.value, query.value))

function reveal() {
    void nextTick(() => {
        const row = document.getElementById(id + '-' + active.value)
        row?.scrollIntoView({ block: 'nearest' })
    })
}

watch(results, items => {
    keyboard.value = !!query.value.trim()
    active.value = items.find(item => item.selected && !item.disabled)?.index
        ?? (keyboard.value ? moveOption(items, -1, 1) : -1)
    reveal()
})

function place() {
    const field = menu.value?.field
    if (!panel.value || !field) return
    if (!field.isConnected || !field.getClientRects().length || field.matches(':disabled')) return close()
    const viewport = window.visualViewport
    const position = menuPosition(field.getBoundingClientRect(), {
        left: viewport?.offsetLeft ?? 0, top: viewport?.offsetTop ?? 0,
        width: viewport?.width ?? window.innerWidth, height: viewport?.height ?? window.innerHeight,
    })
    Object.assign(panel.value.style, {
        left: position.left + 'px', top: position.top + 'px', width: position.width + 'px',
        maxHeight: position.maxHeight + 'px', transform: position.above ? 'translateY(-100%)' : '',
    })
}

watch(menu, async (current, _, cleanup) => {
    if (!current) return
    const { field, host } = current
    const events = new AbortController()
    const signal = events.signal
    const resize = new ResizeObserver(place)
    const mutations = new MutationObserver(() => {
        if (field.matches(':disabled')) return close()
        options.value = readOptions(field)
    })
    cleanup(() => {
        events.abort()
        resize.disconnect()
        mutations.disconnect()
        field.removeAttribute('aria-controls')
        field.removeAttribute('aria-expanded')
        options.value = []
    })
    field.setAttribute('aria-expanded', 'true')
    field.setAttribute('aria-controls', id)
    options.value = readOptions(field)
    query.value = current.query
    await nextTick()
    if (signal.aborted || !panel.value) return
    panel.value.showPopover?.()
    place()
    search.value?.focus({ preventScroll: true })
    resize.observe(field)
    mutations.observe(field, {
        childList: true, subtree: true, characterData: true, attributes: true,
        attributeFilter: ['disabled', 'label', 'hidden', 'selected', 'value'],
    })
    host.addEventListener('close', () => close(), { signal })
    window.addEventListener('resize', place, { signal })
    window.visualViewport?.addEventListener('resize', place, { signal })
    window.visualViewport?.addEventListener('scroll', place, { signal })
    document.addEventListener('scroll', event => {
        if (!(event.target instanceof Node && panel.value?.contains(event.target))) place()
    }, { signal, capture: true })
})

function choose(index: number) {
    const field = menu.value?.field
    const item = results.value.find(row => row.index === index)
    if (!field?.isConnected || !item || item.disabled || field.matches(':disabled') || field.options[index] !== item.option
        || item.option.matches(':disabled') || item.option.closest('[hidden]')) return

    close(true)
    if (field.selectedIndex === index) return
    // Vue lee los valores originales de las opciones (incluidos números y null).
    field.selectedIndex = index
    field.dispatchEvent(new Event('input', { bubbles: true }))
    field.dispatchEvent(new Event('change', { bubbles: true }))
}

function navigate(event: KeyboardEvent) {
    if (event.isComposing) return
    if (event.key === 'Tab') {
        // Con texto hay una parada adicional dentro del menú para borrar el filtro.
        if (query.value && (event.target === search.value) !== event.shiftKey) return
        return close(true)
    }
    if (event.target !== search.value && event.key !== 'Escape') return
    if (!['ArrowDown', 'ArrowUp', 'Enter', 'Escape'].includes(event.key)) return
    event.preventDefault()
    event.stopPropagation()
    if (event.key === 'Escape') return close(true)
    if (event.key === 'Enter') return choose(active.value)
    keyboard.value = true
    active.value = moveOption(results.value, active.value, event.key === 'ArrowDown' ? 1 : -1)
    reveal()
}
</script>

<template>
    <Teleport v-if="menu" :to="menu.host">
        <div ref="panel" popover="manual" class="fixed inset-auto z-[100] m-0 flex min-h-0 flex-col overflow-hidden rounded-lg border border-line bg-white p-2 text-left text-sm font-normal text-ink shadow-xl"
            @keydown="navigate" @input.stop @change.stop>
            <div class="ds-search-row flex shrink-0 items-center gap-2 px-2 pb-1.5 text-muted">
                <Search aria-hidden="true" :size="17" />
                <input ref="search" :id="id + '-search'" v-model="query" type="text" role="combobox" aria-label="Buscar opción" placeholder="Buscar opción"
                    autocomplete="off" spellcheck="false" aria-autocomplete="list" aria-expanded="true" :aria-controls="id"
                    :aria-activedescendant="active >= 0 ? id + '-' + active : undefined"
                    class="min-h-11 min-w-0 flex-1 bg-white text-base text-ink placeholder:text-muted sm:text-sm" />
                <TClearSearch v-model="query" :input-id="id + '-search'" label="Borrar texto del filtro" />
            </div>
            <div :id role="listbox" aria-label="Opciones" class="mt-1 min-h-0 overflow-y-auto overscroll-contain" @mousedown.prevent>
                <template v-for="(row, i) in results" :key="row.index">
                    <div v-if="row.group && results[i - 1]?.group !== row.group" role="presentation"
                        class="px-2 pt-3 pb-1 text-xs font-semibold text-muted wrap-anywhere">{{ row.group }}</div>
                    <div :id="id + '-' + row.index" role="option" :aria-selected="row.selected" :aria-disabled="row.disabled"
                        class="flex min-h-11 items-center gap-2 rounded-md px-2 py-2 wrap-anywhere"
                        :class="[
                            row.disabled ? 'cursor-not-allowed text-muted' : row.selected ? 'cursor-pointer bg-selected text-brand' : 'cursor-pointer hover:bg-soft',
                            keyboard && row.index === active && 'outline-2 -outline-offset-2 outline-brand',
                        ]" @pointermove="keyboard = false" @click="choose(row.index)">
                        <span class="grid size-4 shrink-0 place-items-center">
                            <Check v-if="row.selected" aria-hidden="true" :size="16" :stroke-width="3" />
                        </span>
                        {{ row.label }}
                    </div>
                </template>
            </div>
            <p v-if="!results.length" role="status" class="px-2 py-3 text-muted">{{ query.trim() ? 'No hay coincidencias.' : 'No hay opciones disponibles.' }}</p>
        </div>
    </Teleport>
</template>
