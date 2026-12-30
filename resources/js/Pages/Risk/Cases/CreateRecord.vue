<script setup lang="ts">
import { computed, ref } from 'vue'
import WorkDialog from '../../Compliance/Shared/WorkDialog.vue'
import TButton from '../../../Design/TButton.vue'
import TField from '../../../Design/TField.vue'
import TaskForm from '../Actions/TaskForm.vue'
import PositionField from '../../../Design/PositionField.vue'
import Choices from '../Shared/Choices.vue'
import SourceFields from './SourceFields.vue'
import { modules, methods, scoped, type Module, type Option, type Options } from '../models'

const props = defineProps<{ resource: Module; companies: Option[]; options: Options; officer: boolean; query: URLSearchParams; entity: number | ''; today: string }>()
defineEmits<{ close: [saved: boolean] }>()
const origin = props.options.origins?.[props.query.get('origin_type') ?? '']?.find(item => item.id === Number(props.query.get('origin_id')))
const company = ref(props.companies.find(c => c.id === (origin?.company_id ?? Number(props.query.get('company_id'))))?.id
    ?? props.companies.find(c => c.id === props.entity)?.id ?? props.companies[0]?.id)
const starts = ref('')
const ends = ref('')
const method = ref<keyof typeof methods>('simple')
const byProcess = computed(() => method.value === 'process')
const inventory = computed(() => scoped(byProcess.value ? props.options.processes : props.options.assets, company.value))
const needsInventory = computed(() => props.resource === 'risks' && !inventory.value.length
    || props.resource === 'incidents' && !scoped(props.options.services, company.value).length)
const dirty = ref(false)
function cancel(event: MouseEvent) {
    const dialog = (event.currentTarget as HTMLElement).closest('dialog')
    dialog?.dispatchEvent(new Event('cancel', { cancelable: true }))
}
const name = ref('')
const labels = { risks: 'Escenario', actions: 'Acción de tratamiento', incidents: 'Incidente', audits: 'Nombre de la auditoría' }
</script>
<template>
    <WorkDialog id="nuevo" :title="'Registrar ' + modules[resource].singular" :dirty @input="dirty = true" @close="$emit('close', false)">
        <TaskForm :action="modules[resource].url" :submit="'Registrar ' + modules[resource].singular"
            :disabled="needsInventory || ((resource === 'risks' || resource === 'actions') && !options.positions?.length)"
            @saved="$emit('close', true)">
            <template #actions="{ processing }">
                <TButton variant="ghost" :disabled="processing" @click="cancel">Cancelar</TButton>
            </template>
            <TField id="nombre-registro" name="name" v-model="name" :label="labels[resource]" maxlength="255" required />
            <label class="grid min-w-0 content-start gap-1.5 font-medium">Empresa
                <select v-model="company" name="company_id" class="ds-input min-w-0" required>
                    <option v-for="c in companies" :key="c.id" :value="c.id">{{ c.name }}</option>
                </select>
            </label>
            <div v-if="resource === 'risks'" class="grid min-w-0 items-center gap-3 rounded-xl bg-soft p-4 sm:col-span-2 sm:grid-cols-2">
                <label class="grid min-w-0 gap-1.5 font-medium">Método de evaluación
                    <select v-model="method" name="method" class="ds-input min-w-0">
                        <option v-for="(title, key) in methods" :key="key" :value="key">{{ title }}</option>
                    </select>
                </label>
                <p class="text-sm leading-5 text-muted" aria-live="polite">
                    <template v-if="method === 'asset'">Valora la confidencialidad, integridad y disponibilidad. Cruza amenaza y vulnerabilidad en una matriz de 4 × 4.</template>
                    <template v-else-if="byProcess">Estima la probabilidad con cuatro preguntas y ajusta el riesgo según la eficacia de los controles. Matriz de 5 × 5.</template>
                    <template v-else>Asigna probabilidad e impacto en la escala que elijas.</template>
                    El método se conserva durante toda la vida del escenario.
                </p>
            </div>
            <p v-if="needsInventory" role="status" class="rounded-lg bg-warning-soft p-3 text-warning sm:col-span-2">
                {{ byProcess ? 'Necesitas un proceso' : resource === 'risks' ? 'Necesitas un activo' : 'Necesitas un servicio' }} del inventario. Regístralo en esta empresa o elige otra con registros disponibles.
            </p>
            <PositionField v-if="resource === 'risks' || resource === 'actions'" :positions="options.positions ?? []" :staffed="options.staffed ?? {}"
                :company-id="company" :label="resource === 'risks' ? 'Propietario (cargo)' : 'Responsable (cargo)'" />
            <template v-if="resource === 'risks'">
                <label class="grid min-w-0 content-start gap-1.5 font-medium">{{ byProcess ? 'Proceso' : 'Activo' }}
                    <select class="ds-input min-w-0" :name="byProcess ? 'process_id' : 'asset_id'" required :key="method + company">
                        <option value="">{{ byProcess ? 'Selecciona un proceso' : 'Selecciona un activo' }}</option>
                        <option v-for="o in inventory" :value="o.id" :key="o.id">{{ o.name }}</option>
                    </select>
                </label>
                <label class="grid min-w-0 content-start gap-1.5 font-medium">Amenaza<textarea name="threat" class="ds-input h-auto py-2" maxlength="5000" rows="3" required /></label>
                <label class="grid min-w-0 content-start gap-1.5 font-medium">Vulnerabilidad<textarea name="vulnerability" class="ds-input h-auto py-2" maxlength="5000" rows="3" required /></label>
                <Choices name="controls" label="Controles asociados" :selected="[Number(query.get('control'))]" :options="scoped(options.controls, company)" :key="'control-' + company" />
            </template>
            <template v-if="resource === 'actions'">
                <label class="grid min-w-0 content-start gap-1.5 font-medium">Plazo interno<input class="ds-input min-w-0" name="due_on" type="date" required /></label>
                <SourceFields :choices="options.origins" :company="company" :initial="query.get('origin_type') || undefined" :id="Number(query.get('origin_id')) || undefined" />
            </template>
            <template v-if="resource === 'incidents'">
                <label class="grid min-w-0 content-start gap-1.5 font-medium">Servicio
                    <select class="ds-input min-w-0" name="service_id" required :key="company">
                        <option value="">{{ scoped(options.services, company).length ? 'Selecciona un servicio' : 'Sin servicios visibles en el inventario' }}</option>
                        <option v-for="o in scoped(options.services, company)" :value="o.id" :key="o.id">{{ o.name }}</option>
                    </select>
                </label>
                <label class="grid min-w-0 content-start gap-1.5 font-medium">Gravedad
                    <select class="ds-input" name="severity" required>
                        <option value="">Selecciona la gravedad</option><option value="baja">Baja</option><option value="media">Media</option>
                        <option value="alta">Alta</option><option value="critica">Crítica</option>
                    </select>
                </label>
                <label class="grid content-start gap-1.5 font-medium">Fecha y hora del incidente (UTC)
                    <input class="ds-input min-w-0" required type="datetime-local" name="occurred_at" />
                </label>
                <label class="grid min-w-0 content-start gap-1.5 font-medium">Medidas de respuesta
                    <textarea class="ds-input h-auto py-2" rows="3" name="measures" maxlength="10000" required />
                </label>
                <Choices :key="'risks-' + company" name="risks" label="Riesgos afectados" :options="scoped(options.origins?.risk, company)" />
            </template>
            <template v-if="resource === 'audits'">
                <label class="grid min-w-0 content-start gap-1.5 font-medium">Inicio<input class="ds-input min-w-0" name="starts_on" type="date" v-model="starts" required /></label>
                <label class="grid min-w-0 content-start gap-1.5 font-medium">Fin<input class="ds-input min-w-0" name="ends_on" type="date" v-model="ends" :min="starts" required /></label>
                <label v-if="officer && (!ends || ends >= today)" class="grid min-w-0 content-start gap-1.5 font-medium sm:col-span-2">Auditor externo de certificación
                    <select class="ds-input min-w-0" name="reader_id">
                        <option value="">Sin acceso externo</option>
                        <option v-for="o in options.users" :key="o.id" :value="o.id">{{ o.name }} · #{{ o.id }}</option>
                    </select>
                    <span class="text-xs font-normal text-muted">La cuenta individual solo podrá consultar esta auditoría durante el período indicado.</span>
                </label>
            </template>
            <Choices v-if="resource === 'incidents' || resource === 'audits'" :key="'versions-' + company" name="versions" label="Evidencias verificadas" :options="scoped(options.versions, company)" />
        </TaskForm>
    </WorkDialog>
</template>
