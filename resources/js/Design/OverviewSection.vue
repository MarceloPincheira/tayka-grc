<script setup lang="ts">
import { ArrowUpRight, ArrowRight, Palette, Type, Copy, Check } from 'lucide-vue-next'
import { guideColors as colors } from './tokens'
import { useCopy } from './useCopy'
import type { Component } from 'vue'

defineProps<{ sections: { id: string, name: string, group: string, icon: Component }[] }>()
const { copy, copied, failed } = useCopy()
const swatches = { ink: 'Tinta', brand: 'Verde', mint: 'Menta', sun: 'Sol', coral: 'Coral' }
</script>

<template>
    <div class="grid gap-5 xl:gap-6">
        <section class="relative isolate overflow-hidden rounded-2xl bg-inverse px-6 py-9 text-on-inverse sm:px-10 sm:py-11">
            <svg viewBox="0 0 660 260" aria-hidden="true" class="absolute inset-y-0 right-0 -z-10 h-full opacity-20 min-[900px]:opacity-100 lg:opacity-30 min-[1200px]:opacity-100">
                <defs>
                    <radialGradient id="sky"><stop stop-color="#13bc9d" stop-opacity=".5"/><stop offset="1" stop-color="var(--color-inverse)" stop-opacity="0"/></radialGradient>
                    <linearGradient id="fade"><stop offset=".36" stop-color="var(--color-inverse)"/><stop offset="1" stop-color="var(--color-inverse)" stop-opacity="0"/></linearGradient>
                    <linearGradient id="sun" x2="0" y2="1"><stop stop-color="#fff6cc"/><stop offset="1" stop-color="#5bdec2"/></linearGradient>
                </defs>
                <circle cx="455" cy="125" r="320" fill="url(#sky)"/>
                <circle cx="455" cy="124" r="69" fill="url(#sun)"/>
                <circle v-for="r in [84,101,121]" :key="r" cx="455" cy="124" :r="r" stroke="#92ffe3" stroke-opacity=".17" fill="none"/>
                <g v-for="i in 37" :key="i" :transform="'translate('+ (i*113%640) +' '+(i*i*31%134)+')'">
                    <circle :r="i%3===0 ? 1.3 : .7" fill="#a9ffe8" opacity=".6"/>
                </g>
                <path d="M0 196 Q180 185 295 124 T515 150 T680 88 V300 H0Z" fill="#116560"/>
                <path v-for="i in 30" :key="i" :d="'M0 196 Q180 185 295 '+(123+i*4)+' T515 '+(150+i*2)+' T680 '+(88+i*5)" stroke="#54cbb6" stroke-opacity=".6" stroke-width=".85" fill="none"/>
                <path d="M0 224 Q160 135 320 172 C475 213 502 43 680 85 V300 H0Z" fill="#0e5258"/>
                <path v-for="i in 38" :key="i" :d="'M0 224 Q160 135 320 '+(169+i*4)+' C475 '+(210+i*6)+' 502 '+(40+i*3)+' 680 '+(81+i*5)" stroke="#70ebca" stroke-width="1" stroke-opacity=".64" fill="none"/>
                <path d="M0 212 C165 230 230 101 388 186 S580 169 680 158 V300 H0Z" fill="#0a3544"/>
                <path v-for="i in 29" :key="i" :d="'M0 212 C165 230 230 '+(98+i*3)+' 388 '+(182+i*5)+' S580 '+(166+i*2)+' 680 '+(155+i*5)" fill="none" stroke="#58cbb0" stroke-width="1" stroke-opacity=".55"/>
                <rect width="382" height="260" fill="url(#fade)"/>
            </svg>
            <div class="flex items-center gap-3 text-[11px] font-bold tracking-[.18em] text-[#8cedd3]"><span class="h-px w-7 bg-mint"></span>TAYKA GRC</div>
            <h1 tabindex="-1" class="mt-3 text-3xl font-extrabold tracking-[-.045em] focus:outline-none sm:text-[42px] sm:leading-tight xl:text-5xl">Sistema de diseño</h1>
            <p class="mt-3 max-w-[26rem] text-[15px] leading-6 text-on-inverse/95">Fundamentos, componentes y patrones para construir las interfaces de Tayka GRC.</p>
        </section>
        <div class="grid gap-5 md:grid-cols-2 xl:gap-6">
            <section class="ds-panel @container">
                <h2><a href="#colores" class="ds-title flex items-center gap-2.5 hover:text-brand"><Palette :size="20" class="text-brand"/>Paleta de colores<ArrowUpRight class="ml-auto text-muted" :size="18"/></a></h2>
                <div class="mt-5 grid grid-cols-2 gap-3 @xs:grid-cols-3 @sm:grid-cols-5">
                    <button v-for="(name,key) in swatches" :key="key" class="group min-w-0 text-left wrap-anywhere" @click="copy(colors[key])">
                        <span class="sr-only">Copiar </span>
                        <span class="grid h-20 place-items-center rounded-lg" :style="{backgroundColor: colors[key]}">
                            <span class="grid size-8 place-items-center rounded-lg bg-white transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100" :class="copied === colors[key] ? 'opacity-100' : 'opacity-0'">
                                <Check v-if="copied === colors[key]" :size="16"/><Copy v-else :size="16"/>
                            </span>
                        </span>
                        <span class="mt-3 block text-sm font-semibold">{{ name }}</span>
                        <span class="block text-xs text-muted">{{ colors[key] }}</span>
                    </button>
                </div>
                <span role="status" :class="failed ? 'mt-2 block text-xs text-muted' : 'sr-only'">{{ failed ? 'Copia manualmente ' + failed : copied ? 'Copiado ' + copied : '' }}</span>
            </section>
            <section class="ds-panel">
                <h2><a href="#tipografia" class="ds-title flex items-center gap-2.5 hover:text-brand"><Type :size="20" class="text-brand"/>Tipografía<ArrowUpRight class="ml-auto text-muted" :size="18"/></a></h2>
                <div class="mt-4 grid grid-cols-2 divide-x divide-line">
                    <div v-for="(name,i) in ['Manrope','Inter']" :key="name" :class="i ? 'pl-6' : ''">
                        <div class="text-[58px] leading-[1.35] tracking-[-.06em]" :class="i ? 'font-sans' : 'font-display font-extrabold'">Aa</div>
                        <p class="mt-2 text-sm font-semibold">{{ name }}</p>
                        <p class="text-xs leading-5 text-muted">{{ i ? 'Texto y datos' : 'Títulos' }}</p>
                    </div>
                </div>
            </section>
        </div>
        <section v-for="group in ['Componentes','Patrones']" :key="group">
            <h2 class="mb-3 flex items-center gap-2 text-xl font-bold">{{ group }}</h2>
            <div class="grid gap-3 sm:grid-cols-2" :class="group === 'Componentes' && 'xl:grid-cols-3'">
                <a v-for="item in sections.filter(s=>s.group===group)" :key="item.id" :href="'#'+item.id"
                    class="group flex items-center gap-3 rounded-xl border border-line bg-white p-4 font-semibold hover:border-brand hover:shadow-sm">
                    <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-teal-50 text-brand"><component :is="item.icon" :size="20"/></span>
                    {{ item.name }}<ArrowRight :size="16" class="ml-auto text-muted group-hover:text-brand"/>
                </a>
            </div>
        </section>
    </div>
</template>
