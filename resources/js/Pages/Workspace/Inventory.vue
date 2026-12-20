<script setup lang="ts">
import { computed, ref, nextTick } from 'vue'
import { Link, router, useForm } from '@inertiajs/vue3'
import { CirclePlus, GitFork, ArrowRight, ChevronRight, X } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TStatus from '../../Design/TStatus.vue'
import TField from '../../Design/TField.vue'
import PositionHint from '../../Design/PositionHint.vue'
import PageTitle from './PageTitle.vue'
import { calendarDate, lookup, type Company } from './types'

type Named={id:number;name:string}
type InventoryItem=Named & Record<string,string|number> & {evidence_ids?: number[]}
type GraphNode={company_id:number|null;owner_position_id?:number|null;custodian_position_id?:number|null;name:string}
const props=defineProps<{
    companies:Company[];rows:Record<string, InventoryItem[]>; manageable:number[];global:boolean
    positions:Named[];staffed:Record<number,number[]>
    nodes:Record<string,GraphNode>;edges:{source:string;target:string;reason:string}[];versions:(Named & {company_id:number})[]
    origin?:string; impact:{key:string;name:string;path:string[]}[]
}>()
const types:Record<string,string>={assets:'Activos',services:'Servicios',processes:'Procesos',suppliers:'Proveedores',contracts:'Contratos',clients:'Clientes',integrations:'Integraciones',dependencias:'Dependencias'}
const names:Record<string,string>={name:'Nombre',company_id:'Empresa',owner_position_id:'Propietario (cargo)',custodian_position_id:'Custodio (cargo)',kind:'Tipo',sensitivity:'Sensibilidad',criticality:'Criticidad',supplier_id:'Proveedor',service:'Servicio contratado',evaluation:'Evaluación',starts_on:'Inicio',ends_on:'Término',document_version_id:'Evidencia',client_id:'Cliente',service_id:'Servicio',api:'API',environment:'Entorno',permissions:'Permisos',data:'Datos expuestos',operations:'Operaciones',source:'Origen',target:'Destino',reason:'Motivo del vínculo'}
const base=['company_id','name','owner_position_id']
const fields:Record<string,string[]>={
    assets:[...base,'custodian_position_id','kind','sensitivity','criticality'],services:base,processes:base,suppliers:['name'],clients:['name'],
    contracts:['company_id','supplier_id','service','service_id','owner_position_id','criticality','starts_on','ends_on','evaluation','document_version_id'],
    integrations:['company_id','client_id','service_id','api','environment','data','operations','permissions'],dependencias:['source','target','reason']
}
const tab=ref(props.origin?.split(':')[0] ?? 'assets')
const impactTitle=ref<HTMLElement>()
const closing=ref<number>()
const assigning=ref<number>()
const attaching=ref<number>()
const roleChange=useForm({field:'owner_position_id',previous_id:null as number|null,new_id:null as number|null})
const evidence=useForm({version_id:null as number|null})
const isPosition=(field:string)=>field==='owner_position_id' || field==='custodian_position_id'
const candidates=computed(()=>props.positions.filter(item=>item.id!==roleChange.previous_id))
function editable(row:InventoryItem) {
    return ['assets','services','processes','contracts'].includes(tab.value)
        && props.manageable.includes(Number(row.company_id))
        && (tab.value!=='contracts'||contractStatus(row)!=='Finalizado')
}
function assign(row:InventoryItem,field:string) {
    closing.value=attaching.value=undefined
    assigning.value=row.id
    roleChange.clearErrors()
    roleChange.field=field
    roleChange.previous_id=Number(row[field])||null
    roleChange.new_id=null
}
function attach(row:InventoryItem) {
    closing.value=assigning.value=undefined
    attaching.value=row.id
    evidence.reset()
    evidence.clearErrors()
}
function choices(row:InventoryItem) {
    return props.versions.filter(v=>v.company_id===row.company_id&&!row.evidence_ids?.includes(v.id))
}
const linkable=computed(()=>Object.keys(props.nodes).filter(key=>{
    const company=props.nodes[key].company_id
    return company ? props.manageable.includes(company) : props.global
}))
function title(field:string){
    if (field==='service_id' && tab.value==='contracts') return 'Servicio del inventario (opcional)'
    if (field==='owner_position_id' && tab.value!=='assets') return 'Responsable (cargo)'
    return names[field]
}
function optional(field:string){
    return field==='document_version_id' || (field==='service_id' && tab.value==='contracts')
}
function contractStatus(item:InventoryItem){
    const today=new Date().toISOString().slice(0,10)
    if(String(item.starts_on)>today) return 'Programado'
    return item.ends_on && String(item.ends_on)<today ? 'Finalizado' : 'Vigente'
}
const active=ref(false)
const form=useForm({ fields: Object.fromEntries(Object.keys(names).map(key=>[key,''])) as Record<string,string> })
const end=useForm({ends_on:''})
const canCreate=computed(()=>['suppliers','clients'].includes(tab.value)?props.global:props.manageable.length>0)
const missingPositions=computed(()=>fields[tab.value].includes('owner_position_id') && !props.positions.length)
const options=computed<Record<string,Named[]>>(()=>({
    owner_position_id:props.positions,custodian_position_id:props.positions,company_id:props.companies,
    client_id:props.rows.clients,supplier_id:props.rows.suppliers,
    service_id:props.rows.services,document_version_id:props.versions,
}))
function available(field:string){
    const entries=options.value[field]
    if(field==='company_id')return entries.filter(item=>props.manageable.includes(item.id))
    if(['service_id','document_version_id'].includes(field))return entries.filter(row=>Number((row as Named & {company_id:number}).company_id)===Number(form.fields.company_id))
    return entries
}
function switchTab(key:string){
    closing.value=assigning.value=attaching.value=undefined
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
function nodeName(key:string){
    const node=props.nodes[key]
    const [type,id]=key.split(':')
    return [types[type]+' #'+id,node.name,node.company_id ? lookup(props.companies,node.company_id) : null].filter(Boolean).join(' · ')
}
function owner(key:string){
    const node=props.nodes[key]
    if (!('owner_position_id' in node)) return ''
    const position=(id?:number|null)=>id ? lookup(props.positions,id) : 'Pendiente de asignar cargo'
    if ('custodian_position_id' in node) {
        return 'Propietario · '+position(node.owner_position_id)+' · Custodio · '+position(node.custodian_position_id)
    }
    return 'Responsable · '+position(node.owner_position_id)
}
function explore(key:string){
    router.get('/inventario',{impact:key},{preserveState:true,preserveScroll:true,onSuccess:async()=>{
        switchTab(key.split(':')[0])
        await nextTick()
        impactTitle.value?.focus()
        impactTitle.value?.scrollIntoView({block:'center'})
    }})
}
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
<div class="grid min-w-0 gap-5 wrap-anywhere">
    <form v-if="active && canCreate" class="ds-panel" @submit.prevent="save">
        <h2 class="ds-title mb-4">{{ types[tab] }}</h2>
        <p v-if="tab==='dependencias'" class="ds-description mb-4">Elige dos registros que puedas administrar y explica por qué están relacionados. El recorrido funciona en ambas direcciones.</p>
        <p v-if="tab==='contracts' && !rows.suppliers.length" class="ds-description mb-4">Necesitas un proveedor registrado para el grupo. Solicita el alta al responsable de inventario del grupo.</p>
        <p v-if="tab==='integrations' && (!rows.clients.length || !rows.services.length)" class="ds-description mb-4">Registra un cliente del grupo y un servicio de la empresa para crear la integración.</p>
        <PositionHint v-if="missingPositions" :positions :staffed/>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <template v-for="k in fields[tab].filter(key=>!missingPositions || !isPosition(key))" :key="k">
                <div v-if="options[k]" class="grid min-w-0 gap-1.5 self-start">
                    <label class="grid min-w-0 gap-1.5 font-medium">{{ title(k) }}
                        <select v-model="form.fields[k]" :name="k" class="ds-input min-w-0" :required="!optional(k)" @change="k==='company_id' && (form.fields.service_id=form.fields.document_version_id='')">
                            <option value="">{{ optional(k)?(k==='document_version_id'?'Sin evidencia':'Sin vínculo'):'Seleccionar' }}</option>
                            <option v-for="o in available(k)" :key="o.id" :value="o.id">{{ o.name }}</option>
                        </select>
                    </label>
                    <PositionHint v-if="isPosition(k)" :positions :staffed :company-id="form.fields.company_id" :position-id="form.fields[k]"/>
                </div>
                <label v-else-if="k==='kind'" class="grid gap-1.5 font-medium">Tipo<select v-model="form.fields.kind" class="ds-input" required><option value="">Seleccionar</option><option>Información</option><option>Sistema</option></select></label>
                <label v-else-if="['source','target'].includes(k)" class="grid min-w-0 gap-1.5 font-medium">{{ names[k] }}<select v-model="form.fields[k]" class="ds-input min-w-0" required><option value="">Seleccionar</option><option v-for="key in linkable.filter(key=>k!=='target'||key!==form.fields.source)" :value="key" :key="key">{{ nodeName(key) }}</option></select></label>
                <label v-else-if="k.endsWith('_on')" class="grid gap-1.5 font-medium">{{ names[k] }}<input type="date" class="ds-input" v-model="form.fields[k]" :min="k==='ends_on'?form.fields.starts_on:undefined" :required="k==='starts_on'"/></label>
                <TField v-else v-model="form.fields[k]" :label="names[k]" :error="(form.errors as Record<string, string>)[k]" required/>
            </template>
        </div>
        <TButton type="submit" class="mt-5" :disabled="missingPositions" :loading="form.processing">Guardar registro</TButton>
    </form>
    <section v-if="origin" class="ds-panel">
        <div class="flex justify-between gap-2"><h2 ref="impactTitle" tabindex="-1" class="ds-title wrap-anywhere">Impacto y relaciones · {{ nodeName(origin) }}</h2><Link href="/inventario" aria-label="Cerrar recorrido"><X :size="18"/></Link></div>
        <p v-if="owner(origin)" class="mt-2 text-muted wrap-anywhere">{{ owner(origin) }}</p>
        <p v-if="!impact.length" class="ds-description">Este registro aún no tiene relaciones visibles.</p>
        <button class="block w-full border-b border-line py-3 text-left wrap-anywhere" v-for="item in impact" :key="item.key" @click="explore(item.key)">
            <span class="text-xs text-muted">{{ item.path.join(' → ') }}</span><span class="mt-1 flex items-center gap-2 font-semibold text-brand">{{ nodeName(item.key) }}<ArrowRight :size="15" aria-hidden="true" class="shrink-0"/></span>
            <span v-if="owner(item.key)" class="text-sm text-muted">{{ owner(item.key) }}</span>
        </button>
    </section>
    <section class="ds-panel">
        <h2 class="ds-title mb-4">{{ types[tab] }} <span class="text-muted">· {{ tab==='dependencias'?edges.length:rows[tab].length }}</span></h2>
        <template v-if="tab==='dependencias'">
            <p v-if="!edges.length" class="ds-description">Vincula los registros para conocer los servicios y procesos afectados.</p>
            <div class="flex flex-wrap items-center gap-3 border-t border-line py-4 wrap-anywhere" v-for="(edge,i) in edges" :key="i">
                <button class="font-medium text-brand" @click="explore(edge.source)">{{ nodeName(edge.source) }}</button><ArrowRight :size="15"/>
                <button class="font-medium text-brand" @click="explore(edge.target)">{{ nodeName(edge.target) }}</button>
                <span class="text-muted">{{ edge.reason }}</span>
            </div>
        </template>
        <template v-else>
            <p v-if="!rows[tab].length" class="ds-description">Aún no hay registros visibles en esta categoría.</p>
            <details v-for="row in rows[tab]" :key="tab+':'+row.id" class="group border-t border-line">
                <summary class="flex flex-wrap items-center gap-3 py-4">
                    <ChevronRight class="shrink-0 group-open:rotate-90" :size="16"/>
                    <strong class="grow wrap-anywhere">{{ heading(tab,row) }}</strong>
                    <span class="text-xs text-muted">#{{ row.id }}</span>
                    <TStatus v-if="tab==='contracts'" :tone="contractStatus(row)==='Vigente'?'success':'neutral'">{{ contractStatus(row) }}</TStatus>
                    <span v-if="row.company_id" class="text-muted">{{ lookup(companies,row.company_id) }}</span>
                    <span class="font-medium">{{ row.criticality??row.environment }}</span>
                </summary>
                <dl class="grid gap-3 rounded-xl bg-soft p-4 sm:grid-cols-2 xl:grid-cols-3">
                    <div v-for="f in fields[tab]" :key="f">
                        <dt class="ds-label">{{ f==='document_version_id'?'Evidencias disponibles':title(f) }}</dt>
                        <dd class="mt-1 grid gap-2 wrap-anywhere">
                            <template v-if="f==='document_version_id'">
                                <a v-for="version in row.evidence_ids" :key="version" :href="'/evidencias/versiones/'+version" class="text-brand underline">{{ lookup(versions,version) }}</a>
                                <span v-if="!row.evidence_ids?.length">Sin evidencias visibles</span>
                                <TButton v-if="editable(row)" class="justify-self-start" size="sm" variant="secondary" @click="attach(row)">Vincular evidencia</TButton>
                            </template>
                            <template v-else>
                                <TStatus v-if="isPosition(f) && !row[f]" tone="warning" class="justify-self-start">Pendiente de asignar cargo</TStatus>
                                <template v-else>{{ !row[f]?'—':options[f]?lookup(options[f],row[f]):f.endsWith('_on')?calendarDate(String(row[f])):row[f] }}</template>
                                <template v-if="editable(row) && isPosition(f)">
                                    <TButton size="sm" variant="secondary" class="justify-self-start" @click="assign(row,f)">Cambiar {{ title(f).toLowerCase() }}</TButton>
                                </template>
                            </template>
                        </dd>
                    </div>
                </dl>
                <form v-if="assigning===row.id && editable(row)" class="mt-3 grid gap-3 rounded-lg border border-line p-4"
                    @submit.prevent="roleChange.post('/inventario/'+tab+'/'+row.id+'/reasignar',{preserveScroll:true,onSuccess:()=>{assigning=undefined}})">
                    <h3 class="font-semibold">Cambiar {{ title(roleChange.field).toLowerCase() }} · {{ heading(tab,row) }}</h3>
                    <label v-if="candidates.length" class="grid gap-1.5 font-medium">Nuevo cargo
                        <select v-model="roleChange.new_id" class="ds-input w-full min-w-0" required>
                            <option :value="null" disabled>Seleccionar</option>
                            <option v-for="candidate in candidates" :key="candidate.id" :value="candidate.id">{{ candidate.name }}</option>
                        </select>
                    </label>
                    <p v-else-if="positions.length" class="text-muted">Se necesita otro cargo en el catálogo para realizar el cambio.</p>
                    <PositionHint :positions :staffed :company-id="row.company_id" :position-id="roleChange.new_id"/>
                    <p v-if="roleChange.hasErrors" role="alert" class="text-danger">{{ Object.values(roleChange.errors).join(' · ') }}</p>
                    <div class="flex flex-wrap gap-2">
                        <TButton type="submit" :disabled="!roleChange.new_id" :loading="roleChange.processing">Confirmar reasignación</TButton>
                        <TButton variant="secondary" @click="assigning=undefined">Cancelar</TButton>
                    </div>
                </form>
                <form v-if="attaching===row.id && editable(row)" class="mt-3 grid gap-3 rounded-lg border border-line p-4"
                    @submit.prevent="evidence.post('/contratos/'+row.id+'/evidencias',{preserveScroll:true,onSuccess:()=>{attaching=undefined}})">
                    <label class="grid gap-1.5 font-medium">Evidencia de {{ heading(tab,row) }}
                        <select v-model="evidence.version_id" class="ds-input w-full min-w-0" required>
                            <option :value="null" disabled>Seleccionar</option>
                            <option v-for="version in choices(row)" :key="version.id" :value="version.id">{{ version.name }}</option>
                        </select>
                    </label>
                    <p class="text-muted">{{ choices(row).length?'Las evidencias anteriores se conservan.':'No hay otras versiones vigentes y accesibles para esta empresa.' }}</p>
                    <p v-if="evidence.hasErrors" role="alert" class="text-danger">{{ Object.values(evidence.errors).join(' · ') }}</p>
                    <div class="flex flex-wrap gap-2">
                        <TButton type="submit" :disabled="!evidence.version_id" :loading="evidence.processing">Confirmar vínculo</TButton>
                        <TButton variant="secondary" @click="attaching=undefined">Cancelar</TButton>
                    </div>
                </form>
                <TButton class="my-2" variant="ghost" @click="explore(tab+':'+row.id)"><template #icon><GitFork/></template>Explorar dependencias</TButton>
                <TButton v-if="tab==='contracts' && closing!==row.id && editable(row)" variant="secondary"
                    @click="closing=row.id; assigning=attaching=undefined; end.reset(); end.clearErrors()">Cambiar término</TButton>
                <form v-if="tab==='contracts' && closing===row.id && manageable.includes(Number(row.company_id))" class="mb-4 flex flex-wrap items-end gap-2"
                      @submit.prevent="end.post('/contratos/'+row.id+'/terminar',{onSuccess:()=>{end.reset(); closing=undefined}})">
                    <label class="grid gap-2 text-xs">Fecha de término<input type="date" v-model="end.ends_on" :min="String(row.starts_on)" :max="row.ends_on?String(row.ends_on):undefined" class="ds-input" required/></label>
                    <TButton variant="secondary" type="submit" :loading="end.processing">Registrar término</TButton>
                    <TButton variant="ghost" @click="closing=undefined">Cancelar</TButton>
                </form>
            </details>
        </template>
    </section>
</div>
</template>
