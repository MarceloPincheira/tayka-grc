<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3'
import { BookOpen, ChevronRight, Download, Menu, Moon } from 'lucide-vue-next'
import { nextTick, onBeforeMount, onBeforeUnmount, ref, shallowRef } from 'vue'
import GuideNav from '../Design/GuideNav.vue'
import AccessibilityDialog from '../Design/AccessibilityDialog.vue'
import GuideSearch from '../Design/GuideSearch.vue'
import { sections } from '../Design/navigation'
import { downloadTokens, refreshGuideColors } from '../Design/tokens'

const current = () => sections.find(section => section.id === location.hash.slice(1)) ?? sections[0]
const section = shallowRef(current())
const menu = ref<HTMLDialogElement>()
const content = ref<HTMLElement>()
const dark = ref(false)

function applyTheme(enabled: boolean) {
    dark.value = enabled
    if (enabled) document.documentElement.dataset.designTheme = 'dark'
    else delete document.documentElement.dataset.designTheme
    refreshGuideColors()
}

function readTheme() {
    applyTheme(new URLSearchParams(location.search).get('tema') === 'oscuro')
}

function toggleTheme() {
    const url = new URL(location.href)
    if (dark.value) url.searchParams.delete('tema')
    else url.searchParams.set('tema', 'oscuro')
    // Inertia usa su URL actual al seguir los enlaces con fragmento de la guía.
    router.replace({
        url: url.pathname + url.search + url.hash,
        preserveState: true,
        preserveScroll: true,
        onSuccess: readTheme,
    })
}

async function navigate() {
    menu.value?.close()
    section.value = current()
    await nextTick()
    window.scrollTo(0, 0)
    content.value?.querySelector('h1')?.focus({ preventScroll: true })
}

onBeforeMount(() => {
    readTheme()
    window.addEventListener('hashchange', navigate)
    window.addEventListener('popstate', readTheme)
})
onBeforeUnmount(() => {
    window.removeEventListener('hashchange', navigate)
    window.removeEventListener('popstate', readTheme)
    applyTheme(false)
})
</script>

<template>
    <Head :title="section.id === 'inicio' ? 'Sistema de diseño' : section.name + ' · Sistema de diseño'" />
    <div class="min-h-screen lg:pl-[248px]">
        <a href="#contenido" @click.prevent="content?.focus()" class="sr-only focus:not-sr-only focus:fixed focus:z-50 focus:bg-white focus:p-4">Saltar al contenido</a>
        <aside class="fixed inset-y-0 left-0 hidden w-[248px] border-r border-line lg:block"><GuideNav :active="section.id" /></aside>
        <dialog ref="menu" class="m-0 h-dvh max-h-none w-72 text-ink backdrop:bg-inverse/45" aria-label="Menú de navegación">
            <GuideNav :active="section.id" @close="menu?.close()" />
        </dialog>
        <header class="ds-toolbar border-b border-line bg-white">
            <div class="mx-auto flex h-16 max-w-[1280px] items-center gap-2 px-4 sm:h-[72px] sm:px-7 xl:px-10 2xl:gap-4">
                <button class="rounded-lg p-2 hover:bg-soft lg:hidden" aria-label="Abrir menú" aria-haspopup="dialog" @click="menu?.showModal()"><Menu :size="20"/></button>
                <a href="#inicio" class="hidden min-w-0 items-center gap-2 text-[13px] font-medium text-muted hover:text-brand min-[412px]:flex">
                    <BookOpen :size="18" class="hidden shrink-0 sm:block" aria-hidden="true" /><span class="truncate">Sistema de diseño</span>
                </a>
                <ChevronRight :size="15" class="hidden text-slate-400 min-[832px]:block" aria-hidden="true" />
                <span class="hidden shrink-0 text-[13px] font-semibold min-[832px]:block">{{ section.name }}</span>
                <div class="ml-auto flex shrink-0 items-center gap-1 2xl:gap-3">
                    <GuideSearch />
                    <AccessibilityDialog />
                    <button type="button" aria-label="Modo oscuro" :aria-pressed="dark"
                        :title="dark ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'"
                        class="flex h-11 min-w-11 items-center justify-center gap-2 rounded-lg px-2 text-[13px] font-semibold text-muted hover:bg-soft hover:text-ink aria-pressed:text-brand motion-safe:transition-colors"
                        @click="toggleTheme">
                        <Moon :size="17" aria-hidden="true" :class="{ 'fill-current': dark }" />
                        <span class="hidden min-[1120px]:block">Modo oscuro</span>
                        <span aria-hidden="true" class="hidden h-5 w-9 rounded-full p-0.5 sm:block" :class="dark ? 'bg-brand' : 'bg-muted'">
                            <span class="block size-4 rounded-full motion-safe:transition-transform" :class="dark ? 'translate-x-4 bg-on-brand' : 'bg-white'"></span>
                        </span>
                    </button>
                    <button type="button" aria-label="Descargar tokens" title="Descargar tokens en JSON"
                        class="flex h-10 items-center gap-2 rounded-lg border border-line bg-white px-2.5 text-[13px] font-semibold hover:bg-soft sm:px-3.5"
                        @click="downloadTokens">
                        <Download :size="16" aria-hidden="true" /><span class="hidden xl:block">Descargar tokens</span>
                    </button>
                </div>
            </div>
        </header>
        <main ref="content" id="contenido" tabindex="-1" class="mx-auto max-w-[1280px] px-4 py-5 focus:outline-none sm:px-7 sm:py-8 xl:px-10">
            <div v-if="section.id !== 'inicio'" class="mb-6">
                <h1 tabindex="-1" class="font-display text-[32px] leading-10 font-extrabold focus:outline-none">{{ section.name }}</h1>
                <p class="mt-2 max-w-2xl text-[15px] leading-6 text-muted">{{ section.description }}</p>
            </div>
            <component :is="section.view" v-bind="section.id === 'inicio' ? { sections } : {}" />
        </main>
    </div>
</template>
