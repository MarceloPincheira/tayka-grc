<script setup lang="ts">
import { computed, ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { Download } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TField from '../../Design/TField.vue'
import TStatus from '../../Design/TStatus.vue'
import PositionHint from '../../Design/PositionHint.vue'
import type { Entry, Mapping, Plan, Row } from './types'

const props = defineProps<{ plan: Plan, mapping: Mapping, positions: Entry[], staffed: Record<number, number[]>, company: number }>()
const url = '/intercambio/cargas/' + props.plan.id
const selected = ref<number[]>([])
const rejected = computed(() => props.plan.rows.filter(row => row.error))
const pending = computed(() => props.plan.rows.filter(row => !row.done))
const valid = computed(() => pending.value.filter(row => !row.error))
const done = computed(() => props.plan.rows.length - pending.value.length)
const groups = computed(() => new Set(props.plan.rows.filter(row => selected.value.includes(row.number)).map(row => row.key)))
const affected = computed(() => pending.value.filter(row => groups.value.has(row.key)))
const invalidSelection = computed(() => affected.value.some(row => row.error))
const changes = props.mapping.columns.filter(col => ['name','owner_position','due_on','progress'].includes(col.field))
const apply = useForm({ revision: props.plan.revision, rows: [] as number[], changes: changes.map(col => col.field) })
const edit = useForm({ revision: props.plan.revision, rows: [] as number[], fields: {} as Record<string, string>, choice: '' })
const reverse = useForm({ reason: '' })
const field = ref('due_on')
const value = ref('')
const showReverse = ref(false)
const filter = ref('all')
const visible = computed(() => props.plan.rows.filter(row => filter.value === 'all' || (filter.value === 'rejected' ? row.error : !row.done)))
function correct() {
    edit.rows = [...selected.value]
    edit.fields = { [field.value]: value.value }
    edit.choice = ''
    edit.post(url + '/corregir')
}
function confirmMatch(event: Event, row: Row) {
    edit.rows = [row.number]
    edit.fields = {}
    edit.choice = (event.target as HTMLSelectElement).value
    edit.post(url + '/corregir')
}
function save() {
    apply.rows = selected.value
    apply.post(url + '/aplicar')
}
const positionsByName = computed(() => new Map(props.positions.map(position => [position.name, position.id])))
function vacant(name: string) {
    const id = positionsByName.value.get(name)
    return id && !props.staffed[props.company]?.includes(id)
}
const display = (value: string | number) => value || (value === 0 ? '0' : '—')
function changed(row: Row, field: string) {
    return row.before && field in row.before && row.fields[field] !== '' && String(row.before[field]) !== row.fields[field]
}
</script>

<template>
    <section class="ds-panel grid gap-5">
        <header class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="ds-title">Carga #{{ plan.id }} · {{ mapping.name }}</h2>
                <p class="ds-description">{{ plan.rows.length }} filas · {{ done }} procesadas · {{ valid.length }} listas · {{ rejected.length }} por revisar</p>
            </div>
            <a v-if="rejected.length" :href="url + '/rechazos'" class="flex items-center gap-2 font-semibold text-brand">
                <Download :size="16" aria-hidden="true" />Descargar rechazos
            </a>
        </header>
        <p v-if="plan.reverted_at" class="rounded-lg bg-soft p-4">
            Reversión registrada.
            <span v-if="plan.protected.length">Acciones que se conservaron por cambios posteriores o dependencias · {{ plan.protected.join(', ') }}</span>
        </p>
        <template v-else-if="pending.length">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <TButton variant="secondary" size="sm" @click="selected = valid.map(row => row.number)">Seleccionar válidas</TButton>
                    <TButton variant="ghost" size="sm" @click="selected = []">Quitar selección</TButton>
                </div>
                <select v-model="filter" class="ds-input" aria-label="Filtrar filas">
                    <option value="all">Todas las filas</option><option value="pending">Pendientes</option><option value="rejected">Por revisar</option>
                </select>
            </div>
            <form v-if="selected.length" class="grid min-w-0 items-end gap-4 rounded-lg bg-soft p-4 lg:grid-cols-[1fr_1fr_auto]" @submit.prevent="correct">
                <label class="grid min-w-0 gap-1.5 font-medium">Corregir {{ selected.length }} {{ selected.length === 1 ? 'fila' : 'filas' }}
                    <select v-model="field" class="ds-input min-w-0" @change="value = ''">
                        <option v-for="col in mapping.columns" :key="col.field" :value="col.field">{{ col.header }}</option>
                    </select>
                </label>
                <div v-if="field === 'owner_position'" class="grid min-w-0 gap-1.5">
                    <label v-if="positions.length" class="grid min-w-0 gap-1.5 font-medium">Nuevo cargo responsable
                        <select v-model="value" class="ds-input min-w-0" required>
                            <option value="">Seleccionar…</option>
                            <option v-for="position in positions" :key="position.id" :value="position.name">{{ position.name }}</option>
                        </select>
                    </label>
                    <PositionHint :positions :staffed :company-id="company" :position-id="positionsByName.get(value)" />
                </div>
                <TField v-else v-model="value" label="Nuevo valor" :placeholder="field === 'due_on' ? 'AAAA-MM-DD' : ''" maxlength="2000" />
                <TButton type="submit" variant="secondary" :loading="edit.processing" :disabled="field === 'owner_position' && !value">Corregir y revalidar</TButton>
            </form>
        </template>
        <div class="max-h-[55vh] overflow-auto rounded-lg border border-line">
            <table class="w-full text-left text-sm">
                <caption class="sr-only">Vista previa de la matriz de acciones</caption>
                <thead class="sticky top-0 bg-soft text-xs text-muted">
                    <tr>
                        <th class="p-3">Fila</th><th class="min-w-64 p-3">Validación y coincidencias</th>
                        <th v-for="col in mapping.columns" :key="col.field" class="min-w-36 p-3">{{ col.header }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <tr v-for="row in visible" :key="row.number" class="align-top" :class="selected.includes(row.number) && 'bg-teal-50'">
                        <td class="p-3">
                            <label class="flex items-center gap-2 tabular-nums">
                                <input v-if="!plan.reverted_at && !row.done" v-model="selected" type="checkbox" :value="row.number" :aria-label="'Seleccionar fila ' + row.number" class="size-4 accent-brand">{{ row.number }}
                            </label>
                        </td>
                        <td class="grid gap-2 p-3">
                            <TStatus class="justify-self-start" :tone="row.done ? 'success' : row.error ? 'warning' : 'info'">
                                {{ row.done ? 'Procesada · #' + row.done : row.error ? 'Revisar' : row.before ? 'Actualizar #' + row.key.split(':')[1] : 'Crear · grupo ' + row.key.split(':')[1] }}
                            </TStatus>
                            <p v-if="row.error" class="text-xs text-warning">{{ row.error }}</p>
                            <select v-if="Object.keys(row.choices).length && !plan.reverted_at" :value="row.choice ?? ''"
                                :aria-label="'Confirmar coincidencia de fila ' + row.number" :disabled="edit.processing"
                                class="ds-input max-w-64" @change="confirmMatch($event, row)">
                                <option disabled value="">Resolver coincidencia…</option>
                                <option v-for="(label, key) in row.choices" :key="key" :value="key">{{ label }}</option>
                            </select>
                        </td>
                        <td v-for="col in mapping.columns" :key="col.field" class="max-w-80 p-3 break-words">
                            <span v-if="changed(row, col.field)" class="mb-1 block text-xs text-muted">Antes · {{ display(row.before![col.field]) }}</span>
                            <span :class="changed(row, col.field) && 'font-semibold text-brand'">{{ display(row.fields[col.field]) }}</span>
                            <span v-if="col.field === 'owner_position' && !row.done && vacant(row.fields[col.field])" class="mt-1 block text-xs text-muted">
                                Sin titular vigente en esta empresa
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <form v-if="pending.length && !plan.reverted_at" class="grid gap-3" @submit.prevent="save">
            <fieldset class="flex flex-wrap gap-4">
                <legend class="mb-2 font-medium">Campos que se actualizarán en acciones existentes</legend>
                <label v-for="col in changes" :key="col.field" class="flex items-center gap-2"><input v-model="apply.changes" type="checkbox" :value="col.field" class="size-4 accent-brand">{{ col.header }}</label>
            </fieldset>
            <p class="text-xs leading-5 text-muted">Se incluyen todas las filas del mismo grupo con sus vínculos y códigos. Las acciones nuevas usan todos los campos. Las ausentes se conservan.</p>
            <p v-if="invalidSelection" role="alert" class="text-warning">Corrige o desmarca los grupos que requieren revisión.</p>
            <TButton type="submit" :loading="apply.processing" :disabled="!selected.length || invalidSelection" class="justify-self-start">
                Aplicar {{ affected.length }} {{ affected.length === 1 ? 'fila' : 'filas' }}
            </TButton>
        </form>
        <div v-if="done && !plan.reverted_at" class="border-t border-line pt-4">
            <TButton v-if="!showReverse" variant="secondary" @click="showReverse = true">Revertir carga</TButton>
            <form v-else class="grid gap-4" @submit.prevent="reverse.post(url + '/revertir')">
                <p class="text-muted">Se cerrará esta carga y se revertirán las filas procesadas. Los registros editados posteriormente quedarán protegidos.</p>
                <TField v-model="reverse.reason" label="Motivo de la reversión" minlength="5" maxlength="1000" required />
                <div class="flex flex-wrap gap-3">
                    <TButton type="submit" variant="danger" :loading="reverse.processing">Confirmar reversión</TButton>
                    <TButton variant="secondary" @click="showReverse = false">Cancelar</TButton>
                </div>
            </form>
        </div>
    </section>
</template>
