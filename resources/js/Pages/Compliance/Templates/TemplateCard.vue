<script setup lang="ts">
import { computed } from 'vue'
import { Copy, History, Pencil, ArrowUpRight } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import { documentKinds } from '../types'
import type { Template } from './template'

const props = defineProps<{ item: Template; officer: boolean }>()
defineEmits<{ use: []; preview: []; edit: []; copy: []; history: [] }>()
const headings = computed(() => props.item.body.content?.filter(n => n.type === 'heading')
    .slice(0,3).map(n => n.content?.map(s => s.text).join('')) ?? [])
const landscape = computed(() => props.item.layout.orientation === 'landscape')
</script>

<template>
    <article class="group flex min-w-0 flex-col overflow-hidden rounded-xl border border-line bg-white transition-shadow hover:shadow-md">
        <div class="relative flex h-44 items-start justify-center overflow-hidden border-b border-line bg-soft pt-5">
            <span class="paper-card" :class="landscape?'w-64':'w-48'" aria-hidden="true" :style="{color:item.layout.color,fontFamily:item.layout.fontFamily}">
                <span class="flex items-center justify-between border-b border-current pb-1.5">
                    <span class="flex gap-1"><i class="size-2 bg-current"></i><i class="h-2 w-11 bg-current opacity-30"></i></span>
                    <span>SGSI &nbsp; / &nbsp; {{ item.layout.paper }}</span>
                </span>
                <strong class="mt-2 block truncate text-[12px] leading-4">{{ item.name }}</strong>
                <span v-for="(heading,index) in headings" :key="index" class="mt-2 block">
                    <b class="block truncate">{{ heading }}</b>
                    <span class="mt-1 block h-[3px] rounded bg-slate-300"></span>
                    <span class="mt-1 block h-[3px] w-2/3 rounded bg-slate-200"></span>
                </span>
                <span v-if="!headings.length || landscape" class="mt-3 grid grid-cols-3 border-t border-l border-slate-300">
                    <i v-for="i in 9" :key="i" class="h-2.5 border-r border-b border-slate-300" :class="{'bg-current opacity-25':i<=3}"/>
                </span>
            </span>
            <span class="absolute top-3 right-3 rounded-md border border-line bg-white p-1.5 text-brand shadow-sm" aria-hidden="true"><ArrowUpRight :size="15"/></span>
            <button type="button" class="absolute inset-0 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand"
                :aria-label="'Ver plantilla '+item.name" @click="$emit('preview')"/>
        </div>
        <div class="flex grow flex-col gap-1 p-4">
            <h3 class="leading-5">{{ item.name }}</h3>
            <p class="text-xs text-muted">{{ documentKinds[item.kind] }} · {{ item.layout.paper === 'Letter' ? 'Carta' : 'A4' }} {{ landscape ? 'horizontal' : 'vertical' }} · Rev. {{ item.revision }}</p>
            <div class="mt-auto flex flex-wrap items-center gap-1 pt-3">
                <TButton size="sm" variant="secondary" class="mr-auto" :aria-label="'Usar '+item.name" @click="$emit('use')">Usar</TButton>
                <template v-if="officer">
                    <TButton size="sm" variant="ghost" class="!px-2" :aria-label="'Editar '+item.name" title="Editar plantilla" @click="$emit('edit')"><template #icon><Pencil/></template>Editar</TButton>
                    <TButton size="sm" variant="ghost" class="!px-2" :aria-label="'Duplicar '+item.name" title="Duplicar" @click="$emit('copy')"><template #icon><Copy/></template></TButton>
                    <TButton size="sm" variant="ghost" class="!px-2" :aria-label="'Historial de '+item.name" title="Historial de revisiones" @click="$emit('history')"><template #icon><History/></template></TButton>
                </template>
            </div>
        </div>
    </article>
</template>
<style scoped>
.paper-card { max-width: 85%; min-height: 195px; text-align: left; border-radius: 3px; background: #fff; padding: 17px 18px; font-size: 8px; line-height: 10px; box-shadow: 0 2px 14px #102f3c26; }
@media (prefers-reduced-motion: no-preference) {
    .paper-card { transition: transform .18s ease; }
    div:has(> button:hover) > .paper-card { transform: translateY(-4px); }
}
</style>
