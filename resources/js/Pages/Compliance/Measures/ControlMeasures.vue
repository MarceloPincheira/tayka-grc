<script setup lang="ts">
import { computed, ref } from 'vue'
import { Pencil, Plus, Search } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import TField from '../../../Design/TField.vue'
import TStatus from '../../../Design/TStatus.vue'
import MeasureExecution from './MeasureExecution.vue'
import MeasureForm from './MeasureForm.vue'
import PostForm from '../Evidence/PostForm.vue'
import { availableForTest, nextReview, resultLabel, type ControlMeasure } from './controlMeasures'
import { matches, type Cell, type Controls } from '../types'

const props = defineProps<{ data: Controls }>()
defineEmits<{ open: [id: number] }>()
const editing = ref<ControlMeasure | null>()
const execution = ref<{ measure: ControlMeasure; cell: Cell }>()
const search = ref('')
const date = computed(() => props.data.filters.date || props.data.today)
const current = computed(() => date.value === props.data.today)
const cells = computed(() => props.data.matrix.flatMap(row => row.cells).filter(c => c.applicable))
const entries = computed(() => {
    const byId = new Map(cells.value.map(cell => [cell.id, cell]))
    return props.data.measures.map(measure => {
        const links = measure.applications.map(item => ({ ...item, cell: byId.get(item.decision_id)! }))
        const pending = links.flatMap(l => l.runs).filter(run => run.approved === null).length
        return { measure, links, pending, due: nextReview(links) }
    }).filter(({ measure, links }) =>
        matches(measure.name+' '+measure.owner, search.value) ||
        links.some(({ cell }) => matches(cell.code+' '+cell.name+' '+cell.company+' '+cell.service, search.value))
    ).sort((a,b) => a.due.localeCompare(b.due))
})
</script>

<template>
    <div class="flex flex-wrap items-end justify-between gap-3">
        <TField v-model="search" label="Buscar medida" type="search" placeholder="Medida, control, empresa o servicio" class="w-full sm:max-w-sm">
            <template #icon><Search/></template>
        </TField>
        <TButton v-if="data.manage && current" :disabled="!cells.length || !data.positions.length" @click="editing=null">
            <template #icon><Plus/></template>Nueva medida
        </TButton>
    </div>
    <p v-if="!current" class="text-sm text-muted">Consulta a la fecha seleccionada. Para registrar una prueba o revisar resultados, vuelve a la fecha de hoy.</p>
    <p v-else-if="data.manage && (!cells.length || !data.positions.length)" class="empty">
        {{!cells.length ? 'Necesitas al menos una decisión aplicable y vigente. Revisa los filtros o registra su aplicabilidad.' : 'Agrega un cargo en Organización para asignar un responsable.'}}
    </p>
    <p v-else-if="!entries.length" class="empty">
        {{search ? 'No hay medidas para esta búsqueda.' : 'Todavía no hay medidas para los controles visibles.'}}
    </p>
    <article v-for="{measure,links,pending,due} in entries" :key="measure.id" class="relative border-t border-line pt-4">
        <TButton v-if="measure.editable" size="sm" variant="secondary" class="absolute top-4 right-0"
            :aria-label="'Editar medida ' + measure.name" aria-haspopup="dialog" @click="editing=measure">
            <template #icon><Pencil/></template>Editar
        </TButton>
        <details>
            <summary class="min-h-8 cursor-pointer wrap-anywhere" :class="{'pr-24':measure.editable}">
                {{measure.name}}
                <span class="ml-2 font-normal text-muted">{{measure.owner}} · Cada {{measure.interval_days}} días</span>
                <span class="mt-2 flex flex-wrap items-center gap-3 text-xs">
                    <span class="text-muted">{{links.length===1?'1 aplicación':links.length+' aplicaciones'}}</span>
                    <TStatus :tone="due < date ? 'warning' : 'neutral'">{{due < date ? 'Revisión vencida' : 'Próxima revisión'}} · {{due}}</TStatus>
                    <TStatus v-if="pending" tone="info">{{pending}} por revisar</TStatus>
                </span>
            </summary>
            <p v-if="current && data.manage && !measure.editable" class="my-3 text-sm text-muted">
                {{links.some(link=>link.runs.length) ? 'Hay pruebas registradas. Para cambiar el procedimiento, crea una nueva medida.' : 'Solo se pueden editar medidas sin pruebas y con todas sus aplicaciones vigentes y visibles.'}}
            </p>
            <div class="rounded-lg bg-soft p-4">
                <h3>Procedimiento de prueba</h3>
                <p class="mt-1 whitespace-pre-line">{{measure.procedure}}</p>
                <ol class="mt-2 list-decimal pl-5">
                    <li v-for="(step,i) in measure.steps" :key="i">{{step}}</li>
                </ol>
            </div>
            <div v-for="{cell,runs,next_due_on} in links" :key="cell.id" class="mt-4 grid gap-3 border-b border-line pb-4 last:border-0">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <button class="text-left font-semibold wrap-anywhere text-brand hover:underline" @click="$emit('open',cell.id)">
                            {{cell.code}} · {{cell.name}}
                        </button>
                        <p>{{cell.company}} · {{cell.service}}</p>
                        <p class="text-xs text-muted">{{cell.period_from}} al {{cell.period_until}}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <span :class="next_due_on < date ? 'text-warning' : 'text-muted'">
                            {{next_due_on < date ? 'Vencida' : 'Próxima revisión'}} · {{next_due_on}}
                        </span>
                        <TStatus v-if="!runs.length" tone="neutral">Sin evaluar</TStatus>
                        <template v-if="current && cell.editable">
                            <TButton v-if="cell.documents.some(f=>f.available_today)" variant="secondary" size="sm"
                                @click="execution={measure,cell}">Registrar prueba</TButton>
                            <a v-else-if="cell.requestable" :href="'/evidencias?decision_id='+cell.id">Solicitar evidencia</a>
                            <span v-else class="text-sm text-muted">Falta evidencia aprobada y vigente.</span>
                        </template>
                    </div>
                </div>
                <details v-for="run in runs" :key="run.id" class="rounded-lg border border-line p-3">
                    <summary class="cursor-pointer">
                        Prueba del {{run.performed_on}}
                        <TStatus class="ml-1" :tone="run.results.includes('fail') ? 'danger' : 'success'">{{resultLabel(run.results)}}</TStatus>
                        <TStatus class="ml-1" :tone="run.approved === null ? 'warning' : 'neutral'">
                            {{run.approved === null ? 'Por revisar' : run.approved ? 'Registro aprobado' : 'Registro rechazado'}}
                        </TStatus>
                    </summary>
                    <p class="text-sm text-muted">Ejecutó {{run.author}}</p>
                    <ol class="my-3 list-decimal space-y-1 pl-5">
                        <li v-for="(result,i) in run.results" :key="i">{{measure.steps[i]}} · <strong>{{resultLabel([result])}}</strong></li>
                    </ol>
                    <p class="whitespace-pre-line">{{run.notes}}</p>
                    <a v-if="run.version_id" :href="'/evidencias/versiones/'+run.version_id">Evidencia #{{run.version_id}}</a>
                    <p v-else class="text-muted">Evidencia sin acceso de lectura.</p>
                    <div v-if="run.approved !== null" class="mt-3 rounded-lg bg-soft p-3">
                        <p class="text-sm text-muted">Revisó {{run.reviewer}} · {{run.reviewed_on}}</p>
                        <p class="whitespace-pre-line">{{run.comment}}</p>
                    </div>
                    <PostForm v-else-if="run.can_review" class="mt-4" :action="'/controles/pruebas/'+run.id+'/revisar'" submit="Guardar revisión">
                        <label>Revisión del registro
                            <select name="approved" required>
                                <option value="">Elige una opción</option>
                                <option v-if="cell.documents.some(f=>f.id===run.version_id && availableForTest(f,run.performed_on))" value="1">Aprobar registro</option>
                                <option value="0">Rechazar registro</option>
                            </select>
                        </label>
                        <label>Motivo<textarea name="comment" required maxlength="4000"></textarea></label>
                        <p class="col-span-full text-sm text-muted">Aprobar el registro actualiza la próxima revisión y conserva el resultado de cada paso. Se requiere evidencia vigente.</p>
                    </PostForm>
                </details>
            </div>
        </details>
    </article>
    <MeasureForm v-if="editing!==undefined" :measure="editing" :cells :positions="data.positions" :today="data.today" @close="editing=undefined"/>
    <MeasureExecution v-if="execution" v-bind="execution" :today="data.today" @close="execution=undefined"/>
</template>
