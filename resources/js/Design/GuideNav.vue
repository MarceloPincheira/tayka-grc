<script setup lang="ts">
import { X, Layers3 } from 'lucide-vue-next'
import { groups, sections } from './navigation'
import { tokens } from './tokens'

defineProps<{ active: string }>()
defineEmits<{ close: [] }>()
</script>

<template>
    <nav aria-label="Sistema de diseño" class="flex h-full flex-col bg-white">
        <div class="ds-dialog-header min-h-[72px] px-6.5 py-0">
            <a href="#inicio" class="flex items-center gap-2.5" @click="$emit('close')">
                <img src="/tayka.svg" alt="" width="34" height="34">
                <span class="font-display text-[23px] font-extrabold tracking-[-.055em]">Tayka <span class="text-[17px] font-semibold tracking-[-.035em] text-brand">GRC</span></span>
            </a>
            <button class="rounded-lg p-2 hover:bg-soft in-[aside]:hidden" aria-label="Cerrar menú" @click="$emit('close')"><X :size="18"/></button>
        </div>
        <div class="ds-dialog-body flex grow flex-col px-4 pt-0 pb-4">
            <div v-for="group in groups" :key="group" class="space-y-1 [@media(max-height:860px)]:space-y-0.5" :class="group ? 'mt-6 [@media(max-height:860px)]:mt-3' : 'mt-5 [@media(max-height:860px)]:mt-2'">
                <p v-if="group" class="mb-2 px-3 text-[10.5px] font-bold tracking-[.13em] text-muted uppercase">{{ group }}</p>
                <a v-for="item in sections.filter(s => s.group === group)" :key="item.id" :href="'#' + item.id"
                    :aria-current="active === item.id ? 'page' : undefined"
                    :class="active === item.id ? 'relative bg-selected font-semibold text-brand-hover before:absolute before:left-1 before:h-4 before:border-l-[3px] before:border-brand' : 'font-medium text-muted hover:bg-soft hover:text-ink'"
                    class="flex min-h-8 [@media(min-height:741px)]:min-h-9 [@media(min-height:861px)]:min-h-10 items-center gap-3 rounded-lg px-3 py-1.5 text-[13.5px] tracking-[-.01em]" @click="$emit('close')">
                    <component :is="item.icon" :size="18" :stroke-width="1.8" aria-hidden="true" class="shrink-0" />
                    {{ item.name }}
                </a>
            </div>
            <div class="mt-auto pt-8 [@media(max-height:860px)]:pt-3">
                <div class="flex items-center gap-2.5 border-t border-line px-3 pt-4 pb-1 text-xs font-medium text-muted">
                    <Layers3 :size="16" aria-hidden="true" /> Versión {{ tokens.version }} <span class="ml-auto rounded-md bg-soft px-2 py-1 text-[11px]">En revisión</span>
                </div>
            </div>
        </div>
    </nav>
</template>
