<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link, router, useForm } from '@inertiajs/vue3'
import { CirclePlus, GitFork, ArrowRight, ChevronRight, X } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TField from '../../Design/TField.vue'
import PageTitle from './PageTitle.vue'
import { calendarDate, lookup, type Company } from './types'

type Named={id:number;name:string}
type InventoryItem=Named & Record<string,string|number>
type GraphNode={company_id:number|null;name:string}
const props=defineProps<{
    companies:Company[];rows:Record<string, InventoryItem[]>; actors:Named[]; manageable:number[];global:boolean
    nodes:Record<string,GraphNode>;edges:{source:string;target:string;reason:string}[];versions:(Named & {company_id:number})[]
    origin?:string; impact:{key:string;name:string;path:string[]}[]
}>()
const types:Record<string,string>={assets:'Activos',services:'Servicios',processes:'Procesos',suppliers:'Proveedores',contracts:'Contratos',clients:'Clientes',integrations:'Integraciones',dependencias:'Dependencias'}
const names:Record<string,string>={name:'Nombre',company_id:'Empresa',owner_id:'Propietario',custodian_id:'Custodio',kind:'Tipo',sensitivity:'Sensibilidad',criticality:'Criticidad',supplier_id:'Proveedor',service:'Servicio contratado',evaluation:'Evaluación',starts_on:'Inicio',ends_on:'Término',document_version_id:'Evidencia',client_id:'Cliente',service_id:'Servicio',api:'API',environment:'Entorno',permissions:'Permisos',data:'Datos expuestos',operations:'Operaciones',source:'Origen',target:'Destino',reason:'Motivo del vínculo'}
const base=['company_id','name','owner_id']
const fields:Record<string,string[]>={
    assets:[...base,'custodian_id','kind','sensitivity','criticality'],services:base,processes:base,suppliers:['name'],clients:['name'],
    contracts:['company_id','supplier_id','service','owner_id','criticality','starts_on','ends_on','evaluation','document_version_id'],
    integrations:['company_id','client_id','service_id','api','environment','data','operations','permissions'],dependencias:['source','target','reason']
}
const tab=ref('assets')
const active=ref(false)
const form=useForm({ fields: Object.fromEntries(Object.keys(names).map(key=>[key,''])) as Record<string,string> })
const end=useForm({ends_on:''})
const canCreate=computed(()=>['suppliers','clients'].includes(tab.value)?props.global:props.manageable.length>0)
const options=computed<Record<string,Named[]>>(()=>({
    owner_id:props.actors,custodian_id:props.actors,company_id:props.companies,client_id:props.rows.clients,supplier_id:props.rows.suppliers,
    service_id:props.rows.services,document_version_id:props.versions,
}))
function available(field:string){
    const entries=options.value[field]
    if(field==='company_id')return entries.filter(item=>props.manageable.includes(item.id))
    if(['service_id','document_version_id'].includes(field))return entries.filter(row=>Number((row as Named & {company_id:number}).company_id)===Number(form.fields.company_id))
    return entries
}
function switchTab(key:string){
    tab.value=key
    active.value=false
    form.reset()
    form.clearErrors()
}
function save(){
    form.transform(data=>Object.fromEntries(fields[tab.value].map(k=>[k,data.fields[k]||null]))).post('/inventario/'+tab.value,{
        preserveScroll:true,onSuccess:()=>switchTab(tab.value)
    })
}
function nodeName(key:string){ return types[key.split(':')[0]]+' · '+props.nodes[key]?.name }
function explore(key:string){router.get('/inventario',{impact:key},{preserveState:true})}
const heading=(type:string,row:InventoryItem)=>type==='contracts'?row.service:type==='integrations'?row.api:row.name
</script>
<template>
<PageTitle title="Inventario" description="Activos, relaciones comerciales y dependencias del grupo.">
    <TButton v-if="canCreate" @click="active=!active" :variant="active?'secondary':'primary'">
        <template #icon><X v-if="active"/><CirclePlus v-else/></template>{{ active?'Cancelar':'Nuevo registro' }}
    </TButton>
</PageTitle>
<div class="flex flex-wrap gap-2 pb-5">
    <button v-for="(label,key) in types" :key="key" @click="switchTab(String(key))" :aria-pressed="tab===key"
        class="rounded-lg border border-line bg-white px-3 py-2 font-medium text-muted hover:border-brand aria-pressed:border-brand aria-pressed:bg-brand aria-pressed:text-white">{{ label }}</button>
</div>
<div class="grid gap-5">
    <form v-if="active && canCreate" class="ds-panel" @submit.prevent="save">
        <h2 class="ds-title mb-4">{{ types[tab] }}</h2>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <template v-for="k in fields[tab]" :key="k">
                <label v-if="options[k]" class="grid min-w-0 gap-1.5 font-medium">{{ k==='owner_id' && tab==='contracts'?'Responsable':names[k] }}
                    <select v-model="form.fields[k]" class="ds-input min-w-0" :required="k!=='document_version_id'" @change="k==='company_id' && (form.fields.service_id=form.fields.document_version_id='')">
                        <option value="">{{ k==='document_version_id'?'Sin evidencia':'Seleccionar' }}</option>
                        <option v-for="o in available(k)" :key="o.id" :value="o.id">{{ o.name }}</option>
                    </select>
                </label>
                <label v-else-if="k==='kind'" class="grid gap-1.5 font-medium">Tipo<select v-model="form.fields.kind" class="ds-input" required><option value="">Seleccionar</option><option>Información</option><option>Sistema</option></select></label>
                <label v-else-if="['source','target'].includes(k)" class="grid min-w-0 gap-1.5 font-medium">{{ names[k] }}<select v-model="form.fields[k]" class="ds-input min-w-0" required><option value="">Seleccionar</option><option v-for="(_,key) in nodes" :value="key" :key="key">{{ nodeName(String(key)) }}</option></select></label>
                <label v-else-if="k.endsWith('_on')" class="grid gap-1.5 font-medium">{{ names[k] }}<input type="date" class="ds-input" v-model="form.fields[k]" :required="k==='starts_on'"/></label>
                <TField v-else v-model="form.fields[k]" :label="names[k]" :error="(form.errors as Record<string, string>)[k]" required/>
            </template>
        </div>
        <TButton type="submit" class="mt-5" :loading="form.processing">Guardar registro</TButton>
    </form>
    <section v-if="origin" class="ds-panel">
        <div class="flex justify-between gap-2"><h2 class="ds-title">Impacto y relaciones · {{ nodeName(origin) }}</h2><Link href="/inventario" aria-label="Cerrar recorrido"><X :size="18"/></Link></div>
        <p v-if="!impact.length" class="ds-description">Este registro aún no tiene relaciones visibles.</p>
        <button class="block w-full border-b border-line py-3 text-left" v-for="item in impact" :key="item.key" @click="explore(item.key)">
            <span class="text-xs text-muted">{{ item.path.join(' → ') }}</span><span class="mt-1 flex items-center gap-2 font-semibold text-brand">{{ item.name }}<ArrowRight :size="15"/></span>
        </button>
    </section>
    <section class="ds-panel">
        <h2 class="ds-title mb-4">{{ types[tab] }} <span class="text-muted">· {{ tab==='dependencias'?edges.length:rows[tab].length }}</span></h2>
        <template v-if="tab==='dependencias'">
            <p v-if="!edges.length" class="ds-description">Vincula los registros para conocer los servicios y procesos afectados.</p>
            <div class="flex flex-wrap items-center gap-3 border-t border-line py-4" v-for="(edge,i) in edges" :key="i">
                <button class="font-medium text-brand" @click="explore(edge.source)">{{ nodeName(edge.source) }}</button><ArrowRight :size="15"/>
                <button class="font-medium text-brand" @click="explore(edge.target)">{{ nodeName(edge.target) }}</button>
                <span class="text-muted">{{ edge.reason }}</span>
            </div>
        </template>
        <template v-else>
            <p v-if="!rows[tab].length" class="ds-description">Aún no hay registros visibles en esta categoría.</p>
            <details v-for="row in rows[tab]" :key="row.id" class="group border-t border-line">
                <summary class="flex flex-wrap items-center gap-3 py-4">
                    <ChevronRight class="shrink-0 group-open:rotate-90" :size="16"/>
                    <strong class="grow wrap-anywhere">{{ heading(tab,row) }}</strong>
                    <span v-if="row.company_id" class="text-muted">{{ lookup(companies,row.company_id) }}</span>
                    <span class="font-medium">{{ row.criticality??row.environment }}</span>
                </summary>
                <dl class="grid gap-3 rounded-xl bg-soft p-4 sm:grid-cols-2 xl:grid-cols-3">
                    <div v-for="f in fields[tab]" :key="f">
                        <dt class="ds-label">{{ names[f] }}</dt>
                        <dd class="mt-1 wrap-anywhere">
                            <a v-if="f==='document_version_id' && row[f]" :href="'/evidencias/versiones/'+row[f]" class="text-brand underline">{{ lookup(versions,row[f]) }}</a>
                            <template v-else>{{ !row[f]?'—':options[f]?lookup(options[f],row[f]):f.endsWith('_on')?calendarDate(String(row[f])):row[f] }}</template>
                        </dd>
                    </div>
                </dl>
                <TButton class="my-2" variant="ghost" @click="explore(tab+':'+row.id)"><template #icon><GitFork/></template>Explorar dependencias</TButton>
                <form v-if="tab==='contracts' && manageable.includes(Number(row.company_id))" class="mb-4 flex flex-wrap items-end gap-2"
                      @submit.prevent="end.post('/contratos/'+row.id+'/terminar',{onSuccess:()=>end.reset()})">
                    <label class="grid gap-2 text-xs">Fecha de término<input type="date" v-model="end.ends_on" :min="String(row.starts_on)" :max="row.ends_on?String(row.ends_on):undefined" class="ds-input" required/></label>
                    <TButton variant="secondary" type="submit" :loading="end.processing">Registrar término</TButton>
                </form>
            </details>
        </template>
    </section>
</div>
</template>
