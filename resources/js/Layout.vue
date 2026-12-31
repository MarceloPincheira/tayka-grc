<script setup lang="ts">
import {scopeFrom,scopeHref} from './Pages/Workspace/Shared/space'
import {ref,computed,onBeforeUnmount,nextTick,watch} from 'vue'
import {Link,usePage,router} from '@inertiajs/vue3'
import {PanelLeft,PanelLeftClose,PanelLeftOpen,ChevronDown,ChevronRight,LogOut,Settings,X} from 'lucide-vue-next'
import { navigation, restoredGroups, selectedDestination, type NavigationAccess } from './navigation'
import TButton from './Design/TButton.vue'
import AppearanceMenu from './Design/AppearanceMenu.vue'
import WorkspaceSearch from './Pages/Workspace/Shared/WorkspaceSearch.vue'
import NotificationBell from './Pages/Workspace/Shared/NotificationBell.vue'
const page=usePage()
const auth=computed(()=>page.props.auth as (NavigationAccess & {id:number,name:string,photo:string|null,unread:number})|null)
const currentPath = computed(() => page.url.split(/[?#]/)[0])
function revealCurrent() {
    const nav = drawer.value?.querySelector('nav')
    const selected = nav?.querySelector('[aria-current="page"]')
    if (!nav || !selected) return
    const box = nav.getBoundingClientRect()
    const item = selected.getBoundingClientRect()
    if (item.top < box.top || item.bottom > box.bottom) {
        nav.scrollTop += item.top - box.top - (box.height - item.height) / 2
    }
}

const desktop = window.matchMedia('(min-width: 64rem)')
const wide = ref(desktop.matches)
const sidebarKey = 'tayka.sidebar.collapsed'
function readSidebarPreference() {
    try { return localStorage.getItem(sidebarKey) === 'true' }
    catch { return false }
}
const collapsed = ref(readSidebarPreference())
const compact = computed(() => wide.value && collapsed.value)
const toggleLabel = computed(() => compact.value ? 'Expandir barra lateral' : 'Contraer barra lateral')
function toggleSidebar() {
    collapsed.value = !collapsed.value
    try {
        localStorage.setItem(sidebarKey, String(collapsed.value))
    } catch {
        // Si el navegador bloquea el almacenamiento, conserva la elección al navegar con Inertia.
    }
}
const open = ref(false)
const drawer = ref<HTMLDialogElement | HTMLDivElement>()
const content = ref<HTMLElement>()
const closeButton = ref<HTMLButtonElement>()

function alignMenuLabels() {
    if (!compact.value) return
    const nav = drawer.value?.querySelector('nav')
    if (!nav) return
    // Las etiquetas son fijas para que el área desplazable no las recorte.
    const bounds = nav.getBoundingClientRect()
    for (const link of nav.querySelectorAll<HTMLAnchorElement>('a:hover, a:focus-visible')) {
        const row = link.getBoundingClientRect()
        const center = row.top + row.height / 2
        link.style.setProperty('--label-y', center + 'px')
        link.style.setProperty('--label-opacity', center >= bounds.top && center <= bounds.bottom ? '1' : '0')
    }
}

function showMenu() {
    if (drawer.value instanceof HTMLDialogElement) {
        drawer.value.showModal()
        open.value = true
        closeButton.value?.focus()
        revealCurrent()
    }
}
function closeMenu() {
    if (drawer.value instanceof HTMLDialogElement) drawer.value.close()
    open.value = false
}
function resizeMenu() {
    const inside = drawer.value?.contains(document.activeElement)
    closeMenu()
    wide.value = desktop.matches
    if (inside) void nextTick(() => content.value?.focus({preventScroll: true}))
}
function enterPage() {
    closeMenu()
    void nextTick(() => content.value?.focus({preventScroll: true}))
}
const menu = computed(() => auth.value ? navigation(auth.value) : [])
const activeLink = computed(() => selectedDestination(page.url))
const activeGroup = computed(() => menu.value.find(g => g.items.some(item => item.href === activeLink.value)))
const locationLabel = computed(() => activeGroup.value?.items.find(item => item.href === activeLink.value)?.label
    ?? ({'/perfil':'Mi perfil','/buscar':'Búsqueda'} as Record<string,string>)[currentPath.value])
const groupsKey = computed(() => auth.value ? 'tayka.sidebar.groups.' + auth.value.id : null)
const expanded = ref(new Set<string>())
watch([groupsKey, activeLink, () => activeGroup.value?.label], ([key, , label], [previousKey]) => {
    if (key !== previousKey) {
        let saved: unknown = null
        try {
            if (key) saved = JSON.parse(sessionStorage.getItem(key) ?? 'null')
        } catch {
            // La navegación funciona también sin almacenamiento o con preferencias dañadas.
        }
        expanded.value = restoredGroups(menu.value, saved)
    }
    if (label) expanded.value.add(label)
}, { immediate: true })

function toggleGroup(label: string) {
    if (expanded.value.has(label)) expanded.value.delete(label)
    else expanded.value.add(label)
    try {
        if (groupsKey.value) sessionStorage.setItem(groupsKey.value, JSON.stringify([...expanded.value]))
    } catch {
        // El layout de Inertia mantiene los grupos en memoria mientras se navega.
    }
}
watch([activeLink, wide, drawer, compact], () => {
    if (wide.value) revealCurrent()
    alignMenuLabels()
}, { flush: 'post' })
desktop.addEventListener('change', resizeMenu)
window.addEventListener('resize', alignMenuLabels)
onBeforeUnmount(() => {
    desktop.removeEventListener('change', resizeMenu)
    window.removeEventListener('resize', alignMenuLabels)
})
</script>
<template>
<div v-if="auth" class="min-h-screen" :class="compact ? 'lg:pl-18' : 'lg:pl-60'">
<a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-3 focus:text-brand focus:font-semibold">Saltar al contenido</a>
<component :is="wide ? 'div' : 'dialog'" id="menu-principal" ref="drawer"
    :aria-label="wide ? undefined : 'Navegación principal'" @close="open=false"
    :class="compact ? 'w-18' : 'w-60'"
    class="fixed inset-y-0 left-0 z-30 m-0 h-dvh max-h-none max-w-[95vw] bg-inverse p-0 text-on-inverse backdrop:bg-inverse/50">
<aside class="flex h-full flex-col text-[#c1d5db] [&_:focus-visible]:outline-mint">
<div class="flex items-center" :class="compact ? 'justify-center' : 'justify-between pr-2'">
<button v-if="!wide" ref="closeButton" type="button" class="ds-touch-target order-last grid size-10 shrink-0 place-items-center rounded-lg hover:bg-on-inverse/10" aria-label="Cerrar menú" @click="closeMenu"><X :size="20"/></button>
<Link href="/" @success="enterPage" aria-label="Tayka GRC" :class="{ 'pl-5': !compact }"
      class="flex items-center gap-2 text-on-inverse font-display tracking-tight font-bold text-[21px] py-4 [@media(min-width:64rem)_and_(max-height:879px)]:py-2.5">
    <img src="/tayka.svg" class="size-8" alt="">
    <template v-if="!compact">Tayka <span class="font-light text-on-inverse/90">GRC</span></template>
</Link>
</div>
<nav aria-label="Secciones" class="ds-sidebar-nav min-h-0 grow overflow-y-auto overscroll-contain pb-2"
    @pointerover="alignMenuLabels" @focusin="alignMenuLabels" @scroll.passive="alignMenuLabels"
    :class="compact ? '[scrollbar-gutter:stable_both-edges]' : 'px-3'">
    <div v-for="(group,index) in menu" :key="group.label || group.items[0].href"
         :class="{ 'mx-auto max-w-12': compact, 'mt-2 border-t border-on-inverse/15 pt-2': index > 0 && (compact || !group.label || !menu[index-1].label) }">
        <button v-if="group.icon && !compact" type="button"
            class="my-0.5 flex w-full items-center gap-3 rounded-lg px-3 py-2 lg:py-(--nav-item-padding) text-left font-medium hover:bg-on-inverse/10"
            :class="activeGroup === group ? 'text-mint' : 'text-on-inverse'"
            :aria-expanded="expanded.has(group.label)" :aria-controls="'destinos-'+index"
            @click="toggleGroup(group.label)">
            <component :is="group.icon" :size="17" aria-hidden="true"/>
            {{ group.label }}
            <ChevronDown :size="15" class="ml-auto" :class="{'-rotate-90':!expanded.has(group.label)}" aria-hidden="true"/>
        </button>
        <div v-show="!group.label || compact || expanded.has(group.label)" :id="'destinos-'+index"
             :class="{'ml-5 border-l border-on-inverse/20 pl-2':group.label && !compact}">
            <Link v-for="item in group.items" :key="item.href" :href="scopeHref(item.href,scopeFrom(page.url))" @success="enterPage"
                :aria-current="activeLink===item.href ? 'page' : undefined"
                class="group relative my-0.5 flex items-center gap-3 rounded-lg py-2.5 font-medium hover:bg-on-inverse/10 lg:py-(--nav-item-padding)"
                :class="[compact ? 'justify-center focus-visible:-outline-offset-2' : 'px-3', { 'bg-nav-active text-on-inverse before:absolute before:left-1 before:h-4 before:border-l-[3px] before:border-mint':activeLink===item.href }]">
                <component v-if="!group.label || compact" :is="item.icon" :size="compact ? 19 : 17" aria-hidden="true" />
                <span :class="compact ? 'pointer-events-none fixed top-(--label-y) left-20 z-40 -translate-y-1/2 rounded-lg bg-inverse px-3 py-1.5 text-on-inverse opacity-0 shadow-lg group-hover:opacity-(--label-opacity) group-focus-visible:opacity-(--label-opacity)' : undefined">{{ item.label }}</span>
                <span v-if="item.href==='/bandeja' && auth.unread" :class="compact ? 'absolute top-0.5 right-2 size-2 rounded-full bg-sun' : 'ml-auto text-xs text-on-inverse/90'">
                    <span :class="{ 'sr-only': compact }">{{auth.unread}}</span>
                </span>
            </Link>
        </div>
    </div>
</nav>
<div class="flex items-center gap-1 border-t border-on-inverse/10 p-3 [@media(min-width:64rem)_and_(max-height:879px)]:py-1" :class="{ 'flex-col': compact }">
    <Link href="/perfil" title="Mi perfil" :aria-current="currentPath === '/perfil' ? 'page' : undefined"
        :aria-label="compact ? 'Mi perfil' : undefined" :class="compact ? 'p-1.5' : 'p-2'"
        class="relative flex min-w-0 grow items-center gap-2.5 rounded-lg hover:bg-on-inverse/10 aria-[current=page]:bg-nav-active aria-[current=page]:before:absolute aria-[current=page]:before:left-0.5 aria-[current=page]:before:h-4 aria-[current=page]:before:border-l-[3px] aria-[current=page]:before:border-mint" @success="enterPage">
        <span class="sr-only">Mi perfil</span>
        <img v-if="auth.photo" :src="auth.photo" alt="" class="size-9 shrink-0 rounded-full object-cover">
        <span v-else class="grid size-9 shrink-0 place-items-center rounded-full bg-teal-100 font-semibold uppercase text-teal-900">{{auth.name[0]}}</span>
        <span v-if="!compact" class="min-w-0 grow">
            <span class="line-clamp-2 text-sm font-medium wrap-anywhere text-on-inverse">{{auth.name}}</span>
            <span class="block truncate text-xs capitalize">{{auth.roles.join(', ')||'Usuario'}}</span>
        </span>
        <Settings v-if="!compact" :size="16" class="shrink-0" aria-hidden="true" />
    </Link>
    <button class="ds-touch-target grid size-10 shrink-0 place-items-center rounded-lg hover:bg-on-inverse/10" @click="router.post('/logout')" aria-label="Cerrar sesión" title="Cerrar sesión"><LogOut :size="18"/></button>
</div>
</aside>
</component>
<header class="ds-toolbar relative h-17 bg-white border-b border-slate-200 flex items-center px-1 min-[375px]:px-3 sm:px-5 lg:px-9 gap-1 min-[375px]:gap-1.5 sm:gap-3 lg:gap-4">
<TButton v-if="wide" variant="ghost" class="size-10 shrink-0 px-0!" :title="toggleLabel" :aria-label="toggleLabel"
         aria-controls="menu-principal" :aria-expanded="!compact" @click="toggleSidebar">
    <template #icon><component :is="compact ? PanelLeftOpen : PanelLeftClose" class="size-5!" /></template>
</TButton>
<button v-else @click="showMenu" aria-label="Abrir menú" aria-controls="menu-principal" :aria-expanded="open" aria-haspopup="dialog" class="grid size-10 shrink-0 place-items-center rounded-lg hover:bg-soft"><PanelLeft :size="19"/></button>
<nav v-if="locationLabel" aria-label="Ubicación actual" class="mr-auto hidden min-w-0 items-center gap-2 text-muted lg:flex">
    <template v-if="activeGroup?.label">{{ activeGroup.label }}<ChevronRight :size="15" aria-hidden="true"/></template>
    <span class="truncate font-semibold text-ink">{{ locationLabel }}</span>
</nav>
<WorkspaceSearch :auth="auth" @navigate="enterPage" />
<AppearanceMenu />
<NotificationBell :unread="auth.unread" /></header>
<main id="contenido" ref="content" tabindex="-1" class="min-w-0 focus:outline-none [&_h1]:wrap-anywhere [&_h2]:wrap-anywhere [&_p]:wrap-anywhere p-4 md:p-8 mx-auto"
      :class="compact ? 'max-w-[1920px]' : 'max-w-[1640px]'">
<div role="alert" v-if="Object.keys(page.props.errors??{}).length" class="mb-5 rounded-lg bg-danger-soft text-danger p-4">{{Object.values(page.props.errors).join(' · ')}}</div>
<div v-if="page.props.success" role="status" class="mb-5 rounded-lg bg-teal-50 text-teal-800 p-4">{{page.props.success}}</div>
<slot/>
</main>
</div>
<slot v-else/>
</template>
