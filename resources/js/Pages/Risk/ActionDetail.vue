<script setup lang="ts">
import { computed, nextTick, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import TProgress from '../../Design/TProgress.vue'
import TStatus from '../../Design/TStatus.vue'
import TaskForm from './TaskForm.vue'
import PositionField from '../../Design/PositionField.vue'
import SourceFields from './SourceFields.vue'
import Choices from './Choices.vue'
import Files from './Files.vue'
import { date, origins, scoped, sourceLink, type Entry, type Options } from './models'
const props = defineProps<{ entry: Entry; options: Options; today: string }>()
const progress = ref(props.entry.progress)
const selected = ref<number[]>([])
const evidence = computed(() => scoped(props.options.versions, props.entry.company_id).map(item =>
    props.entry.versions.includes(item.id) ? { ...item, name: item.name + ' · Ya vinculada' } : item))
const missingEvidence = computed(() => progress.value === 100 && !evidence.value.some(v => selected.value.includes(v.id)))
const progressForm = ref<HTMLDetailsElement>()
async function saved() {
    selected.value = []
    if (props.entry.progress !== 100 || !progressForm.value) return
    progressForm.value.open = false
    await nextTick()
    document.getElementById('accion-completada')?.focus()
}
</script>

<template>
    <section class="ds-panel grid gap-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="ds-title">Plazo interno · {{ date(entry.due_on) }}</h2>
            <TProgress :value="entry.progress" label="Avance de la acción" class="w-52" />
        </div>
        <TStatus id="accion-completada" tabindex="-1" v-if="entry.progress === 100" class="justify-self-start" tone="success">Completada</TStatus>
        <TStatus v-else-if="entry.due_on < today" class="justify-self-start" tone="danger">Plazo interno vencido</TStatus>
        <Files :versions="entry.versions" />
        <div v-if="entry.commitments.length" class="grid gap-2">
            <h3 class="font-bold">Compromisos con terceros</h3>
            <div v-for="c in entry.commitments" :key="c.id" class="flex flex-wrap items-center gap-3 rounded-lg bg-soft p-3">
                <strong>{{ c.recipient }}</strong> {{ date(c.due_on) }}
                <TStatus v-if="entry.progress < 100 && c.due_on < today" tone="danger">Compromiso vencido</TStatus>
                <TStatus v-else-if="c.due_on < entry.due_on" tone="warning">Anterior al plazo interno</TStatus>
            </div>
        </div>
        <details ref="progressForm" id="avance" class="scroll-mt-4 target:rounded-lg target:bg-soft target:p-4" name="editar-registro" v-if="entry.manage">
            <summary class="font-semibold text-brand">Actualizar avance, responsable o plazo</summary>
            <TaskForm class="mt-4" :action="'/acciones/' + entry.id + '/avance'" submit="Guardar avance"
                :disabled="!options.positions?.length || missingEvidence" @saved="saved">
                <input type="hidden" name="previous_owner_position_id" :value="entry.owner_position_id ?? ''" />
                <PositionField label="Responsable (cargo)" :positions="options.positions ?? []" :staffed="options.staffed ?? {}"
                    :company-id="entry.company_id" :value="entry.owner_position_id" />
                <label class="grid gap-1.5 font-medium">Plazo interno
                    <input type="date" name="due_on" class="ds-input min-w-0" required :value="entry.due_on" />
                </label>
                <label class="grid gap-1.5 font-medium">Avance (%)
                    <input type="number" name="progress" class="ds-input" required min="0" max="100" v-model.number="progress" />
                </label>
                <p class="self-center text-muted">Reprogramar la acción conserva las fechas acordadas con terceros. Las evidencias anteriores se mantienen vinculadas.</p>
                <Choices v-model="selected" name="versions" label="Evidencias de avance o cierre" :options="evidence"
                    empty="No hay evidencias vigentes disponibles para esta empresa." />
                <p v-if="missingEvidence" role="status" class="rounded-lg bg-warning-soft p-3 text-warning sm:col-span-2">
                    {{ evidence.length ? 'Para cerrar al 100 %, selecciona al menos una evidencia vigente. Puedes reutilizar una ya vinculada.'
                        : 'Para cerrar al 100 %, necesitas una evidencia aprobada y vigente de esta empresa. Puedes guardar un avance inferior mientras se revisa.' }}
                </p>
            </TaskForm>
        </details>
    </section>
    <section class="ds-panel grid gap-4">
        <h2 class="ds-title">Orígenes y efectos</h2>
        <p v-if="!entry.origins.length" class="text-muted">Esta acción no tiene orígenes visibles.</p>
        <div v-for="s in entry.origins" :key="s.origin_type + s.origin_id" class="grid gap-1 border-b border-line pb-3">
            <Link :href="sourceLink(s)" class="font-semibold text-brand hover:underline">{{ origins[s.origin_type] }} #{{ s.origin_id }} · {{ s.name }}</Link>
            <p v-if="s.origin_type === 'risk'">{{ s.effect || 'Sin efecto evaluado' }}</p>
            <details name="editar-registro" v-if="entry.manage && s.origin_type === 'risk'">
                <summary class="font-medium text-brand">Evaluar efecto en este riesgo</summary>
                <TaskForm class="mt-3" :action="'/acciones/' + entry.id + '/vinculos'" submit="Registrar efecto">
                    <input type="hidden" name="origin_type" value="risk" /><input type="hidden" name="origin_id" :value="s.origin_id" />
                    <label class="grid gap-1.5 font-medium sm:col-span-2">Efecto en {{ s.name }}
                        <textarea class="ds-input h-auto py-2" name="effect" rows="3" required maxlength="5000" :value="s.effect" />
                    </label>
                </TaskForm>
            </details>
        </div>
        <details name="editar-registro" v-if="entry.manage">
            <summary class="font-semibold text-brand">Añadir vínculo</summary>
            <TaskForm class="mt-4" :action="'/acciones/' + entry.id + '/vinculos'" submit="Vincular registro">
                <SourceFields :company="entry.company_id" :choices="options.origins" required />
            </TaskForm>
        </details>
    </section>
</template>
