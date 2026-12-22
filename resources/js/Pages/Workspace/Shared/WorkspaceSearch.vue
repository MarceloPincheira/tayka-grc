<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { ArrowUpRight, Search } from 'lucide-vue-next'
import { findDestinations, isSearchShortcut, type NavigationAccess } from '../../../navigation'
import { scopeFrom, scopeHref } from './space'

const props = defineProps<{ auth: NavigationAccess }>()
const emit = defineEmits<{ navigate: [] }>()
const page = usePage()
const form = ref<HTMLFormElement>()
const panel = ref<HTMLElement>()
const open = ref(false)
const query = ref('')
const searchInput = ref<HTMLInputElement>()
const searchShortcut = /Mac|iPhone|iPad/.test(navigator.platform) ? '⌘ K' : 'Ctrl K'
function focusSearch(event: KeyboardEvent) {
    if (!searchInput.value || !(event.ctrlKey || event.metaKey)) return
    const target = document.activeElement
    const editing = target instanceof HTMLElement
        && (target.isContentEditable || !!target.closest('input, textarea, select, [role="textbox"]'))
    const modal = !!document.querySelector('dialog[open], [aria-modal="true"]:not([hidden])')
    if (!isSearchShortcut(event, editing, modal)) return
    event.preventDefault()
    searchInput.value.focus()
    searchInput.value.select()
}
watch(() => page.url, url => {
    open.value = false
    const location = new URL(url, window.location.origin)
    query.value = location.pathname === '/buscar' ? location.searchParams.get('q') ?? '' : ''
}, { immediate: true })

const matches = computed(() => findDestinations(props.auth, query.value))
const visible = computed(() => open.value && matches.value.length > 0)
function outside(event: Event) {
    if (event.target instanceof Node && !form.value?.contains(event.target)) open.value = false
}
function dismiss(event: KeyboardEvent) {
    if (!visible.value) return
    event.preventDefault()
    searchInput.value?.focus()
    open.value = false
}
function submit() {
    const q = query.value.trim()
    if (q.length < 2) return
    open.value = false
    router.get('/buscar', { q }, { onSuccess: () => emit('navigate') })
}
async function move(event: KeyboardEvent, step: number) {
    if (event.isComposing || !matches.value.length) return
    event.preventDefault()
    open.value = true
    await nextTick()
    const links = Array.from(panel.value?.querySelectorAll('a') ?? [])
    const index = links.findIndex(link => link === document.activeElement)
    if (index === -1 && step < 0) links.at(-1)?.focus()
    else (links[index + step] ?? searchInput.value)?.focus()
}
onMounted(() => {
    window.addEventListener('keydown', focusSearch)
    document.addEventListener('pointerdown', outside)
    document.addEventListener('focusin', outside)
})
onBeforeUnmount(() => {
    window.removeEventListener('keydown', focusSearch)
    document.removeEventListener('pointerdown', outside)
    document.removeEventListener('focusin', outside)
})
</script>

<template>
    <form ref="form" role="search" @submit.prevent="submit"
        class="mr-auto flex min-w-0 max-w-lg flex-1 items-center gap-1 rounded-lg border border-transparent bg-soft px-1 focus-within:border-brand focus-within:bg-white focus-within:ring-2 focus-within:ring-brand/20 sm:relative lg:mr-0 lg:max-w-sm"
        @keydown.down="move($event, 1)" @keydown.up="move($event, -1)"
        @keydown.esc="dismiss">
        <input ref="searchInput" v-model="query" type="search" aria-label="Buscar en Tayka GRC"
            aria-keyshortcuts="Control+k Meta+k" placeholder="Buscar…" minlength="2" maxlength="100" required autocomplete="off"
            class="h-10 min-w-0 flex-1 px-2 text-base placeholder:text-muted focus:outline-none sm:text-sm"
            @input="open = true" @click="open = true" @focus="open = true" />
        <kbd aria-hidden="true" class="hidden rounded border border-line bg-white px-1.5 py-0.5 font-sans text-xs text-muted sm:block">{{ searchShortcut }}</kbd>
        <button type="submit" class="grid size-9 shrink-0 place-items-center rounded-md text-brand hover:bg-teal-50" aria-label="Buscar" title="Buscar">
            <Search :size="18" aria-hidden="true"/>
        </button>
        <span v-if="visible" role="status" class="sr-only">Usa las flechas para elegir una sección o pulsa Enter para buscar registros.</span>
        <nav v-if="visible" ref="panel" aria-label="Secciones sugeridas"
            class="absolute inset-x-3 top-full z-40 max-h-[60dvh] overflow-y-auto overscroll-contain rounded-xl border border-line bg-white p-2 shadow-lg sm:inset-x-0 sm:mt-2">
            <p class="px-3 py-2 text-xs font-semibold text-muted">Ir a una sección</p>
            <Link v-for="item in matches.slice(0, 5)" :key="item.href" :href="scopeHref(item.href,scopeFrom(page.url))"
                class="flex min-h-11 items-center gap-3 rounded-lg px-3 py-2 text-ink hover:bg-soft focus-visible:bg-soft focus-visible:-outline-offset-2"
                @click="open = false" @success="emit('navigate')">
                <component :is="item.icon" :size="18" aria-hidden="true" class="shrink-0 text-brand"/>
                <span class="min-w-0 grow font-semibold wrap-anywhere">{{ item.label }}
                    <span v-if="item.area" class="block text-xs font-normal text-muted">{{ item.area }}</span>
                </span>
                <ArrowUpRight :size="16" aria-hidden="true" class="shrink-0 text-muted"/>
            </Link>
            <button type="submit" class="mt-1 flex min-h-11 w-full items-center gap-3 border-t border-line px-3 py-2 text-left font-semibold text-brand hover:bg-soft">
                <Search :size="18" aria-hidden="true" class="shrink-0"/>
                <span class="truncate">{{ matches.length > 5 ? 'Ver todos los resultados' : 'Buscar en los registros' }}</span>
            </button>
        </nav>
    </form>
</template>
