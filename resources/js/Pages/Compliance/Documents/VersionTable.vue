<script setup lang="ts">
import type { VersionRow } from './versionRows'
import HashValue from './HashValue.vue'

defineProps<{ rows: VersionRow[]; confirmed?: boolean }>()
const columns = [
    { key: 'number', label: 'Versión', width: '13%' },
    { key: 'author', label: 'Elaboró', width: '21%' },
    { key: 'approver', label: 'Aprobó', width: '21%' },
    { key: 'approved_on', label: 'Fecha de aprobación', width: '20%' },
    { key: 'classification', label: 'Clasificación de la información', width: '25%' },
] as const
</script>

<template>
    <div class="version-table min-w-0">
        <table class="w-full table-fixed border-collapse text-left text-xs leading-4 text-[#102f3c] tabular-nums">
            <caption class="pb-2 text-left text-[13px] font-bold">Control de versiones</caption>
            <colgroup>
                <col v-for="column in columns" :key="column.key" :style="{ width: column.width }">
            </colgroup>
            <thead>
                <tr>
                    <th v-for="column in columns" :key="column.key" scope="col">{{ column.label }}</th>
                </tr>
            </thead>
            <tbody>
                <template v-for="(row,index) in rows" :key="row.number">
                    <tr>
                        <td v-for="column in columns" :key="column.key" :data-label="column.label">{{ row[column.key] }}</td>
                    </tr>
                    <tr v-if="row.sha256 || (!confirmed && index === 0)" class="hash-row">
                        <td :colspan="columns.length">
                            <HashValue v-if="row.sha256" label="Hash del contenido" :detail="'SHA-256 · v'+row.number" :value="row.sha256" paper/>
                            <span v-else>Hash del contenido · SHA-256 · Pendiente de confirmar</span>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
</template>

<style scoped>
@reference "../../../../css/app.css";
.version-table { container: version-history / inline-size; }
th, td { @apply border border-[#c0cfd8] px-2 py-1.5 wrap-anywhere; }
th { @apply bg-[#eef4f7] text-[#102f3c] font-bold; }
td { @apply align-top; }
th:first-child, td:first-child { @apply text-center font-bold; }
@container version-history (27rem <= width <= 34rem) {
    th, td { @apply px-1; }
}
@container version-history (width < 27rem) {
    table, caption, tbody { @apply block; }
    colgroup { @apply hidden; }
    thead { @apply sr-only; }
    tbody { @apply grid gap-2; }
    tbody tr { @apply grid grid-cols-1 border border-[#c0cfd8]; }
    td, td:first-child { @apply grid grid-cols-[42%_minmax(0,1fr)] gap-2 border-0 text-left; }
    td:first-child { @apply bg-[#eef4f7]; }
    td + td { @apply border-t; }
    td::before { content: attr(data-label) / ""; @apply font-bold; }
    tbody .hash-row { @apply -mt-2 border-t-0; }
}
.hash-row td:first-child { @apply bg-[#f6f9fa] text-left text-[#425b67] font-normal; display: table-cell; }
.hash-row td::before { content: none; }
</style>
