<script setup lang="ts">
import { computed, ref } from 'vue'
import { ChevronRight } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import TStatus from '../../../Design/TStatus.vue'
import TSortHeader from '../../../Design/TSortHeader.vue'
import { useTableSort } from '../../../Design/tableSort'
import { versionDate } from '../Documents/libraryContent'
import type { Row } from '../types'
import { controlStatus, coverageLabel, statusLabels, visibleSummary } from './coverageView'

const props = defineProps<{ rows: Row[], date: string, missingCompanies: (row: Row) => number }>()
defineEmits<{ open: [row: Row] }>()
type Filter = keyof typeof statusLabels
const filter = ref<Filter>('all')
const entries = computed(() => props.rows.map(row => ({
    row, status: controlStatus(row), summary: visibleSummary(row.cells), missing: props.missingCompanies(row),
})))
const counts = computed(() => {
    const result = { all: entries.value.length, pending: 0, verified: 0, progress: 0, excluded: 0 }
    for (const entry of entries.value) result[entry.status]++
    return result
})
const visible = computed(() => entries.value.filter(entry => filter.value === 'all' || filter.value === entry.status))
const order = useTableSort(() => visible.value, {
    control: ({ row }) => [row.code, row.name],
    implementation: ({ row }) => row.coverage,
    evidence: ({ row, status, summary }) => status === 'excluded' ? null : [row.verified, summary.approved, summary.required],
    owner: ({ summary }) => summary.owner === '—' ? null : summary.owner,
    review: ({ summary }) => summary.review,
    detail: ({ row }) => [row.code, row.name],
})
</script>

<template>
    <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filtrar por estado de control">
        <button v-for="(label,key) in statusLabels" :key="key" type="button"
            :aria-pressed="filter === key" @click="filter = key"
            class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-line px-3 text-sm font-semibold text-muted hover:bg-soft
                focus-visible:outline-2 focus-visible:outline-brand aria-pressed:border-brand aria-pressed:bg-soft aria-pressed:text-brand">
            {{ label }} <span class="tabular-nums">{{ counts[key] }}</span>
        </button>
    </div>
    <p class="text-sm text-muted">
        El recuento incluye solo las solicitudes visibles. Para verificar un control, la evidencia debe cubrir todo el período en cada alcance aplicable.
    </p>
    <p v-if="!visible.length" class="empty" role="status">Sin controles en este estado. <button type="button" class="font-semibold text-brand underline" @click="filter='all'">Mostrar todos</button></p>
    <div v-else class="matrix-scroll" role="region" aria-label="Cobertura consolidada" tabindex="0">
        <table class="record-table coverage-table">
            <thead><tr>
                <TSortHeader :order column="control" label="Control" class="sm:w-[28%]" />
                <TSortHeader :order column="implementation" label="Implementación" />
                <TSortHeader :order column="evidence" label="Evidencias" />
                <TSortHeader :order column="owner" label="Responsable" />
                <TSortHeader :order column="review" label="Próxima revisión" />
                <TSortHeader :order column="detail" label="Detalle" />
            </tr></thead>
            <tbody>
                <tr v-for="{row, status, summary, missing} in order.rows.value" :key="row.id">
                    <td class="sm:min-w-44 sm:max-w-80">
                        <span class="ds-label">{{ row.code }}</span>
                        <p class="mt-1 font-semibold">{{ row.name }}</p>
                    </td>
                    <td data-label="Implementación">
                        <p class="font-semibold">{{ status === 'excluded' || status === 'progress' ? coverageLabel(row.coverage, row.verified) : 'Implementado' }}</p>
                        <p v-if="row.company_count > 1" class="mt-1 text-xs text-muted">
                            {{ row.implemented_count }} de {{ row.company_count }} empresas<template v-if="row.coverage !== null"> · <span class="whitespace-nowrap">{{ row.coverage }} %</span></template>
                        </p>
                        <p v-if="missing" class="mt-1 text-xs text-muted">{{ missing }} sin decisión visible</p>
                    </td>
                    <td data-label="Evidencias">
                        <template v-if="status !== 'excluded'">
                            <TStatus :tone="row.verified ? 'success' : status === 'progress' ? 'neutral' : 'warning'">
                                {{ row.verified ? (missing ? 'Verificado en alcances registrados' : 'Verificado') : 'Verificación pendiente' }}
                            </TStatus>
                            <p class="mt-1 text-xs text-muted">
                                <template v-if="summary.required">{{ summary.approved }} de {{ summary.required }} con respaldo vigente</template>
                                <template v-else-if="row.cells.some(cell => cell.documents.length)">Respaldo vinculado</template>
                                <template v-else>Sin solicitudes visibles</template>
                            </p>
                        </template>
                        <span v-else>—</span>
                    </td>
                    <td data-label="Responsable">{{ summary.owner }}</td>
                    <td data-label="Próxima revisión">
                        <time v-if="summary.review" :datetime="summary.review" class="whitespace-nowrap" :class="summary.review < date && 'font-semibold text-danger'">
                            {{ versionDate(summary.review) }}
                        </time>
                        <span v-else>—</span>
                        <p v-if="summary.review && summary.review < date" class="text-xs text-danger">Vencida</p>
                    </td>
                    <td class="sm:w-px">
                        <TButton variant="ghost" size="sm" :data-group-control="row.id" :aria-label="'Ver detalle de '+row.code+' · '+row.name"
                            aria-haspopup="dialog" @click="$emit('open',row)">Ver detalle <ChevronRight aria-hidden="true"/></TButton>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
