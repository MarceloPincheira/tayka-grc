<script setup lang="ts">
import { computed } from 'vue'
import { ClipboardCheck, Link2, Pencil, Plus } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import TStatus from '../../../Design/TStatus.vue'
import { versionDate } from '../Documents/libraryContent'
import type { Cell, Controls } from '../types'
import {
    executionWindow, linkOptions, measureActions, measuresForControl, resultLabel, reviewLabel, type MeasureTask,
} from './controlMeasures'
import MeasureHistory from './MeasureHistory.vue'

const props = defineProps<{ data: Controls; cell: Cell }>()
defineEmits<{ task: [task: MeasureTask]; request: [] }>()
const actions = computed(() => measureActions(props.cell, props.data))
const canLink = computed(() => linkOptions(props.data.measureOptions, props.data.measures, props.cell.id).length > 0)
const date = computed(() => props.data.filters.date || props.data.today)
const entries = computed(() => measuresForControl(props.data.measures, props.cell.id).map(entry => ({
    ...entry,
    hasEvidence: executionWindow(props.cell, props.data.today, entry.application.linked_on).available,
    pending: entry.application.runs.some(run => run.approved === null),
})))
</script>

<template>
    <section aria-label="Medidas y pruebas" class="grid grid-cols-1 gap-3 border-t border-line pt-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3>Medidas y pruebas</h3>
            <div v-if="actions.manage" class="flex flex-wrap gap-2">
                <TButton v-if="data.positions.length" size="sm" aria-haspopup="dialog" data-measure-task="create"
                    @click="$emit('task', { mode: 'create' })">
                    <template #icon><Plus/></template>Agregar medida
                </TButton>
                <TButton v-if="canLink" size="sm" variant="secondary" aria-haspopup="dialog" data-measure-task="link"
                    @click="$emit('task', { mode: 'link' })">
                    <template #icon><Link2/></template>Vincular medida existente
                </TButton>
            </div>
        </div>
        <p v-if="actions.manage && !data.positions.length" class="text-muted">
            Para agregar una medida, crea un cargo responsable en Organización.
        </p>
        <p v-if="!entries.length" class="text-muted">
            Sin medidas vinculadas a este alcance.
            <template v-if="actions.manage && data.positions.length">Agrega una medida para definir cómo comprobar el control y con qué frecuencia.</template>
        </p>
        <article v-for="{ measure, application, latest, hasEvidence, pending } in entries" :key="measure.id"
            class="grid grid-cols-1 gap-3 rounded-lg border border-line p-4 wrap-anywhere">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div class="min-w-0">
                    <h4 class="font-semibold">{{ measure.name }}</h4>
                    <p class="text-muted">{{ measure.owner }} · Cada {{ measure.interval_days }} días</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <TButton v-if="actions.manage && measure.editable" size="sm" variant="ghost" aria-haspopup="dialog"
                        :aria-label="'Editar medida '+measure.name" :data-measure-task="'edit-'+measure.id"
                        @click="$emit('task', { mode: 'edit', measure })">
                        <template #icon><Pencil/></template>Editar
                    </TButton>
                    <TButton v-if="actions.execute && hasEvidence" size="sm" variant="secondary" aria-haspopup="dialog"
                        :data-measure-task="'run-'+measure.id" @click="$emit('task', { mode: 'run', measure })">
                        <template #icon><ClipboardCheck/></template>Registrar prueba
                    </TButton>
                </div>
            </div>
            <dl class="flex flex-wrap gap-x-6 gap-y-3 text-sm">
                <div>
                    <dt class="ds-label">Última prueba</dt>
                    <dd class="mt-1 tabular-nums">{{ latest ? versionDate(latest.performed_on) : 'Sin evaluar' }}</dd>
                </div>
                <template v-if="latest">
                    <div>
                        <dt class="ds-label">Resultado</dt>
                        <dd class="mt-1"><TStatus :tone="latest.results.includes('fail') ? 'danger' : 'success'">{{ resultLabel(latest.results) }}</TStatus></dd>
                    </div>
                    <div>
                        <dt class="ds-label">Revisión</dt>
                        <dd class="mt-1"><TStatus :tone="latest.approved === null ? 'warning' : 'neutral'">{{ reviewLabel(latest.approved) }}</TStatus></dd>
                    </div>
                </template>
                <div>
                    <dt class="ds-label">Próxima prueba</dt>
                    <dd class="mt-1 tabular-nums" :class="{ 'text-warning': application.next_due_on < date }">
                        {{ versionDate(application.next_due_on) }}<span v-if="application.next_due_on < date"> · Vencida</span>
                    </dd>
                </div>
            </dl>
            <p v-if="pending && date === data.today" class="text-sm text-muted">
                <template v-if="application.runs.some(run => run.can_review)">Para revisar el registro, abre el historial de pruebas de esta medida.</template>
                <template v-else>Otra persona autorizada debe revisar el registro desde este historial.</template>
            </p>
            <div v-if="actions.execute && !hasEvidence" class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-soft px-3 py-2">
                <p class="min-w-0 flex-1 basis-60 text-sm text-muted">Para registrar la prueba necesitas evidencia aprobada y vigente que cubra la fecha de ejecución.</p>
                <TButton size="sm" variant="ghost" @click="$emit('request')">Ver evidencias</TButton>
            </div>
            <details>
                <summary>Procedimiento e historial de pruebas ({{ application.runs.length }})</summary>
                <div class="mt-2 grid grid-cols-1 gap-3">
                    <p class="whitespace-pre-line">{{ measure.procedure }}</p>
                    <ol class="list-decimal pl-5">
                        <li v-for="(step, i) in measure.steps" :key="i">{{ step }}</li>
                    </ol>
                    <MeasureHistory :measure :cell :runs="application.runs" :allow-review="date === data.today"/>
                </div>
            </details>
        </article>
    </section>
</template>
