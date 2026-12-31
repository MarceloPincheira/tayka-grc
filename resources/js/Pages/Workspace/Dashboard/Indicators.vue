<script setup lang="ts">
import { computed, nextTick, ref } from 'vue'
import { ChevronRight, Pencil, Plus } from 'lucide-vue-next'
import { useForm } from '@inertiajs/vue3'
import WorkDialog from '../../Compliance/Shared/WorkDialog.vue'
import MeasureIndicator from './MeasureIndicator.vue'
import MeasurementSource from './MeasurementSource.vue'
import { indicatorValue } from './indicatorValue'
import TButton from '../../../Design/TButton.vue'
import TStatus from '../../../Design/TStatus.vue'
import TField from '../../../Design/TField.vue'
import { calendarDate, decimalValue, lookup, type Indicator, type IndicatorMetric, type Company } from '../types'
const props = defineProps<{ companies:Company[]; editable:number[]; indicators:Indicator[]; metrics:IndicatorMetric[]; today?:string; from?:string; until?:string }>()
const editing = ref<Indicator | null>()
const source = ref<{ item: Indicator; row: Indicator['history'][number] }>()
const form = useForm({ name: '', kind: 'KPI', company_id: '', objective: '', unit: '', threshold: '', direction: 'min', metric: '' })

function open(item: Indicator | null) {
    const company = item?.company_id ?? (props.editable.length === 1 ? props.editable[0] : '')
    form.defaults({
        company_id: String(company), name: item?.name ?? '', kind: item?.kind ?? 'KPI',
        objective: item?.objective ?? '', unit: item?.unit ?? '', direction: item?.direction ?? 'min',
        metric: item?.metric ?? '',
        threshold: item?.threshold == null ? '' : String(Number(item.threshold)).replace('.', ','),
    })
    form.resetAndClearErrors()
    editing.value = item
}

function save() {
    const id = editing.value?.id
    const company = Number(form.company_id)
    const name = form.name.trim()
    form.transform(data => ({
        ...data, unit: selectedMetric.value?.unit ?? data.unit, threshold: decimalValue(data.threshold), objective: data.kind === 'OKR' ? data.objective : '',
    })).post(id ? '/indicadores/' + id : '/indicadores', {
        preserveScroll: true,
        onSuccess: async () => {
            editing.value = undefined
            if (!id) filter.value = ''
            await nextTick()
            if (id) {
                document.getElementById('editar-indicador-' + id)?.focus({ preventScroll: true })
                return
            }
            const item = props.indicators.find(row => row.company_id === company && row.name === name)
            const panel = document.getElementById('indicador-' + item?.id)
            if (panel instanceof HTMLDetailsElement) {
                panel.open = true
                panel.querySelector<HTMLInputElement>('input[type=date]')?.focus()
                panel.scrollIntoView({ block: 'nearest' })
            }
        },
    })
}
const ok=(x:Indicator)=>x.direction==='max'?Number(x.history[0].value)<=Number(x.threshold):Number(x.history[0].value)>=Number(x.threshold)
const unmeasured = computed(() => props.indicators.filter(row => !row.history.length).length)
const outsideThreshold = (row: Indicator) => !!row.history.length && row.threshold !== null && !ok(row)
const warnings = computed(() => props.indicators.filter(outsideThreshold).length)
const filter = ref('')
const visible = computed(() => props.indicators.filter(row => {
    switch (filter.value) {
        case 'manual': return !row.metric
        case 'calculated': return !!row.metric
        case 'pending': return !row.history.length
        case 'warning': return outsideThreshold(row)
        default: return true
    }
}))
const metricByKey = computed(() => new Map(props.metrics.map(metric => [metric.key, metric])))
const selectedMetric = computed(() => metricByKey.value.get(form.metric))
function available(metric: IndicatorMetric) {
    return metric.key === editing.value?.metric || metric.companies.includes(Number(form.company_id))
}
function useSuggestedName() {
    if (!form.name && selectedMetric.value) form.name = selectedMetric.value.label
}
</script>
<template>
<section class="ds-panel">
    <div class="flex flex-wrap items-center gap-3">
        <h2 class="ds-title mr-auto">Indicadores y objetivos</h2>
        <TStatus v-if="warnings" tone="warning">{{warnings}} fuera del umbral</TStatus>
        <span v-if="unmeasured" class="text-muted">{{unmeasured}} sin mediciones</span>
        <TButton v-if="editable.length" @click="open(null)"><template #icon><Plus/></template>Nuevo indicador</TButton>
    </div>
    <label v-if="indicators.length" class="mt-4 grid max-w-64 gap-1.5 text-sm font-medium">
        Filtrar indicadores
        <select v-model="filter" class="ds-input font-normal">
            <option value="">Todos</option>
            <option value="calculated">Calculados por Tayka GRC</option>
            <option value="manual">Medición manual</option>
            <option value="pending">Sin mediciones</option>
            <option value="warning">Fuera del umbral</option>
        </select>
    </label>
    <WorkDialog v-if="editing !== undefined" :title="editing ? 'Editar indicador' : 'Nuevo indicador'"
        :dirty="form.isDirty" @close="editing=undefined">
        <form class="grid items-start gap-4 sm:grid-cols-2" @submit.prevent="save">
            <p v-if="editing?.has_measurements" class="col-span-full text-sm text-muted">Ya hay mediciones registradas. Se conservan la fuente, el tipo y la unidad para poder comparar los valores históricos.</p>
            <label class="grid gap-2">Empresa<select class="ds-input" v-model="form.company_id" :disabled="!!editing" required @change="selectedMetric && !available(selectedMetric) && (form.metric = '')"><option value="">Seleccionar</option><option v-for="id in editing ? [form.company_id] : editable" :key="id" :value="id">{{ lookup(companies,id) }}</option></select></label>
            <label class="grid gap-2">Fuente de medición
                <select v-model="form.metric" class="ds-input" :disabled="editing?.has_measurements" @change="useSuggestedName">
                    <option value="">Registro manual</option>
                    <option v-for="metric in metrics" :key="metric.key" :value="metric.key" :disabled="!available(metric)">{{ metric.label }}</option>
                </select>
            </label>
            <p v-if="selectedMetric" class="text-sm text-muted sm:col-span-full">{{ selectedMetric.description }}</p>
            <label class="grid gap-2">Tipo<select class="ds-input" v-model="form.kind" :disabled="editing?.has_measurements"><option value="KPI">Desempeño · KPI</option><option value="KRI">Riesgo · KRI</option><option value="OKR">Resultado clave · OKR</option></select></label>
            <TField v-if="form.kind==='OKR'" label="Objetivo" v-model="form.objective" maxlength="255" required/>
            <TField label="Nombre" v-model="form.name" maxlength="140" :error="form.errors.name" required/>
            <TField v-if="!selectedMetric" label="Unidad" v-model="form.unit" :disabled="editing?.has_measurements" maxlength="40" required placeholder="Horas, %, casos…"/>
            <label class="grid gap-2">Criterio<select v-model="form.direction" class="ds-input"><option value="min">Mínimo</option><option value="max">Máximo</option></select></label>
            <TField label="Umbral opcional" v-model="form.threshold" inputmode="decimal" placeholder="Ej. 99,5" :error="form.errors.threshold"/>
            <p v-for="error in [form.errors.company_id, form.errors.unit, form.errors.kind, form.errors.direction, form.errors.objective, form.errors.metric].filter(Boolean)"
                :key="error" role="alert" class="col-span-full text-danger">{{error}}</p>
            <div class="col-span-full flex flex-wrap justify-end gap-2">
                <TButton type="submit" :loading="form.processing">{{editing ? 'Guardar cambios' : 'Guardar indicador'}}</TButton>
                <TButton variant="ghost" :disabled="form.processing" @click="editing=undefined">Cancelar</TButton>
            </div>
        </form>
    </WorkDialog>
    <p v-if="!indicators.length" class="ds-description mt-4">Sin indicadores registrados.</p>
    <p v-else-if="!visible.length" class="ds-description mt-4">Sin indicadores para este filtro.</p>
    <div v-for="item in visible" :key="item.id" class="mt-4 flex items-start gap-3 border-t border-line pt-4">
        <details :id="'indicador-' + item.id" class="group min-w-0 grow">
            <summary class="flex flex-wrap items-center gap-3 wrap-anywhere">
                <ChevronRight :size="16" aria-hidden="true" class="shrink-0 text-brand group-open:rotate-90"/>
                <span class="font-semibold">{{ item.kind }} · {{ item.name }}</span>
                <span class="grow text-muted">{{ lookup(companies,item.company_id) }}</span>
                <span class="text-xs text-muted">{{ item.metric ? 'Calculado' : 'Manual' }}</span>
                <strong v-if="item.history.length">{{ indicatorValue(item, item.history[0].value) }}</strong>
                <span v-else class="text-xs text-muted">Sin mediciones en el período</span>
                <TStatus v-if="item.history.length && item.threshold!==null" :tone="ok(item)?'success':'warning'">{{ ok(item)?'Dentro del umbral':'Fuera del umbral' }}</TStatus>
            </summary>
            <p class="ds-description">{{ item.objective }} {{ item.threshold!==null?(item.direction==='max'?'Máximo ':'Mínimo ')+indicatorValue(item, item.threshold):'' }}</p>
            <p v-if="item.metric" class="ds-description">{{ metricByKey.get(item.metric)?.description }}</p>
            <MeasureIndicator v-if="(item.can_measure ?? item.editable) && (!item.metric || item.can_calculate)" :id="item.id" :history="item.history"
                :from :until :today :unit="item.unit" :automatic="!!item.metric"/>
            <p v-else-if="item.metric && !item.can_view_source" class="ds-description">Para consultar el origen de las mediciones, necesitas acceso a los datos de esta empresa en el módulo correspondiente.</p>
            <p v-for="row in item.history" :key="row.id" class="flex flex-wrap items-center gap-x-3 py-1 tabular-nums">
                <span><template v-if="row.period_from">{{ calendarDate(row.period_from) }} al </template>{{ calendarDate(row.period) }} · {{ indicatorValue(item, row.value) }}</span>
                <TButton v-if="row.metric && row.period_from && item.can_view_source" variant="ghost" size="sm"
                    :aria-label="'Ver origen de ' + item.name + ' al ' + calendarDate(row.period)" @click="source = { item, row }">
                    Ver origen
                </TButton>
            </p>
        </details>
        <TButton v-if="item.editable" size="sm" variant="secondary" class="shrink-0" :id="'editar-indicador-' + item.id"
            :aria-label="'Editar indicador ' + item.name" @click="open(item)">
            <template #icon><Pencil/></template>Editar
        </TButton>
    </div>
    <MeasurementSource v-if="source" :item="source.item" :row="source.row"
        :company="lookup(companies, source.item.company_id)" @close="source = undefined"/>
</section>
</template>
