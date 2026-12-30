<script setup lang="ts">
import { computed, nextTick, ref } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import { CheckCheck, Download, Undo2 } from 'lucide-vue-next'
import TSortHeader from '../../../Design/TSortHeader.vue'
import { useTableSort } from '../../../Design/tableSort'
import TButton from '../../../Design/TButton.vue'
import TField from '../../../Design/TField.vue'
import TStatus from '../../../Design/TStatus.vue'
import PositionHint from '../../../Design/PositionHint.vue'
import type { Entry, Mapping, Plan, Row } from '../types'

const props = defineProps<{ plan: Plan, mapping: Mapping, positions: Entry[], staffed: Record<number, number[]>, company: number }>()
const url = '/intercambio/cargas/' + props.plan.id
const pending = computed(() => props.plan.rows.filter(row => !row.done))
const valid = computed(() => pending.value.filter(row => !row.error))
const rejected = computed(() => pending.value.filter(row => row.error))
const done = computed(() => props.plan.rows.filter(row => row.done))
const processedActions = computed(() => new Set(done.value.map(row => row.done)).size)
const open = computed(() => !props.plan.reverted_at && pending.value.length > 0)
const filter = ref<'all' | 'pending' | 'valid' | 'rejected' | 'done'>('all')
const visible = computed(() => ({
    all: props.plan.rows, pending: pending.value, valid: valid.value, rejected: rejected.value, done: done.value,
})[filter.value])
function outcome(row: Row) {
    if (props.plan.reverted_at) {
        if (!row.done) return 'Sin aplicar'
        return (props.plan.protected.includes(row.done) ? 'Protegida' : 'Revertida') + ' · #' + row.done
    }
    if (row.done) return 'Procesada · #' + row.done
    if (row.error) return 'Revisar'
    return (row.before ? 'Actualizar #' : 'Crear · grupo ') + row.key.split(':')[1]
}
const order = useTableSort(() => visible.value, {
    number: row => row.number,
    result: row => outcome(row),
    name: row => row.fields.name,
    owner_position: row => row.fields.owner_position,
    due_on: row => row.fields.due_on,
    progress: row => row.fields.progress && Number.isFinite(Number(row.fields.progress)) ? Number(row.fields.progress) : null,
})
const selected = ref<number[]>([])
const selectedIds = computed(() => new Set(selected.value))
const hiddenCount = computed(() => selected.value.length - visible.value.filter(row => selectedIds.value.has(row.number)).length)

// Corregir modifica filas individuales. Aplicar incluye todas las filas de cada acción.
const groups = computed(() => new Set(pending.value.filter(row => selectedIds.value.has(row.number)).map(row => row.key)))
const affected = computed(() => pending.value.filter(row => groups.value.has(row.key)))
const invalidSelection = computed(() => affected.value.some(row => row.error))
const updates = computed(() => new Set(affected.value.filter(row => row.before).map(row => row.key)).size)
const creates = computed(() => groups.value.size - updates.value)
const changes = props.mapping.columns.filter(col => ['name', 'owner_position', 'due_on', 'progress'].includes(col.field))
const details = props.mapping.columns.filter(col => !changes.includes(col))
const apply = useForm({ revision: props.plan.revision, rows: [] as number[], changes: changes.map(col => col.field) })
const edit = useForm({ revision: props.plan.revision, rows: [] as number[], fields: {} as Record<string, string>, choice: '' })
const reverse = useForm({ reason: '' })
const busy = computed(() => apply.processing || edit.processing || reverse.processing)
const field = ref('due_on')
const value = ref('')
const showReverse = ref(false)
const reversal = ref<HTMLElement>()
async function toggleReversal(open: boolean) {
    if (busy.value) return
    reverse.resetAndClearErrors()
    showReverse.value = open
    await nextTick()
    const control = reversal.value?.querySelector<HTMLElement>(open ? 'input' : 'button')
    control?.focus()
    reversal.value?.scrollIntoView({ block: 'nearest' })
}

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
    if (!selected.value.length || invalidSelection.value || busy.value) return
    apply.rows = [...selected.value]
    apply.post(url + '/aplicar')
}
const positionsByName = computed(() => new Map(props.positions.map(position => [position.name, position.id])))
function vacant(name: string) {
    const id = positionsByName.value.get(name)
    return id && !props.staffed[props.company]?.includes(id)
}
const display = (value: string | number) => value || (value === 0 ? '0' : '—')
const rows = (count: number) => count + (count === 1 ? ' fila' : ' filas')
function changed(row: Row, field: string) {
    return row.before && field in row.before && row.fields[field] !== '' && String(row.before[field]) !== row.fields[field]
}
</script>

<template>
    <section class="ds-panel @container grid grid-cols-1 gap-5 wrap-anywhere">
        <header class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="ds-title">Carga #{{ plan.id }} · {{ mapping.name }}</h2>
                    <TStatus v-if="plan.reverted_at" tone="neutral">Reversión registrada</TStatus>
                    <TStatus v-else-if="!pending.length" tone="success">Carga completada</TStatus>
                    <TStatus v-else-if="done.length" tone="info">Carga parcial</TStatus>
                    <TStatus v-else-if="rejected.length" tone="warning">Requiere revisión</TStatus>
                    <TStatus v-else tone="info">Lista para aplicar</TStatus>
                </div>
                <p v-if="plan.reverted_at" class="ds-description">
                    Carga cerrada. Se muestran los datos del archivo.
                    <span v-if="plan.protected.length">Se conservaron las acciones con cambios posteriores o dependencias ({{ [...new Set(plan.protected)].join(', ') }}).</span>
                </p>
                <p v-else-if="!pending.length" class="ds-description">
                    {{ rows(done.length) }} · {{ processedActions }} {{ processedActions === 1 ? 'acción' : 'acciones' }}.
                    Abre el enlace de cada fila para consultar la acción actual.
                </p>
                <p v-else class="ds-description tabular-nums">
                    {{ rows(plan.rows.length) }} · {{ valid.length }} {{ valid.length === 1 ? 'lista' : 'listas' }} · {{ rejected.length }} por revisar
                    <span v-if="done.length"> · {{ done.length }} {{ done.length === 1 ? 'procesada' : 'procesadas' }}</span>
                </p>
            </div>
            <a v-if="rejected.length" :href="url + '/rechazos'" class="inline-flex min-h-10 items-center gap-2 font-semibold text-brand hover:underline">
                <Download :size="16" aria-hidden="true" />Descargar rechazos
            </a>
        </header>

        <div class="grid grid-cols-1 gap-3">
            <div v-if="open" class="flex flex-wrap items-center gap-3">
                <select v-if="done.length || (rejected.length && valid.length)" v-model="filter" class="ds-input min-w-0" aria-label="Filtrar filas">
                    <option value="all">Todas las filas ({{ plan.rows.length }})</option>
                    <option v-if="done.length" value="pending">Pendientes ({{ pending.length }})</option>
                    <option v-if="valid.length" value="valid">Listas ({{ valid.length }})</option>
                    <option v-if="rejected.length" value="rejected">Por revisar ({{ rejected.length }})</option>
                    <option v-if="done.length" value="done">Procesadas ({{ done.length }})</option>
                </select>
                <TButton v-if="valid.length && filter !== 'rejected' && filter !== 'done'" variant="secondary" :disabled="busy" @click="selected = valid.map(row => row.number)">
                    <template #icon><CheckCheck /></template>Seleccionar válidas
                </TButton>
                <TButton v-if="selected.length" variant="ghost" :disabled="busy" @click="selected = []; value = ''">Quitar selección</TButton>
                <p v-if="!selected.length" class="text-sm text-muted">Selecciona las filas para corregirlas o aplicarlas.</p>
                <a v-else href="#seleccion-carga" class="font-semibold text-brand hover:underline">
                    Ver selección ({{ selected.length }})
                </a>
            </div>
            <div role="region" aria-label="Filas de la carga" tabindex="0" class="max-h-[58dvh] overflow-auto rounded-xl border border-line">
                <table role="table" class="block w-full text-left text-sm @4xl:table @4xl:table-fixed">
                    <caption class="sr-only">Vista previa de la matriz de acciones</caption>
                    <thead role="rowgroup" class="bg-soft text-xs text-muted @max-4xl:block @4xl:sticky @4xl:top-0">
                        <tr role="row" class="@max-4xl:flex @max-4xl:flex-wrap @max-4xl:gap-x-3 @max-4xl:p-2">
                            <TSortHeader :order column="number" label="Fila" class="@4xl:w-20 @4xl:p-3" />
                            <TSortHeader :order column="result" label="Resultado" class="@4xl:w-44 @4xl:p-3" />
                            <TSortHeader v-for="col in changes" :key="col.field" :order :column="col.field" :label="col.header"
                                class="@4xl:p-3" :class="col.field === 'name' && '@4xl:w-[30%]'" />
                        </tr>
                    </thead>
                    <tbody role="rowgroup" class="block divide-y divide-line @4xl:table-row-group">
                        <tr v-for="row in order.rows.value" :key="row.number" role="row"
                            class="grid grid-cols-[auto_minmax(0,1fr)] items-start gap-3 p-3 align-top hover:bg-teal-50/40 @4xl:table-row"
                            :class="selectedIds.has(row.number) && 'bg-teal-50'">
                            <th role="rowheader" scope="row" class="font-medium @4xl:p-3">
                                <label class="flex min-h-7 items-center gap-2 tabular-nums">
                                    <input v-if="open && !row.done" v-model="selected" type="checkbox" :value="row.number"
                                        :disabled="busy" :aria-label="'Seleccionar fila ' + row.number" class="size-4 accent-brand">
                                    <span><span class="@4xl:hidden">Fila </span>{{ row.number }}</span>
                                </label>
                            </th>
                            <td role="cell" class="min-w-0 @4xl:p-3">
                                <TStatus v-if="plan.reverted_at" tone="neutral">
                                    {{ outcome(row) }}
                                </TStatus>
                                <Link v-else-if="row.done" :href="'/acciones?id=' + row.done" class="inline-flex rounded-full hover:underline">
                                    <TStatus tone="success">{{ outcome(row) }}</TStatus>
                                </Link>
                                <TStatus v-else :tone="row.error ? 'warning' : 'info'">
                                    {{ outcome(row) }}
                                </TStatus>
                                <p v-if="row.error" class="mt-2 text-xs leading-5 text-warning">{{ row.error }}</p>
                                <p v-if="!row.done && groups.has(row.key) && !selectedIds.has(row.number)" class="mt-1 text-xs text-brand">Incluida al aplicar</p>
                                <select v-if="Object.keys(row.choices).length && open" :value="row.choice ?? ''"
                                    :aria-label="'Confirmar coincidencia de fila ' + row.number" :disabled="busy"
                                    class="ds-input mt-2 w-full min-w-0" @change="confirmMatch($event, row)">
                                    <option disabled value="">Resolver coincidencia…</option>
                                    <option v-for="(label, key) in row.choices" :key="key" :value="key">{{ label }}</option>
                                </select>
                            </td>
                            <td v-for="col in changes" :key="col.field" role="cell" class="col-span-full min-w-0 tabular-nums @4xl:p-3">
                                <span aria-hidden="true" class="ds-label mb-1 block @4xl:hidden">{{ col.header }}</span>
                                <span v-if="changed(row, col.field)" class="mb-1 block text-xs text-muted">Antes · {{ display(row.before![col.field]) }}</span>
                                <span :class="[col.field === 'name' && 'font-semibold', changed(row, col.field) && 'font-semibold text-brand']">{{ display(row.fields[col.field]) }}</span>
                                <template v-if="col.field === 'name'">
                                    <template v-for="detail in details" :key="detail.field">
                                        <p v-if="row.fields[detail.field]" class="mt-1 text-xs leading-5 text-muted">{{ detail.header }} · {{ row.fields[detail.field] }}</p>
                                    </template>
                                </template>
                                <span v-if="col.field === 'owner_position' && open && !row.done && vacant(row.fields[col.field])" class="mt-1 block text-xs text-muted">
                                    Sin titular vigente en esta empresa
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div v-if="open && selected.length" id="seleccion-carga" tabindex="-1" class="grid scroll-mt-5 grid-cols-1 gap-4">
            <div class="grid grid-cols-1 gap-3 rounded-xl bg-soft p-4">
                <p role="status" class="font-bold">
                    {{ rows(selected.length) }} {{ selected.length === 1 ? 'seleccionada' : 'seleccionadas' }}
                    <span v-if="hiddenCount" class="font-normal text-muted"> · {{ hiddenCount }} fuera del filtro</span>
                </p>
                <form class="grid grid-cols-1 items-start gap-4 @3xl:grid-cols-[1fr_1fr_auto]" @submit.prevent="correct">
                    <label class="grid min-w-0 gap-1.5 font-medium">Corregir {{ rows(selected.length) }}
                        <select v-model="field" class="ds-input w-full min-w-0 font-normal" :disabled="busy" @change="value = ''">
                            <option v-for="col in mapping.columns" :key="col.field" :value="col.field">{{ col.header }}</option>
                        </select>
                    </label>
                    <div v-if="field === 'owner_position'" class="grid min-w-0 gap-1.5">
                        <label v-if="positions.length" class="grid min-w-0 gap-1.5 font-medium">Nuevo cargo responsable
                            <select v-model="value" class="ds-input w-full min-w-0 font-normal" required :disabled="busy">
                                <option value="">Seleccionar…</option>
                                <option v-for="position in positions" :key="position.id" :value="position.name">{{ position.name }}</option>
                            </select>
                        </label>
                        <PositionHint :positions :staffed :company-id="company" :position-id="positionsByName.get(value)" />
                    </div>
                    <TField v-else v-model="value" label="Nuevo valor" :placeholder="field === 'due_on' ? 'AAAA-MM-DD' : ''" maxlength="2000" :disabled="busy" />
                    <TButton type="submit" variant="secondary" class="@3xl:mt-[26px]" :loading="edit.processing"
                        :disabled="busy || (['name', 'due_on', 'owner_position'].includes(field) && !value.trim())">Corregir y revalidar</TButton>
                </form>
            </div>
            <p v-if="invalidSelection" role="alert" class="text-warning">Corrige o desmarca las filas con errores antes de aplicar la selección.</p>
            <form v-else class="grid grid-cols-1 gap-4" @submit.prevent="save">
                <fieldset v-if="updates" class="flex min-w-0 flex-wrap gap-x-5 gap-y-2">
                    <legend class="mb-2 font-semibold">Campos que se actualizarán en acciones existentes</legend>
                    <label v-for="col in changes" :key="col.field" class="flex items-center gap-2">
                        <input v-model="apply.changes" type="checkbox" :value="col.field" :disabled="busy" class="size-4 shrink-0 accent-brand">{{ col.header }}
                    </label>
                </fieldset>
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="min-w-0 basis-72 grow">
                        <p class="font-semibold">
                            <span v-if="creates">{{ creates }} {{ creates === 1 ? 'acción nueva' : 'acciones nuevas' }}</span>
                            <span v-if="creates && updates"> · </span>
                            <span v-if="updates">{{ updates }} {{ updates === 1 ? 'acción existente' : 'acciones existentes' }}</span>
                        </p>
                        <p v-if="affected.length > selected.length" class="mt-1 text-warning">
                            {{ affected.length - selected.length === 1 ? 'Se incluye 1 fila más' : 'Se incluyen ' + rows(affected.length - selected.length) + ' más' }} de las mismas acciones.
                        </p>
                        <p class="mt-1 text-xs leading-5 text-muted">
                            Se incluyen los códigos y vínculos de cada grupo.
                            <span v-if="creates">Las acciones nuevas usan todos los campos.</span>
                            Las ausentes se conservan.
                        </p>
                    </div>
                    <TButton type="submit" :loading="apply.processing" :disabled="busy">Aplicar {{ rows(affected.length) }}</TButton>
                </div>
            </form>
        </div>
        <div ref="reversal" v-if="done.length && !plan.reverted_at" class="border-t border-line pt-4">
            <TButton v-if="!showReverse" variant="secondary" :disabled="busy" @click="toggleReversal(true)">
                <template #icon><Undo2 /></template>Revertir carga
            </TButton>
            <form v-else class="grid grid-cols-1 gap-4" @keydown.esc.prevent="toggleReversal(false)" @submit.prevent="reverse.post(url + '/revertir')">
                <h3 class="font-display text-base font-bold">Revertir carga #{{ plan.id }} · {{ rows(done.length) }}</h3>
                <p class="text-muted">Se cerrará la carga y se desharán los cambios de las filas procesadas. Las acciones con cambios posteriores o dependencias quedarán protegidas.</p>
                <TField v-model="reverse.reason" label="Motivo de la reversión" :error="reverse.errors.reason" minlength="5" maxlength="1000" required />
                <div class="flex flex-wrap gap-3">
                    <TButton type="submit" variant="danger" :disabled="busy" :loading="reverse.processing">Confirmar reversión</TButton>
                    <TButton variant="secondary" :disabled="busy" @click="toggleReversal(false)">Cancelar</TButton>
                </div>
            </form>
        </div>
    </section>
</template>
