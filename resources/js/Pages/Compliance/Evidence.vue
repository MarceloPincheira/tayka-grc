<script setup lang="ts">
import PositionField from '../../Design/PositionField.vue'
import {computed,ref} from 'vue'
import {Head,usePage} from '@inertiajs/vue3'
import {Plus,Search,Download} from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TField from '../../Design/TField.vue'
import TStatus from '../../Design/TStatus.vue'
import TProgress from '../../Design/TProgress.vue'
import RequestDetail from './RequestDetail.vue'
import Documents from './Documents.vue'
import Schedules from './Schedules.vue'
import WorkDialog from './WorkDialog.vue'
import PostForm from './PostForm.vue'
import TextInput from './TextInput.vue'
import {matches,nameFor,documentKinds,stateNames,type Evidence,type EvidenceItem} from './types'
import './compliance.css'

const props=defineProps<Evidence>()
const query=new URL(usePage().url,'https://tayka.local').searchParams
const tabs=computed(()=>[
    ['solicitudes','Solicitudes'],['lecturas','Mis lecturas'],
    ...(props.manage||props.versions.length?[['documentos','Documentos']]:[]),
    ...(props.officer?[['programaciones','Programaciones'],['reglas','Reglas de revisión']]:[]),
])
const tab=ref(query.has('decision_id')||query.has('request_id')?'solicitudes':
    tabs.value.find(([id])=>id===query.get('view'))?.[0]??(!props.items.length && props.readings.length && !props.manage?'lecturas':'solicitudes'))
const search=ref('')
const status=ref('')
const selectedDecision=Number(query.get('decision_id'))
const creating=ref(props.decisions.some(d=>d.id===selectedDecision))
const selected=ref(Number(query.get('request_id')))
const item=computed(()=>props.items.find(i=>i.id===selected.value))
const batches=computed(()=>{
    const groups=new Map<string,EvidenceItem[]>()
    for(const row of props.items){
        if(!matches([row.code,row.title,row.company,row.owner,row.service].join(' '),search.value))continue
        if(status.value && (status.value==='late'?!row.late:row.status!==status.value))continue
        const key=row.schedule_id+'-'+row.period_from+'-'+row.owner_position_id
        groups.set(key,[...(groups.get(key)??[]),row])
    }
    return [...groups.values()]
})
const approved=(items:EvidenceItem[])=>items.filter(i=>i.status==='approved').length
const pending=computed(()=>props.readings.filter(item=>item.due_on&&!item.read_on).length)
</script>
<template>
    <Head title="Documentos y evidencias"/>
    <div class="compliance">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div><h1>Documentos y evidencias</h1><p class="ds-description">{{items.filter(i=>i.status!=='approved').length}} evidencias pendientes · {{pending}} lecturas por confirmar</p></div>
            <TButton v-if="tab==='solicitudes' && decisions.length" @click="creating=true"><template #icon><Plus/></template>Solicitar evidencia</TButton>
        </header>
        <nav aria-label="Vistas de evidencias">
            <button v-for="[key,label] in tabs" :key="key" :aria-current="tab===key?'page':undefined" @click="tab=key">{{label}}</button>
        </nav>
        <template v-if="tab==='solicitudes'">
            <div class="flex flex-wrap items-end gap-4">
                <TField v-model="search" class="grow" label="Buscar solicitud" placeholder="Control, empresa o responsable"><template #icon><Search/></template></TField>
                <label class="min-w-48">Estado<select v-model="status"><option value="">Todos</option><option value="open">Pendientes</option><option value="review">En revisión</option><option value="approved">Aprobadas</option><option value="observed">Observadas</option><option value="late">Atrasadas</option></select></label>
                <TButton variant="ghost" @click="search='';status=''">Limpiar filtros</TButton>
            </div>
            <p v-if="!batches.length" class="empty">{{items.length?'Sin coincidencias. Prueba otros filtros.':officer&&!decisions.length?'Registra controles aplicables para solicitar evidencias.':'No tienes solicitudes para revisar.'}}</p>
            <article v-for="batch in batches" :key="batch[0].id" class="ds-panel">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div><h2>{{batch[0].title}}</h2><p class="ds-description">{{batch[0].owner}} · Del {{batch[0].period_from}} al {{batch[0].period_until}}</p></div>
                    <div class="min-w-48"><p class="ds-label">{{approved(batch)}} de {{batch.length}} aprobadas</p><TProgress label="Aprobación de evidencias visibles" :value="100*approved(batch)/batch.length"/></div>
                </div>
                <ul class="mt-4 divide-y divide-line border-t border-line">
                    <li v-for="row in batch" :key="row.id" class="flex flex-wrap items-center gap-3 py-3">
                        <div class="min-w-40 grow"><strong>{{row.code}} · {{row.company}}</strong><p class="text-muted">{{row.service}} · Plazo {{row.due_on}}</p></div>
                        <TStatus :tone="row.late?'danger':row.status==='approved'?'success':row.status==='review'?'info':'warning'">{{stateNames[row.status]}}{{row.late?' · Atrasada':''}}</TStatus>
                        <TButton variant="secondary" size="sm" :aria-label="'Ver detalle de solicitud '+row.code+' de '+row.company+' · '+row.service+' · '+row.period_from" @click="selected=row.id">Ver detalle</TButton>
                    </li>
                </ul>
            </article>
            <RequestDetail v-if="item" :item :today :positions :staffed @close="selected=0"/>
            <WorkDialog v-if="creating" title="Solicitar evidencia" @close="creating=false">
                <PostForm action="/evidencias/solicitudes" submit="Crear solicitud" :disabled="!positions.length" @saved="creating=false">
                    <TextInput label="Evidencia solicitada" name="title"/>
                    <PositionField :positions :staffed :company-id="decisions.find(d=>d.id===selectedDecision)?.company_id" task/>
                    <fieldset class="col-span-full max-h-48 overflow-y-auto rounded-lg border border-line p-3">
                        <legend class="font-medium">Controles y alcances de la tarea</legend>
                        <label v-for="d in decisions" :key="d.id"><input type="checkbox" name="decision_ids[]" :value="d.id" :checked="d.id===selectedDecision">{{d.label}}</label>
                    </fieldset>
                    <label>Período desde<input type="date" name="period_from" required></label>
                    <label>Período hasta<input type="date" name="period_until" required></label>
                    <label>Plazo de entrega<input type="date" name="due_on" required></label>
                    <label>Repetir cada cuántos días<input type="number" value="0" min="0" max="3650" name="interval_days" required></label>
                    <p class="col-span-full text-muted">Usa 0 para una solicitud única. Cada período tendrá su propio plazo y revisión por evidencia.</p>
                </PostForm>
            </WorkDialog>
        </template>
        <section v-else-if="tab==='lecturas'" class="ds-panel grid gap-4">
            <h2>Documentos vigentes</h2>
            <p v-if="!readings.length" class="empty">No hay documentos publicados y vigentes para tu cuenta.</p>
            <article v-for="reading in readings" :key="reading.id" class="flex flex-wrap items-center gap-4 border-t border-line py-4">
                <div class="mr-auto"><h3>{{reading.title}} · v{{reading.number}}</h3><p class="ds-description">{{documentKinds[reading.kind]}} · Hasta {{reading.valid_until}}</p></div>
                <a :href="'/evidencias/versiones/'+reading.id"><Download :size="16" aria-hidden="true"/>Descargar</a>
                <TStatus v-if="reading.read_on" tone="success">Lectura del {{reading.read_on}}</TStatus>
                <template v-else-if="reading.due_on">
                    <TStatus :tone="reading.due_on<today?'danger':'warning'">Plazo {{reading.due_on}}</TStatus>
                    <PostForm inline :action="'/evidencias/versiones/'+reading.id+'/lectura'" submit="Confirmar mi lectura"/>
                </template>
                <TStatus v-else tone="neutral">Sin confirmación obligatoria</TStatus>
            </article>
        </section>
        <Documents v-else-if="tab==='documentos'" :data="props"/>
        <Schedules v-else-if="tab==='programaciones' && officer" :schedules :positions :staffed :decisions/>
        <section v-else-if="tab==='reglas' && officer" class="ds-panel grid gap-5">
            <h2>Segregación y prórrogas</h2>
            <p class="text-muted">Por defecto otra persona decide sobre las evidencias y prórrogas, también durante una suplencia.</p>
            <details v-for="c in companies" :key="c.id" class="border-t border-line pt-4">
                <summary>{{nameFor(companies,c.id)}}</summary>
                <PostForm action="/evidencias/reglas" submit="Guardar reglas de empresa">
                    <input type="hidden" name="company_id" :value="c.id">
                    <label>Segregación<select name="segregation">
                        <option value="1">Exigir otro aprobador</option>
                        <option value="0" :selected="rules.find(r=>r.company_id===c.id)?.segregation===false">Permitir autoaprobación</option>
                    </select></label>
                    <label>Rol que decide prórrogas<select name="extension_role"><option v-for="role in roles" :key="role" :selected="role===(rules.find(r=>r.company_id===c.id)?.extension_role??'oficial')">{{role}}</option></select></label>
                </PostForm>
                <PostForm v-for="scope in scopes.filter(s=>s.company_id===c.id)" :key="scope.id" class="mt-5" inline action="/evidencias/reglas" submit="Guardar rol del alcance">
                    <input type="hidden" name="company_id" :value="c.id">
                    <input type="hidden" name="scope_id" :value="scope.id">
                    <input type="hidden" name="segregation" value="1">
                    <label>{{scope.service}} · {{scope.period_from}} al {{scope.period_until}}<select name="extension_role">
                        <option value="">Usar regla de empresa</option>
                        <option v-for="role in roles" :key="role" :selected="role===scope.extension_role">{{role}}</option>
                    </select></label>
                </PostForm>
            </details>
        </section>
    </div>
</template>
