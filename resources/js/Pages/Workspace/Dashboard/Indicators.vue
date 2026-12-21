<script setup lang="ts">
import { computed, nextTick, ref } from 'vue'
import { ChevronRight, Pencil, Plus } from 'lucide-vue-next'
import { useForm } from '@inertiajs/vue3'
import WorkDialog from '../../Compliance/Shared/WorkDialog.vue'
import MeasureIndicator from './MeasureIndicator.vue'
import TButton from '../../../Design/TButton.vue'
import TStatus from '../../../Design/TStatus.vue'
import TField from '../../../Design/TField.vue'
import { calendarDate, decimalValue, lookup, type Indicator, type Company } from '../types'
const props = defineProps<{ companies:Company[]; editable:number[]; indicators:Indicator[]; from?:string; until?:string }>()
const editing = ref<Indicator | null>()
const form = useForm({ name: '', kind: 'KPI', company_id: '', objective: '', unit: '', threshold: '', direction: 'min' })

function open(item: Indicator | null) {
    const company = item?.company_id ?? (props.editable.length === 1 ? props.editable[0] : '')
    form.defaults({
        company_id: String(company), name: item?.name ?? '', kind: item?.kind ?? 'KPI',
        objective: item?.objective ?? '', unit: item?.unit ?? '', direction: item?.direction ?? 'min',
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
        ...data, threshold: decimalValue(data.threshold), objective: data.kind === 'OKR' ? data.objective : '',
    })).post(id ? '/indicadores/' + id : '/indicadores', {
        preserveScroll: true,
        onSuccess: async () => {
            editing.value = undefined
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
const format=(n:string)=>Number(n).toLocaleString('es-CL',{maximumFractionDigits:4})
const ok=(x:Indicator)=>x.direction==='max'?Number(x.history[0].value)<=Number(x.threshold):Number(x.history[0].value)>=Number(x.threshold)
const unmeasured = computed(() => props.indicators.filter(row => !row.history.length).length)
const warnings = computed(() => props.indicators.filter(row => row.history.length && row.threshold!==null && !ok(row)).length)
</script>
<template>
<section class="ds-panel">
    <div class="flex flex-wrap items-center gap-3">
        <h2 class="ds-title mr-auto">Indicadores y objetivos</h2>
        <TStatus v-if="warnings" tone="warning">{{warnings}} fuera del umbral</TStatus>
        <span v-if="unmeasured" class="text-muted">{{unmeasured}} sin mediciones</span>
        <TButton v-if="editable.length" @click="open(null)"><template #icon><Plus/></template>Nuevo indicador</TButton>
    </div>
    <WorkDialog v-if="editing !== undefined" :title="editing ? 'Editar indicador' : 'Nuevo indicador'"
        :dirty="form.isDirty" @close="editing=undefined">
        <form class="grid items-start gap-4 sm:grid-cols-2" @submit.prevent="save">
            <p v-if="editing?.has_measurements" class="col-span-full text-sm text-muted">Ya hay mediciones registradas. Se conservan el tipo y la unidad para poder comparar los valores históricos.</p>
            <label class="grid gap-2">Empresa<select class="ds-input" v-model="form.company_id" :disabled="!!editing" required><option value="">Seleccionar</option><option v-for="id in editable" :key="id" :value="id">{{ lookup(companies,id) }}</option></select></label>
            <label class="grid gap-2">Tipo<select class="ds-input" v-model="form.kind" :disabled="editing?.has_measurements"><option value="KPI">Desempeño · KPI</option><option value="KRI">Riesgo · KRI</option><option value="OKR">Resultado clave · OKR</option></select></label>
            <TField v-if="form.kind==='OKR'" label="Objetivo" v-model="form.objective" maxlength="255" required/>
            <TField label="Nombre" v-model="form.name" maxlength="140" :error="form.errors.name" required/>
            <TField label="Unidad" v-model="form.unit" :disabled="editing?.has_measurements" maxlength="40" required placeholder="Horas, %, casos…"/>
            <label class="grid gap-2">Criterio<select v-model="form.direction" class="ds-input"><option value="min">Mínimo</option><option value="max">Máximo</option></select></label>
            <TField label="Umbral opcional" v-model="form.threshold" inputmode="decimal" placeholder="Ej. 99,5" :error="form.errors.threshold"/>
            <p v-for="error in [form.errors.company_id, form.errors.unit, form.errors.kind, form.errors.direction, form.errors.objective].filter(Boolean)"
                :key="error" role="alert" class="col-span-full text-danger">{{error}}</p>
            <div class="col-span-full flex flex-wrap justify-end gap-2">
                <TButton type="submit" :loading="form.processing">{{editing ? 'Guardar cambios' : 'Guardar indicador'}}</TButton>
                <TButton variant="ghost" :disabled="form.processing" @click="editing=undefined">Cancelar</TButton>
            </div>
        </form>
    </WorkDialog>
    <p v-if="!indicators.length" class="ds-description mt-4">Sin indicadores registrados.</p>
    <div v-for="item in indicators" :key="item.id" class="mt-4 flex items-start gap-3 border-t border-line pt-4">
        <details :id="'indicador-' + item.id" class="group min-w-0 grow">
            <summary class="flex flex-wrap items-center gap-3 wrap-anywhere">
                <ChevronRight :size="16" aria-hidden="true" class="shrink-0 text-brand group-open:rotate-90"/>
                <span class="font-semibold">{{ item.kind }} · {{ item.name }}</span>
                <span class="grow text-muted">{{ lookup(companies,item.company_id) }}</span>
                <strong v-if="item.history.length">{{ format(item.history[0].value) }} {{ item.unit }}</strong>
                <span v-else class="text-xs text-muted">Sin mediciones en el período</span>
                <TStatus v-if="item.history.length && item.threshold!==null" :tone="ok(item)?'success':'warning'">{{ ok(item)?'Dentro del umbral':'Fuera del umbral' }}</TStatus>
            </summary>
            <p class="ds-description">{{ item.objective }} {{ item.threshold!==null?(item.direction==='max'?'Máximo ':'Mínimo ')+format(item.threshold)+' '+item.unit:'' }}</p>
            <MeasureIndicator v-if="item.editable" :id="item.id" :history="item.history" :from :until :unit="item.unit"/>
            <p v-for="row in item.history" :key="row.period" class="py-1 tabular-nums">{{ calendarDate(row.period) }} · {{ format(row.value) }} {{ item.unit }}</p>
        </details>
        <TButton v-if="item.editable" size="sm" variant="secondary" class="shrink-0" :id="'editar-indicador-' + item.id"
            :aria-label="'Editar indicador ' + item.name" @click="open(item)">
            <template #icon><Pencil/></template>Editar
        </TButton>
    </div>
</section>
</template>
