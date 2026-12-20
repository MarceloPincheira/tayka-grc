<script setup lang="ts">
import {ref,computed,onBeforeUnmount,nextTick,watch} from 'vue'
import {Link,usePage,router} from '@inertiajs/vue3'
import {PanelLeft,PanelLeftClose,PanelLeftOpen,LayoutDashboard,Network,FileCheck2,ChartNoAxesCombined,ClipboardCheck,ShieldAlert,Landmark,Archive,UsersRound,ContactRound,MessageSquareText,Search,Bell,LogOut,BookOpenCheck,FileSpreadsheet,KeyRound,ScrollText,Settings,X,Library} from 'lucide-vue-next'
import TButton from './Design/TButton.vue'
import NotificationBell from './Pages/Workspace/NotificationBell.vue'
const page=usePage()
const auth=computed(()=>page.props.auth as {roles:string[],name:string,photo:string|null,unread:number,nav:string[]}|null)
const currentPath = computed(() => page.url.split(/[?#]/)[0])
const query = ref('')
watch(() => page.url, url => {
    query.value = currentPath.value === '/buscar' ? new URL(url, window.location.origin).searchParams.get('q') ?? '' : ''
}, { immediate: true })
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
watch([currentPath, wide, drawer, compact], () => {
    if (wide.value) revealCurrent()
}, { flush: 'post' })
desktop.addEventListener('change', resizeMenu)
onBeforeUnmount(() => desktop.removeEventListener('change', resizeMenu))
const links=[
 ['Resumen','/',LayoutDashboard],['Bandeja','/bandeja',Bell],['Inventario','/inventario',Archive],
 ['Controles','/controles',BookOpenCheck],['Evidencias','/evidencias',FileCheck2],['Biblioteca','/evidencias?view=lecturas',Library],['Riesgos','/riesgos',ChartNoAxesCombined],['Acciones','/acciones',ClipboardCheck],['Incidentes','/incidentes',ShieldAlert],['Auditorías','/auditorias',ScrollText],['Comité','/comite',Landmark],['Terceros','/terceros',ContactRound],['Comunicaciones','/comunicaciones',MessageSquareText],['Excel','/intercambio',FileSpreadsheet],['Organización','/organizacion',Network],['Accesos','/accesos',KeyRound],['Bitácora','/bitacora',UsersRound]
] as const
const menu=computed(()=>links.filter(([,path])=>auth.value?.nav.includes(path.split('?')[0])))
const activeLink=computed(()=>{
    const view = new URL(page.url, window.location.origin).searchParams.get('view')
    return currentPath.value==='/evidencias' && (view==='lecturas'||view==='documentos') ? '/evidencias?view=lecturas' : currentPath.value
})
</script>
<template>
<div v-if="auth" class="min-h-screen" :class="compact ? 'lg:pl-18' : 'lg:pl-60'">
<a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-3 focus:text-brand focus:font-semibold">Saltar al contenido</a>
<component :is="wide ? 'div' : 'dialog'" id="menu-principal" ref="drawer"
    :aria-label="wide ? undefined : 'Navegación principal'" @close="open=false"
    :class="compact ? 'w-18' : 'w-60'"
    class="fixed inset-y-0 left-0 z-30 m-0 h-dvh max-h-none max-w-[95vw] bg-ink p-0 text-teal-50 backdrop:bg-ink/50">
<aside class="flex h-full flex-col text-[#c1d5db] [&_:focus-visible]:outline-mint">
<div class="flex items-center" :class="compact ? 'justify-center' : 'justify-between pr-2'">
<button v-if="!wide" ref="closeButton" type="button" class="order-last grid size-10 shrink-0 place-items-center rounded-lg hover:bg-white/10" aria-label="Cerrar menú" @click="closeMenu"><X :size="20"/></button>
<Link href="/" @success="enterPage" aria-label="Tayka GRC" :class="{ 'pl-5': !compact }"
      class="flex items-center gap-2 text-white font-display tracking-tight font-bold text-[21px] py-4 [@media(min-width:64rem)_and_(max-height:879px)]:py-2.5">
    <img src="/tayka.svg" class="size-8" alt="">
    <template v-if="!compact">Tayka <span class="font-light text-teal-100">GRC</span></template>
</Link>
</div>
<nav aria-label="Secciones" class="overflow-y-auto overscroll-contain grow px-3 pb-1"><template v-for="[label,path,icon] in menu" :key="path">
<template v-if="['/inventario','/organizacion'].includes(path)">
    <div v-if="compact" class="mx-2 my-1.5 border-t border-white/20"></div>
    <div v-else class="px-3 text-[10px] font-semibold tracking-widest uppercase text-teal-100/80 mt-3 mb-1 [@media(min-width:64rem)_and_(max-height:879px)]:mt-1">{{path==='/inventario'?'Gestión':'Administración'}}</div>
</template>
<Link :href="path" @success="enterPage" :aria-current="activeLink===path ? 'page' : undefined"
      class="group relative flex gap-3 items-center py-2.5 lg:py-2 [@media(min-width:64rem)_and_(min-height:760px)_and_(max-height:879px)]:py-1.5 [@media(min-width:64rem)_and_(max-height:759px)]:py-1 rounded-lg my-0.5 hover:bg-white/10 font-medium"
      :class="[compact ? 'justify-center' : 'px-3', { 'bg-teal-700/70 text-white':activeLink===path }]">
    <span v-if="compact && activeLink === path" class="absolute left-1 h-4 w-0.5 rounded-full bg-mint"></span>
    <component :is="icon" :size="compact ? 19 : 17" aria-hidden="true" />
    <span :class="compact ? 'pointer-events-none fixed left-20 z-40 rounded-lg bg-ink px-3 py-1.5 text-white opacity-0 shadow-lg group-hover:opacity-100 group-focus-visible:opacity-100' : undefined">{{label}}</span>
    <span v-if="path==='/bandeja' && auth.unread" :class="compact ? 'absolute top-0.5 right-2 size-2 rounded-full bg-sun' : 'ml-auto text-xs text-teal-100'">
        <span :class="{ 'sr-only': compact }">{{auth.unread}}</span>
    </span>
</Link>
</template></nav>
<div class="flex items-center gap-1 border-t border-white/10 p-3 [@media(min-width:64rem)_and_(max-height:879px)]:py-1" :class="{ 'flex-col': compact }">
    <Link href="/perfil" title="Mi perfil" :aria-current="currentPath === '/perfil' ? 'page' : undefined"
        :aria-label="compact ? 'Mi perfil' : undefined" :class="compact ? 'p-1.5' : 'p-2'"
        class="flex min-w-0 grow items-center gap-2.5 rounded-lg hover:bg-white/10 aria-[current=page]:bg-teal-700/70" @success="enterPage">
        <span class="sr-only">Mi perfil</span>
        <img v-if="auth.photo" :src="auth.photo" alt="" class="size-9 shrink-0 rounded-full object-cover">
        <span v-else class="grid size-9 shrink-0 place-items-center rounded-full bg-teal-100 font-semibold uppercase text-teal-900">{{auth.name[0]}}</span>
        <span v-if="!compact" class="min-w-0 grow">
            <span class="line-clamp-2 text-sm font-medium wrap-anywhere text-white">{{auth.name}}</span>
            <span class="block truncate text-xs capitalize">{{auth.roles.join(', ')||'Usuario'}}</span>
        </span>
        <Settings v-if="!compact" :size="16" class="shrink-0" aria-hidden="true" />
    </Link>
    <button class="grid size-10 shrink-0 place-items-center rounded-lg hover:bg-white/10" @click="router.post('/logout')" aria-label="Cerrar sesión" title="Cerrar sesión"><LogOut :size="18"/></button>
</div>
</aside>
</component>
<header class="h-17 bg-white border-b border-slate-200 flex items-center px-5 lg:px-9 gap-4">
<TButton v-if="wide" variant="ghost" class="size-10 shrink-0 px-0!" :title="toggleLabel" :aria-label="toggleLabel"
         aria-controls="menu-principal" :aria-expanded="!compact" @click="toggleSidebar">
    <template #icon><component :is="compact ? PanelLeftOpen : PanelLeftClose" class="size-5!" /></template>
</TButton>
<button v-else @click="showMenu" aria-label="Abrir menú" aria-controls="menu-principal" :aria-expanded="open" aria-haspopup="dialog" class="grid size-10 shrink-0 place-items-center rounded-lg hover:bg-soft"><PanelLeft :size="19"/></button>
<form role="search" class="mr-auto flex min-w-0 max-w-lg flex-1 items-center gap-1 rounded-lg border border-transparent bg-soft px-1 focus-within:border-brand focus-within:bg-white focus-within:ring-2 focus-within:ring-brand/20"
    @submit.prevent="query.trim().length>=2 && router.get('/buscar',{q:query.trim()})">
    <input v-model="query" type="search" aria-label="Buscar en Tayka" placeholder="Buscar en Tayka…" minlength="2" maxlength="100" required
        class="h-10 min-w-0 flex-1 px-2 text-base placeholder:text-muted focus:outline-none sm:text-sm"/>
    <button type="submit" class="grid size-9 shrink-0 place-items-center rounded-md text-brand hover:bg-teal-50" aria-label="Buscar" title="Buscar"><Search :size="18" aria-hidden="true"/></button>
</form>
<NotificationBell :unread="auth.unread" /></header>
<main id="contenido" ref="content" tabindex="-1" class="min-w-0 focus:outline-none [&_h1]:wrap-anywhere [&_h2]:wrap-anywhere [&_p]:wrap-anywhere p-4 md:p-8 max-w-[1640px] mx-auto">
<div role="alert" v-if="Object.keys(page.props.errors??{}).length" class="mb-5 rounded-lg bg-red-50 text-red-800 p-4">{{Object.values(page.props.errors).join(' · ')}}</div>
<div v-if="page.props.success" role="status" class="mb-5 rounded-lg bg-teal-50 text-teal-800 p-4">{{page.props.success}}</div>
<slot/>
</main>
</div>
<slot v-else/>
</template>
