<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, onMounted, ref, useId, watch } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { ArrowUpLeft, ArrowUpRight, Clock3, FileText, LoaderCircle, Search } from 'lucide-vue-next'
import { findDestinations, isSearchShortcut, type NavigationAccess } from '../../../navigation'
import { scopeFrom, scopeHref } from './space'
import { useRecentSearches } from './recentSearches'
import { SearchSnippet, type SearchResult } from './SearchSnippet'

const props = defineProps<{ auth: NavigationAccess }>()
const emit = defineEmits<{ navigate: [] }>()
const page = usePage<{ auth: { id: number; themeContext: string } | null }>()
const owner = () => page.props.auth?.themeContext ? page.props.auth.id + ':' + page.props.auth.themeContext : ''
const { recent, clear, remember } = useRecentSearches(owner)
const id = useId()
const form = ref<HTMLFormElement>()
const panel = ref<HTMLElement>()
const searchInput = ref<HTMLInputElement>()
const open = ref(false)
const query = ref('')
const term = computed(() => query.value.trim())
const destinations = computed(() => findDestinations(props.auth, term.value).slice(0, 5))
const records = ref<SearchResult[]>([])
const busy = ref(false)
const failed = ref(false)
const available = ref<number>()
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

// El teclado de iOS reduce el área visible sin redimensionar la página.
function fitPanel() {
    if (!panel.value) return
    const viewport = window.visualViewport
    const bottom = viewport ? viewport.offsetTop + viewport.height : window.innerHeight
    available.value = Math.max(0, bottom - panel.value.getBoundingClientRect().top - 8)
}
watch(open, (show, _, cleanup) => {
    if (!show) return
    const events = new AbortController()
    const options = { signal: events.signal, passive: true }
    window.visualViewport?.addEventListener('resize', fitPanel, options)
    window.visualViewport?.addEventListener('scroll', fitPanel, options)
    window.addEventListener('resize', fitPanel, options)
    window.addEventListener('scroll', fitPanel, options)
    fitPanel()
    cleanup(() => events.abort())
}, { flush: 'post' })

watch([open, term, owner], ([show, q, account], _, cleanup) => {
    records.value = []
    failed.value = false
    panel.value?.scrollTo(0, 0)
    busy.value = !!(show && account && q.length >= 2 && q.length <= 100)
    if (!busy.value) return
    const controller = new AbortController()
    const timer = window.setTimeout(async () => {
        try {
            const token = document.cookie.split('; ').find(cookie => cookie.startsWith('XSRF-TOKEN='))?.slice(11)
            const response = await fetch('/buscar/sugerencias', {
                method: 'POST', cache: 'no-store', redirect: 'error', signal: controller.signal,
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(token ?? '') },
                body: JSON.stringify({ q }),
            })
            if (!response.ok) throw new Error()
            const data: { results: SearchResult[] } = await response.json()
            if (!controller.signal.aborted) records.value = data.results
        } catch {
            if (!controller.signal.aborted) failed.value = true
        } finally {
            if (!controller.signal.aborted) busy.value = false
        }
    }, 300)
    cleanup(() => {
        window.clearTimeout(timer)
        controller.abort()
    })
}, { flush: 'sync' })

function outside(event: Event) {
    if (event.target instanceof Node && !form.value?.contains(event.target)) open.value = false
}
function dismiss(event: KeyboardEvent) {
    if (!open.value) return
    event.preventDefault()
    searchInput.value?.focus()
    open.value = false
}
function reuse(text: string) {
    query.value = text
    searchInput.value?.focus()
    open.value = true
}
function confirmSearch(q: string, account: string) {
    if (account === owner()) remember(q)
    emit('navigate')
}
function submit() {
    const q = term.value
    if (q.length < 2 || q.length > 100) return
    const account = owner()
    open.value = false
    router.get('/buscar', { q }, { onSuccess: () => confirmSearch(q, account) })
}
function openRecord(event: MouseEvent, record: SearchResult) {
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return
    event.preventDefault()
    const q = term.value
    const account = owner()
    open.value = false
    router.visit(record.url, { onSuccess: () => confirmSearch(q, account) })
}
async function move(event: KeyboardEvent, step: number) {
    if (event.isComposing) return
    event.preventDefault()
    open.value = true
    await nextTick()
    const items = Array.from(panel.value?.querySelectorAll<HTMLElement>('a, button[data-recent]') ?? [])
    const index = items.findIndex(item => item === document.activeElement)
    if (index === -1 && step < 0) items.at(-1)?.focus()
    else (items[index + step] ?? searchInput.value)?.focus()
}
onMounted(() => {
    window.addEventListener('keydown', focusSearch)
    document.addEventListener('pointerdown', outside)
    document.addEventListener('focusin', outside)
})
onBeforeUnmount(() => {
    if (!owner()) clear()
    window.removeEventListener('keydown', focusSearch)
    document.removeEventListener('pointerdown', outside)
    document.removeEventListener('focusin', outside)
})
</script>

<template>
    <form ref="form" role="search" @submit.prevent="submit"
        class="ds-focus-group mr-auto flex min-w-0 max-w-lg flex-1 items-center gap-1 rounded-lg border border-control bg-soft px-1 focus-within:bg-white sm:relative lg:mr-0 lg:max-w-sm"
        @keydown.down="move($event, 1)" @keydown.up="move($event, -1)" @keydown.esc="dismiss">
        <input ref="searchInput" v-model="query" type="search" aria-label="Buscar en Tayka GRC"
            aria-keyshortcuts="Control+k Meta+k" placeholder="Buscar…" minlength="2" maxlength="100" required autocomplete="off"
            :aria-controls="open ? id : undefined" enterkeyhint="search"
            class="ds-focus-target h-10 min-w-0 flex-1 px-2 text-base placeholder:text-muted sm:text-sm"
            @input="open = true" @click="open = true" @focus="open = true" />
        <kbd aria-hidden="true" class="hidden rounded border border-line bg-white px-1.5 py-0.5 font-sans text-xs text-muted sm:block">{{ searchShortcut }}</kbd>
        <button type="submit" class="grid size-9 shrink-0 place-items-center rounded-md text-brand hover:bg-teal-50 focus-visible:-outline-offset-2" aria-label="Buscar" title="Buscar">
            <Search :size="18" aria-hidden="true"/>
        </button>
        <nav v-if="open" :id ref="panel" aria-label="Secciones sugeridas"
            :style="{ maxHeight: available === undefined ? undefined : 'min(60dvh, ' + available + 'px)' }"
            class="absolute inset-x-3 top-full z-40 max-h-[60dvh] overflow-y-auto overscroll-contain rounded-xl border border-line bg-white p-2 shadow-lg sm:inset-x-0 sm:mt-2">
            <template v-if="!term">
                <div class="flex flex-wrap items-center justify-between gap-x-2 px-2">
                    <p class="py-2 text-sm font-semibold">Búsquedas recientes</p>
                    <button v-if="recent.length" type="button" aria-label="Borrar búsquedas recientes"
                        class="rounded-md px-2 py-2 text-[13px] font-semibold text-brand hover:bg-selected focus-visible:-outline-offset-2"
                        @click="clear(); reuse('')">Borrar</button>
                </div>
                <p v-if="!recent.length" class="px-2 pt-1 pb-3 leading-5 text-muted">Escribe al menos dos caracteres para buscar secciones, registros o contenido de documentos.</p>
                <button v-for="item in recent" :key="item" type="button" data-recent
                    class="ds-search-link" @click="reuse(item)">
                    <Clock3 :size="17" aria-hidden="true" class="shrink-0 text-muted" />
                    <span class="min-w-0 grow wrap-anywhere">{{ item }}</span>
                    <ArrowUpLeft :size="16" aria-hidden="true" class="shrink-0 text-brand"/>
                </button>
            </template>
            <p v-else-if="term.length < 2" class="px-2 py-3 text-muted" role="status">Escribe un carácter más para buscar.</p>
            <template v-else>
                <p v-if="destinations.length" class="ds-label px-3 py-2">Ir a una sección</p>
                <Link v-for="item in destinations" :key="item.href" :href="scopeHref(item.href,scopeFrom(page.url))"
                    class="ds-search-link" @click="open = false" @success="emit('navigate')">
                    <component :is="item.icon" :size="18" aria-hidden="true" class="shrink-0 text-brand"/>
                    <span class="min-w-0 grow font-semibold wrap-anywhere">{{ item.label }}
                        <span v-if="item.area" class="block text-xs font-normal text-muted">{{ item.area }}</span>
                    </span>
                    <ArrowUpRight :size="16" aria-hidden="true" class="shrink-0 text-muted"/>
                </Link>
                <div role="status" aria-atomic="true">
                    <p v-if="busy" class="flex items-center gap-2 px-3 py-3 text-muted">
                        <LoaderCircle :size="16" class="motion-safe:animate-spin" aria-hidden="true" />Buscando registros…
                    </p>
                    <p v-else-if="failed" class="px-3 py-3 text-muted">No se pudieron cargar las sugerencias. Pulsa Intro para buscar.</p>
                    <p v-else-if="records.length" class="ds-label px-3 py-2">Registros<span class="sr-only">, {{ records.length }} coincidencias</span></p>
                    <p v-else-if="!destinations.length" class="px-3 py-3 text-muted">Sin coincidencias. Prueba con otras palabras o con un código.</p>
                </div>
                <a v-for="(record, index) in records" :key="index" class="ds-search-link" :href="record.url" @click="openRecord($event, record)">
                    <FileText :size="18" aria-hidden="true" class="shrink-0 text-brand"/>
                    <span class="min-w-0 grow wrap-anywhere">
                        <span class="block font-semibold">{{ record.name }}</span>
                        <span class="block text-xs text-muted">{{ [record.label, record.status, record.company].filter(Boolean).join(' · ') }}</span>
                        <SearchSnippet :unit="record.unit" :page="record.page" :period="record.period" :method="record.method" :control="record.control" :snippet="record.snippet" :semantic="record.semantic" class="mt-1" />
                    </span>
                    <ArrowUpRight :size="16" aria-hidden="true" class="shrink-0 text-muted"/>
                </a>
                <button type="submit" class="mt-1 flex min-h-11 w-full items-center gap-3 border-t border-line px-3 py-2 text-left font-semibold text-brand hover:bg-soft focus-visible:-outline-offset-2">
                    <Search :size="18" aria-hidden="true" class="shrink-0"/>Ver todos los resultados
                </button>
            </template>
        </nav>
    </form>
</template>

<style scoped>
@reference "../../../../css/app.css";
.ds-search-link {
    @apply flex min-h-12 w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-ink hover:bg-soft focus-visible:bg-soft focus-visible:-outline-offset-2;
}
</style>
