<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import { BookOpen, ChevronRight, Download, Menu } from 'lucide-vue-next'
import { nextTick, onMounted, onUnmounted, ref, shallowRef } from 'vue'
import GuideNav from '../Design/GuideNav.vue'
import GuideSearch from '../Design/GuideSearch.vue'
import { sections } from '../Design/navigation'
import { downloadTokens } from '../Design/tokens'

const current = () => sections.find(section => section.id === location.hash.slice(1)) ?? sections[0]
const section = shallowRef(current())
const menu = ref<HTMLDialogElement>()
const content = ref<HTMLElement>()
async function navigate() {
    menu.value?.close()
    section.value = current()
    await nextTick()
    window.scrollTo(0, 0)
    content.value?.querySelector('h1')?.focus({ preventScroll: true })
}

onMounted(() => window.addEventListener('hashchange', navigate))
onUnmounted(() => window.removeEventListener('hashchange', navigate))
</script>

<template>
    <Head :title="section.id === 'inicio' ? 'Sistema de diseño' : section.name + ' · Sistema de diseño'" />
    <div class="min-h-screen lg:pl-[248px]">
        <a href="#contenido" @click.prevent="content?.focus()" class="sr-only focus:not-sr-only focus:fixed focus:z-50 focus:bg-white focus:p-4">Saltar al contenido</a>
        <aside class="fixed inset-y-0 left-0 hidden w-[248px] border-r border-line lg:block"><GuideNav :active="section.id" /></aside>
        <dialog ref="menu" class="m-0 h-dvh max-h-none w-72 text-ink backdrop:bg-ink/45" aria-label="Menú de navegación"
                @click.self="menu?.close()">
            <GuideNav :active="section.id" @close="menu?.close()" />
        </dialog>
        <header class="border-b border-line bg-white">
            <div class="mx-auto flex h-16 max-w-[1280px] items-center gap-2 px-4 sm:h-[72px] sm:gap-4 sm:px-7 xl:px-10">
                <button class="rounded-lg p-2 hover:bg-soft lg:hidden" aria-label="Abrir menú" aria-haspopup="dialog" @click="menu?.showModal()"><Menu :size="20"/></button>
                <a href="#inicio" class="flex shrink-0 items-center gap-2 text-[13px] font-medium text-muted hover:text-brand">
                    <BookOpen :size="18" class="hidden sm:block" aria-hidden="true" />Sistema de diseño
                </a>
                <ChevronRight :size="15" class="hidden text-slate-400 md:block" aria-hidden="true" />
                <span class="hidden truncate text-[13px] font-semibold md:block">{{ section.name }}</span>
                <div class="ml-auto flex items-center gap-1 sm:gap-4">
                    <GuideSearch />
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
