<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import TButton from '../../Design/TButton.vue'
import TStatus from '../../Design/TStatus.vue'
import TField from '../../Design/TField.vue'
import { calendarDate, lookup, type Company } from './types'
type Indicator={id:number;company_id:number;name:string;unit:string;kind:string;threshold:string|null;direction:string;objective:string;editable:boolean;history:{period:string;value:string}[]}
defineProps<{ companies:Company[]; editable:number[]; indicators:Indicator[] }>()
const form=useForm({name:'',kind:'KPI',company_id:'',objective:'',unit:'',threshold:'',direction:'min'})
const record=useForm({period:'',value:''})
const format=(n:string)=>Number(n).toLocaleString('es-CL',{maximumFractionDigits:4})
const ok=(x:Indicator)=>x.direction==='max'?Number(x.history[0].value)<=Number(x.threshold):Number(x.history[0].value)>=Number(x.threshold)
</script>
<template>
<section class="ds-panel">
    <h2 class="ds-title">Indicadores y objetivos</h2>
    <details v-if="editable.length" class="mt-4">
        <summary class="font-semibold text-brand">Nuevo indicador</summary>
        <form class="mt-4 grid items-end gap-4 sm:grid-cols-2 xl:grid-cols-3" @submit.prevent="form.post('/indicadores',{preserveScroll:true,onSuccess:()=>form.reset()})">
            <label class="grid gap-2">Empresa<select class="ds-input" v-model="form.company_id" required><option value="">Seleccionar</option><option v-for="id in editable" :key="id" :value="id">{{ lookup(companies,id) }}</option></select></label>
            <label class="grid gap-2">Tipo<select class="ds-input" v-model="form.kind"><option value="KPI">Desempeño · KPI</option><option value="KRI">Riesgo · KRI</option><option value="OKR">Resultado clave · OKR</option></select></label>
            <TField v-if="form.kind==='OKR'" label="Objetivo" v-model="form.objective" required/>
            <TField label="Nombre" v-model="form.name" required/>
            <TField label="Unidad" v-model="form.unit" required placeholder="Horas, %, casos…"/>
            <label class="grid gap-2">Criterio<select v-model="form.direction" class="ds-input"><option value="min">Mínimo</option><option value="max">Máximo</option></select></label>
            <TField label="Umbral opcional" v-model="form.threshold" inputmode="decimal"/>
            <TButton type="submit" :loading="form.processing">Guardar indicador</TButton>
        </form>
    </details>
    <p v-if="!indicators.length" class="ds-description mt-4">Sin indicadores registrados.</p>
    <details v-for="item in indicators" :key="item.id" class="mt-4 border-t border-line pt-4" @toggle="record.reset()">
        <summary class="flex flex-wrap items-center gap-3">
            <span class="font-semibold">{{ item.kind }} · {{ item.name }}</span>
            <span class="grow text-muted">{{ lookup(companies,item.company_id) }}</span>
            <strong v-if="item.history.length">{{ format(item.history[0].value) }} {{ item.unit }}</strong>
            <TStatus v-if="item.history.length && item.threshold!==null" :tone="ok(item)?'success':'warning'">{{ ok(item)?'Dentro del umbral':'Fuera del umbral' }}</TStatus>
        </summary>
        <p class="ds-description">{{ item.objective }} {{ item.threshold!==null?(item.direction==='max'?'Máximo ':'Mínimo ')+format(item.threshold)+' '+item.unit:'' }}</p>
        <form v-if="item.editable" class="my-4 flex flex-wrap items-end gap-4" @submit.prevent="record.post('/indicadores/'+item.id+'/mediciones',{preserveScroll:true,onSuccess:()=>record.reset()})">
            <label class="grid gap-2">Fecha<input type="date" class="ds-input" v-model="record.period" required/></label>
            <TField label="Valor" v-model="record.value" inputmode="decimal" required/>
            <TButton type="submit" :loading="record.processing">Registrar medición</TButton>
        </form>
        <p v-for="row in item.history" :key="row.period" class="py-1 tabular-nums">{{ calendarDate(row.period) }} · {{ format(row.value) }} {{ item.unit }}</p>
    </details>
</section>
</template>
