<script setup lang="ts">
import { computed, nextTick, onMounted, ref } from 'vue'
import { ChevronRight } from 'lucide-vue-next'
import TProgress from '../../../Design/TProgress.vue'
import TStatus from '../../../Design/TStatus.vue'
import WorkDialog from '../Shared/WorkDialog.vue'
import { coverageLabel } from './coverageView'
import type { Row } from '../types'

const props = defineProps<{ row: Row, groupName: string, companies: { id: number, name: string }[], restoreId?: number }>()
defineEmits<{ close: [], open: [id: number] }>()
const detail = ref<HTMLDetailsElement>()
onMounted(() => {
    if (props.restoreId && detail.value) {
        detail.value.open = true
        void nextTick(() => detail.value?.querySelector<HTMLButtonElement>(`[data-entry-id="${props.restoreId}"]`)?.focus())
    }
})
const missing = computed(() => props.companies.filter(company => !props.row.cells.some(cell => cell.company_id === company.id)))
const complete = computed(() => new Set(props.row.cells.filter(c => c.applicable).map(c => c.company_id)).size === props.row.company_count)
const sharedEvidence = computed(() => {
    const cells = props.row.cells.filter(c => c.applicable)
    if (!complete.value || !cells.length) return []
    return cells[0].documents.filter(file => cells.every(cell => cell.documents.some(other => other.id === file.id)))
})
const sharedOwner = computed(() => {
    const values = props.row.cells.filter(c => c.applicable).map(c => c.owner || '')
    return complete.value && values.length && values[0] && values.every(value => value === values[0]) ? values[0] : ''
})
const sharedReview = computed(() => {
    const values = props.row.cells.filter(c => c.applicable).map(c => c.review_on || '')
    return complete.value && values.length && values[0] && values.every(value => value === values[0]) ? values[0] : ''
})
const sharedJustification = computed(() => {
    const reasons = props.row.cells.map(c => c.justification?.trim() || '')
    return reasons.length && reasons[0] && reasons.every(item => item === reasons[0]) ? reasons[0] : ''
})
const sharedMaturity = computed(() => {
    const cells = props.row.cells.filter(c => c.applicable)
    const first = cells[0]?.history[0]
    if (!complete.value || !first || first.current_level === null || first.target_level === null) return null
    return cells.every(c => c.history[0]?.current_level === first.current_level && c.history[0]?.target_level === first.target_level)
        ? { current: first.current_level, target: first.target_level, gap: first.target_level - first.current_level } : null
})
const sharedMeasure = computed(() => {
    const applicable = props.row.cells.filter(c => c.applicable)
    const measures = applicable.map(c => c.history[0]?.measure?.trim() || '')
    return complete.value && measures.length && measures[0] && measures.every(item => item === measures[0]) ? measures[0] : ''
})
</script>

<template>
    <WorkDialog panel :title="row.code+' · '+row.name" @close="$emit('close')">
        <p class="font-semibold">{{ groupName }}</p>
        <p class="ds-description">Estado consolidado de los alcances aplicables registrados</p>
        <div v-if="row.coverage !== null" class="mt-5 rounded-xl border border-line bg-soft p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h3 class="font-semibold">Implementación</h3>
                <span>{{ row.implemented_count }} de {{ row.company_count }} empresas</span>
            </div>
            <TProgress class="mt-2" :value="row.coverage" :label="'Implementación de '+row.name"/>
            <TStatus class="mt-3" :tone="row.verified ? 'success' : 'warning'">{{ row.verified && missing.length ? 'Verificado en alcances registrados' : coverageLabel(row.coverage,row.verified) }}</TStatus>
            <p v-if="missing.length" class="mt-2 text-sm text-muted">{{ missing.length }} {{ missing.length === 1 ? 'empresa sin decisión visible' : 'empresas sin decisión visible' }} en este filtro.</p>
        </div>
        <p v-else class="mt-4 text-muted">No hay alcances aplicables.</p>
        <p v-if="sharedOwner || sharedReview || sharedJustification || sharedMaturity || sharedMeasure" class="mt-5 text-xs text-muted">Datos coincidentes en los alcances visibles.</p>
        <dl v-if="sharedOwner || sharedReview" class="mt-5 flex flex-wrap gap-x-8 gap-y-3">
            <div v-if="sharedOwner"><dt class="ds-label">Cargo responsable</dt><dd class="font-semibold">{{ sharedOwner }}</dd></div>
            <div v-if="sharedReview"><dt class="ds-label">Próxima revisión</dt><dd class="font-semibold">{{ sharedReview }}</dd></div>
        </dl>
        <section v-if="sharedJustification" class="mt-5">
            <h3 class="font-semibold">Justificación</h3>
            <p class="mt-1">{{ sharedJustification }}</p>
        </section>
        <section v-if="sharedMaturity" class="mt-5">
            <h3 class="font-semibold">Madurez del control</h3>
            <dl class="mt-2 grid grid-cols-3 gap-3 rounded-xl bg-soft p-4">
                <div><dt class="ds-label">Actual</dt><dd class="font-semibold">{{ sharedMaturity.current }} de 5</dd></div>
                <div><dt class="ds-label">Objetivo</dt><dd class="font-semibold">{{ sharedMaturity.target }} de 5</dd></div>
                <div><dt class="ds-label">Brecha</dt><dd class="font-semibold">{{ sharedMaturity.gap }}</dd></div>
            </dl>
        </section>
        <section v-if="sharedMeasure" class="mt-5">
            <h3 class="font-semibold">Medida implementada</h3>
            <p class="mt-1">{{ sharedMeasure }}</p>
        </section>
        <section v-if="sharedEvidence.length" class="mt-5">
            <h3 class="font-semibold">Evidencia compartida</h3>
            <ul class="mt-2 space-y-1"><li v-for="file in sharedEvidence" :key="file.id"><a class="text-brand hover:underline" :href="'/evidencias/versiones/'+file.id">{{ file.title }} · v{{ file.number }}</a></li></ul>
        </section>
        <details ref="detail" class="mt-6">
            <summary class="cursor-pointer font-semibold text-brand">Detalle por empresa y servicio</summary>
            <p class="ds-description">Consulta las evaluaciones y evidencias disponibles para cada alcance.</p>
            <p v-if="missing.length" class="mt-2 text-sm text-muted">Sin decisión visible en este filtro: {{ missing.map(company => company.name).join(', ') }}.</p>
            <button v-for="entry in row.cells" :key="entry.id" :data-entry-id="entry.id" type="button" class="mt-2 flex w-full items-center justify-between gap-3 rounded-lg border border-line p-3 text-left hover:bg-soft focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand" @click="$emit('open',entry.id)">
                <span><span class="block font-semibold text-brand">{{ entry.company }} · {{ entry.service }}</span>
                    <span class="text-sm text-muted">{{ !entry.applicable ? 'No aplica' : (entry.implemented ? 'Implementado' : 'En proceso') + ' · ' + (entry.verified ? 'Verificado' : 'Verificación pendiente') }}</span>
                </span><ChevronRight :size="17" class="shrink-0" aria-hidden="true"/>
            </button>
        </details>
    </WorkDialog>
</template>
