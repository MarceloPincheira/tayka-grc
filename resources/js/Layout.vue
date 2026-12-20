<script setup lang="ts">
import {ref,computed,onBeforeUnmount,nextTick} from 'vue'
import {Link,usePage,router} from '@inertiajs/vue3'
import {PanelLeft,LayoutDashboard,Network,FileCheck2,ChartNoAxesCombined,ClipboardCheck,ShieldAlert,Landmark,Archive,UsersRound,ContactRound,MessageSquareText,Search,Bell,LogOut,BookOpenCheck,FileSpreadsheet,KeyRound,ScrollText,X} from 'lucide-vue-next'
const page=usePage()
const auth=computed(()=>page.props.auth as {roles:string[],name:string,unread:number,nav:string[]}|null)
const query=ref('')
const desktop = window.matchMedia('(min-width: 64rem)')
const wide = ref(desktop.matches)
const open = ref(false)
const drawer = ref<HTMLDialogElement | HTMLDivElement>()
const content = ref<HTMLElement>()
const closeButton = ref<HTMLButtonElement>()

function showMenu() {
    if (drawer.value instanceof HTMLDialogElement) {
        drawer.value.showModal()
        open.value = true
        closeButton.value?.focus()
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
desktop.addEventListener('change', resizeMenu)
onBeforeUnmount(() => desktop.removeEventListener('change', resizeMenu))
const links=[
 ['Resumen','/',LayoutDashboard],['Bandeja','/bandeja',Bell],['Inventario','/inventario',Archive],
 ['Controles','/controles',BookOpenCheck],['Evidencias','/evidencias',FileCheck2],['Riesgos','/riesgos',ChartNoAxesCombined],['Acciones','/acciones',ClipboardCheck],['Incidentes','/incidentes',ShieldAlert],['Auditorías','/auditorias',ScrollText],['Comité','/comite',Landmark],['Terceros','/terceros',ContactRound],['Comunicaciones','/comunicaciones',MessageSquareText],['Excel','/intercambio',FileSpreadsheet],['Organización','/organizacion',Network],['Accesos','/accesos',KeyRound],['Bitácora','/bitacora',UsersRound]
] as const
const menu=computed(()=>links.filter(([,path])=>auth.value?.nav.includes(path)))
</script>
<template>
<div v-if="auth" class="min-h-screen lg:pl-60">
<a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-3 focus:text-brand focus:font-semibold">Saltar al contenido</a>
<component :is="wide ? 'div' : 'dialog'" id="menu-principal" ref="drawer"
    :aria-label="wide ? undefined : 'Navegación principal'" @close="open=false" @click.self="closeMenu"
    class="fixed inset-y-0 left-0 z-30 m-0 h-dvh max-h-none w-60 max-w-[95vw] bg-ink p-0 text-teal-50 backdrop:bg-ink/50">
<aside class="flex h-full flex-col text-[#c1d5db] [&_:focus-visible]:outline-mint">
<div class="flex items-center justify-between pr-2">
<button v-if="!wide" ref="closeButton" type="button" class="order-last grid size-10 shrink-0 place-items-center rounded-lg hover:bg-white/10" aria-label="Cerrar menú" @click="closeMenu"><X :size="20"/></button>
<Link href="/" @success="enterPage" class="flex items-center gap-2 text-white font-display tracking-tight font-bold text-[21px] py-6 pl-5"><img src="/tayka.svg" class="size-8" alt=""> Tayka <span class="font-light text-teal-100">GRC</span></Link>
</div>
<nav aria-label="Secciones" class="overflow-y-auto grow px-3 pb-6"><template v-for="[label,path,icon] in menu" :key="path">
<div v-if="['/inventario','/organizacion'].includes(path)" class="px-3 text-[10px] font-semibold tracking-widest uppercase text-teal-100/80 mt-5 mb-2">{{path==='/inventario'?'Gestión':'Administración'}}</div>
<Link :href="path" @success="enterPage" :aria-current="page.url.split('?')[0]===path ? 'page' : undefined" class="flex gap-3 items-center px-3 py-2.5 rounded-lg my-0.5 hover:bg-white/10 font-medium" :class="{'bg-teal-700/70 text-white':page.url.split('?')[0]===path}"><component :is="icon" :size="17"/> {{label}}<span class="ml-auto text-xs text-teal-100" v-if="path==='/bandeja' && auth.unread">{{auth.unread}}</span></Link>
</template></nav>
<div class="border-t border-white/10 p-5 flex gap-3 items-center"><span class="bg-teal-100 text-teal-900 rounded-full grid place-items-center size-9 font-semibold">{{auth.name[0]}}</span><div class="min-w-0 grow"><p class="truncate text-white font-medium">{{auth.name}}</p><p class="text-xs capitalize truncate">{{auth.roles.join(', ')||'Usuario'}}</p></div><button class="grid size-10 shrink-0 place-items-center rounded-lg hover:bg-white/10" @click="router.post('/logout')" aria-label="Cerrar sesión" title="Cerrar sesión"><LogOut :size="18"/></button></div>
</aside>
</component>
<header class="h-17 bg-white border-b border-slate-200 flex items-center px-5 lg:px-9 gap-4"><button v-if="!wide" @click="showMenu" aria-label="Abrir menú" aria-controls="menu-principal" :aria-expanded="open" aria-haspopup="dialog" class="grid size-10 shrink-0 place-items-center rounded-lg hover:bg-soft"><PanelLeft :size="19"/></button>
<form role="search" class="flex min-w-0 items-center flex-1 gap-2" @submit.prevent="query.trim().length>=2 && router.get('/buscar',{q:query})"><Search class="text-slate-400" :size="18"/><input v-model="query" type="search" aria-label="Buscar en Tayka" placeholder="Buscar en Tayka…" minlength="2" maxlength="100" required class="min-w-0 w-full px-1 max-w-md"/></form>
<Link href="/bandeja" aria-label="Bandeja" class="relative grid size-10 place-items-center"><Bell :size="20"/><span v-if="auth.unread" class="absolute size-2 right-2 top-2 rounded-full bg-teal-500"/></Link></header>
<main id="contenido" ref="content" tabindex="-1" class="min-w-0 focus:outline-none [&_h1]:wrap-anywhere [&_h2]:wrap-anywhere [&_p]:wrap-anywhere p-4 md:p-8 max-w-[1640px] mx-auto">
<div role="alert" v-if="Object.keys(page.props.errors??{}).length" class="mb-5 rounded-lg bg-red-50 text-red-800 p-4">{{Object.values(page.props.errors).join(' · ')}}</div>
<div v-if="page.props.success" role="status" class="mb-5 rounded-lg bg-teal-50 text-teal-800 p-4">{{page.props.success}}</div>
<slot/>
</main>
</div>
<slot v-else/>
</template>
