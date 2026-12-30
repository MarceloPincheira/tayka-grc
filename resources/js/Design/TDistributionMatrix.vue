<script setup lang="ts">
defineProps<{ rows: number[]; columns: number[]; title: string; vertical: string; horizontal: string }>()
</script>

<template>
    <div class="@container/matrix mx-auto grid min-w-0 grid-cols-[auto_minmax(0,1fr)] items-center gap-x-1 @md:gap-x-2"
        :style="{ maxWidth: Math.min(34, 4 + columns.length * 8) + 'rem' }">
        <p aria-hidden="true" class="rotate-180 text-xs font-semibold text-muted [writing-mode:vertical-rl]">{{ vertical }}</p>
        <div class="max-h-[32rem] overflow-auto rounded-lg focus-visible:outline-2 focus-visible:outline-brand"
            :tabindex="0" role="region" :aria-label="title + ' · Cuadrícula'">
            <table class="w-full table-fixed border-separate border-spacing-0.5 text-center text-xs tabular-nums @[20rem]/matrix:border-spacing-1 @[27rem]/matrix:border-spacing-1.5"
                :style="{ minWidth: columns.length > 5 ? (2 + columns.length * 5.375) + 'rem' : undefined }">
                <caption class="sr-only">{{ title }}. {{ vertical }} en filas y {{ horizontal }} en columnas.</caption>
                <colgroup>
                    <col :class="rows[0] >= 100 ? 'w-6' : 'w-4 @[20rem]/matrix:w-6'">
                    <col v-for="column in columns" :key="column">
                </colgroup>
                <thead class="table-footer-group"><tr>
                    <td class="sticky bottom-0 left-0 z-20 bg-white"></td>
                    <th v-for="column in columns" :key="column" scope="col" class="sticky bottom-0 z-10 bg-white py-1 font-semibold text-muted">
                        {{ column }}
                    </th>
                </tr></thead>
                <tbody>
                    <tr v-for="row in rows" :key="row">
                        <th scope="row" class="sticky left-0 z-10 bg-white font-semibold text-muted">{{ row }}</th>
                        <td v-for="column in columns" :key="column" class="@container/cell p-0"><slot :row :column /></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p aria-hidden="true" class="col-start-2 mt-1 pl-4 text-center text-xs font-semibold text-muted @[20rem]/matrix:pl-6">{{ horizontal }}</p>
    </div>
</template>
