<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue'
import { ChevronRight } from 'lucide-vue-next'
import { useForm } from '@inertiajs/vue3'
import MeasureIndicator from './MeasureIndicator.vue'
import TButton from '../../../Design/TButton.vue'
import TStatus from '../../../Design/TStatus.vue'
import TField from '../../../Design/TField.vue'
import { calendarDate, decimalValue, lookup, type Company } from '../types'
type Indicator={id:number;company_id:number;name:string;unit:string;kind:string;threshold:string|null;direction:string;objective:string;editable:boolean;history:{period:string;value:string}[]}
const props = defineProps<{ companies:Company[]; editable:number[]; indicators:Indicator[]; from?:string; until?:string }>()
const editor=ref<HTMLDetailsElement>()
const form=useForm({name:'',kind:'KPI',company_id:'',objective:'',unit:'',threshold:'',direction:'min'})

function selectCompany() {
    if (!props.editable.includes(Number(form.company_id))) {
        form.company_id = props.editable.length === 1 ? String(props.editable[0]) : ''
    }
}
watch(() => props.editable, selectCompany, { immediate: true })
function create() {
    const company = Number(form.company_id)
    const name = form.name.trim()
    form.transform(data => ({
        ...data, threshold: decimalValue(data.threshold), objective: data.kind === 'OKR' ? data.objective : '',
    })).post('/indicadores', {
        preserveScroll: true,
        onSuccess: async () => {
            form.reset()
            selectCompany()
            if (editor.value) editor.value.open = false
            await nextTick()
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
    </div>
    <details ref="editor" v-if="editable.length" class="mt-4">
        <summary class="font-semibold text-brand">Nuevo indicador</summary>
        <form class="mt-4 grid items-end gap-4 sm:grid-cols-2 xl:grid-cols-3" @submit.prevent="create">
            <label class="grid gap-2">Empresa<select class="ds-input" v-model="form.company_id" required><option value="">Seleccionar</option><option v-for="id in editable" :key="id" :value="id">{{ lookup(companies,id) }}</option></select></label>
            <label class="grid gap-2">Tipo<select class="ds-input" v-model="form.kind"><option value="KPI">Desempeño · KPI</option><option value="KRI">Riesgo · KRI</option><option value="OKR">Resultado clave · OKR</option></select></label>
            <TField v-if="form.kind==='OKR'" label="Objetivo" v-model="form.objective" maxlength="255" required/>
            <TField label="Nombre" v-model="form.name" maxlength="140" :error="form.errors.name" required/>
            <TField label="Unidad" v-model="form.unit" maxlength="40" required placeholder="Horas, %, casos…"/>
            <label class="grid gap-2">Criterio<select v-model="form.direction" class="ds-input"><option value="min">Mínimo</option><option value="max">Máximo</option></select></label>
            <TField label="Umbral opcional" v-model="form.threshold" inputmode="decimal" placeholder="Ej. 99,5" :error="form.errors.threshold"/>
            <div class="flex flex-wrap gap-2">
                <TButton type="submit" :loading="form.processing">Guardar indicador</TButton>
                <TButton variant="ghost" :disabled="form.processing" @click="form.resetAndClearErrors(); selectCompany(); if(editor) editor.open=false">Cancelar</TButton>
            </div>
        </form>
    </details>
    <p v-if="!indicators.length" class="ds-description mt-4">Sin indicadores registrados.</p>
    <details v-for="item in indicators" :key="item.id" :id="'indicador-' + item.id" class="group mt-4 border-t border-line pt-4">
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
</section>
</template>
