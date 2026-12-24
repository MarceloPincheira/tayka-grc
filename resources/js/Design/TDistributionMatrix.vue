<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps<{ levels: number[]; title: string; vertical: string; horizontal: string }>()
const rows = computed(() => [...props.levels].reverse())
</script>

<template>
    <div class="mx-auto grid min-w-0 max-w-[34rem] grid-cols-[auto_minmax(0,1fr)] items-center gap-x-2">
        <p aria-hidden="true" class="rotate-180 text-xs font-semibold text-muted [writing-mode:vertical-rl]">{{ vertical }}</p>
        <div class="max-h-[32rem] overflow-auto rounded-lg focus-visible:outline-2 focus-visible:outline-brand"
            :tabindex="0" role="region" :aria-label="title + ' · Cuadrícula'">
            <table class="w-full table-fixed border-separate border-spacing-1.5 text-center text-xs tabular-nums"
                :style="{ minWidth: (2 + levels.length * 5.375) + 'rem' }">
                <caption class="sr-only">{{ title }}. {{ vertical }} en filas y {{ horizontal }} en columnas.</caption>
                <colgroup><col class="w-6"><col v-for="column in levels" :key="column"></colgroup>
                <thead class="table-footer-group"><tr>
                    <td class="sticky bottom-0 left-0 z-20 bg-white"></td>
                    <th v-for="column in levels" :key="column" scope="col" class="sticky bottom-0 z-10 bg-white py-1 font-semibold text-muted">
                        {{ column }}
                    </th>
                </tr></thead>
                <tbody>
                    <tr v-for="row in rows" :key="row">
                        <th scope="row" class="sticky left-0 z-10 bg-white font-semibold text-muted">{{ row }}</th>
                        <td v-for="column in levels" :key="column" class="p-0"><slot :row :column /></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p aria-hidden="true" class="col-start-2 mt-1 pl-6 text-center text-xs font-semibold text-muted">{{ horizontal }}</p>
    </div>
</template>
