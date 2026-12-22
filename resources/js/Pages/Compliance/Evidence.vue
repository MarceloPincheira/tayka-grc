<script setup lang="ts">
import {computed,defineAsyncComponent,nextTick,ref,shallowRef,watch} from 'vue'
import {Head,usePage,router} from '@inertiajs/vue3'
import {Plus,Search,Download,ListChecks,BookOpen,Files,CalendarDays,LayoutTemplate,Settings2} from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TField from '../../Design/TField.vue'
import TStatus from '../../Design/TStatus.vue'
import TProgress from '../../Design/TProgress.vue'
import RequestDetail from './Evidence/RequestDetail.vue'
import {requestBatches,reviewPosition} from './Evidence/requestBatches'
import type { Template } from './Templates/template'
import DocumentForm from './Documents/DocumentForm.vue'
import Documents from './Documents/Documents.vue'
import DocumentReader from './Documents/DocumentReader.vue'
import { documentPeriod, libraryDestination, libraryUrl, versionDate } from './Documents/libraryContent'
import DocumentHashes from './Documents/DocumentHashes.vue'
import WorkDialog from './Shared/WorkDialog.vue'
import Schedules from './Evidence/Schedules.vue'
import RequestForm from './Evidence/RequestForm.vue'
import ReviewRules from './Evidence/ReviewRules.vue'
import PostForm from './Evidence/PostForm.vue'
import {matches,documentKinds,stateNames,type Evidence} from './types'
import './compliance.css'

const Transcription = defineAsyncComponent(() => import('./Documents/Transcription.vue'))
const TemplateLibrary=defineAsyncComponent(()=>import('./Templates/TemplateLibrary.vue'))
const picked=shallowRef<Template>()
const props=defineProps<Evidence>()
const page=usePage()
const query=new URL(page.url,'https://tayka.local').searchParams
const allTabs=computed(()=>[
    {id:'solicitudes',label:'Solicitudes',icon:ListChecks},
    {id:'lecturas',label:'Mis lecturas',icon:BookOpen},
    ...(props.manage||props.versions.length?[{id:'documentos',label:'Documentos',icon:Files}]:[]),
    ...(props.manage?[{id:'plantillas',label:'Plantillas',icon:LayoutTemplate}]:[]),
    ...(props.officer?[{id:'programaciones',label:'Programaciones',icon:CalendarDays},{id:'reglas',label:'Reglas de revisión',icon:Settings2}]:[]),
])
const tab=ref(query.has('decision_id')||query.has('request_id')?'solicitudes':
    allTabs.value.find(t=>t.id===query.get('view'))?.id??(query.get('view')==='documentos'?'lecturas':'solicitudes'))
const inLibrary=(id:string)=>id==='lecturas'||id==='documentos'||id==='plantillas'
const library=computed(()=>inLibrary(tab.value))
const tabs=computed(()=>allTabs.value.filter(t=>inLibrary(t.id)===library.value))
const title=computed(()=>library.value?'Biblioteca documental':'Evidencias')
const search=ref('')
const status=ref('')
const onlyPending=ref(false)
const readingSearch=ref('')
const readingKind=ref('')
const readingId=ref(tab.value==='lecturas' && query.get('view')==='lecturas' ? libraryDestination(query,'lecturas',props.readings) : undefined)
const openedReading=computed(()=>props.readings.find(r=>r.id===readingId.value))
const missingDocument=ref(tab.value==='lecturas' && query.get('view')==='documentos' && query.has('version_id'))
function selectReading(id?: number) {
    readingId.value=id
    missingDocument.value=false
    const url=libraryUrl('lecturas',id,new URL(page.url,window.location.origin).searchParams)
    if(page.url!==url) router.replace({url,preserveScroll:true,preserveState:true})
}
const batches=computed(()=>requestBatches(props.items,search.value,status.value))
const visible=computed(()=>batches.value.flatMap(batch=>batch.visible))
const selected=ref(Number(query.get('request_id')))
const review=computed(()=>reviewPosition(visible.value,selected.value))
const decision=computed(()=>props.decisions.find(d=>d.id===review.value?.item.decision_id))
const selectedDecision=ref(props.decisions.find(d=>d.id===Number(query.get('decision_id')))?.id)
const creating=ref(!review.value && !!selectedDecision.value)
const missing=ref((query.has('request_id') || query.has('decision_id')) && !review.value && !creating.value)
let origin: {button:HTMLElement; top:number} | undefined

function navigate(id:string) {
    tab.value=id
    selected.value=0
    readingId.value=undefined
    missingDocument.value=false
    selectedDecision.value=undefined
    creating.value=false
    missing.value=false
    const url='/evidencias?view='+id
    if(page.url!==url) router.replace({url,preserveScroll:true,preserveState:true})
}
function detail(id:number,event?:MouseEvent) {
    if(event?.currentTarget instanceof HTMLElement) origin={button:event.currentTarget,top:window.scrollY}
    selected.value=id
    router.replace({url:'/evidencias?request_id='+id,preserveScroll:true,preserveState:true})
}
async function closeDetail() {
    const trigger=origin
    origin=undefined
    navigate('solicitudes')
    await nextTick()
    if(trigger?.button.isConnected) {
        trigger.button.focus({preventScroll:true})
        window.scrollTo(0,trigger.top)
    } else {
        document.getElementById('request-search')?.focus()
    }
}
watch(review,(current,previous)=>{
    if(previous && !current && selected.value) void closeDetail()
})
function requestCreated() {
    search.value=''
    status.value=''
    navigate('solicitudes')
}
const pending=computed(()=>props.readings.filter(item=>item.due_on&&!item.read_on).length)
const shownReadings=computed(()=>props.readings.filter(item=>(!readingKind.value || item.kind===readingKind.value) && (!onlyPending.value || (item.due_on&&!item.read_on)) && matches(item.title,readingSearch.value)))
const remaining=computed(()=>props.items.filter(i=>i.status!=='approved').length)
const late=computed(()=>props.items.filter(i=>i.late).length)
</script>
<template>
    <Head :title/>
    <div class="compliance">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1>{{ title }}</h1>
                <p v-if="library" class="ds-description">{{pending===1?'1 lectura por confirmar':pending+' lecturas por confirmar'}}</p>
                <p v-else class="ds-description">{{remaining===1?'1 evidencia pendiente':remaining+' evidencias pendientes'}} · {{late===1?'1 atrasada':late+' atrasadas'}}</p>
            </div>
            <TButton v-if="tab==='solicitudes' && decisions.length" @click="creating=true"><template #icon><Plus/></template>Solicitar evidencia</TButton>
        </header>
        <nav v-if="tabs.length>1" :aria-label="library?'Vistas de biblioteca':'Vistas de evidencias'">
            <button v-for="view in tabs" :key="view.id" :aria-current="tab===view.id?'page':undefined" @click="navigate(view.id)">
                <component :is="view.icon" :size="16" class="hidden shrink-0 sm:block" aria-hidden="true"/>{{view.label}}
            </button>
        </nav>
        <template v-if="tab==='solicitudes'">
            <p v-if="missing" class="empty" role="status">La solicitud o el control del enlace no está disponible para tu cuenta.</p>
            <div class="flex flex-wrap items-end gap-3">
                <div class="w-full sm:max-w-md sm:flex-1">
                    <TField id="request-search" v-model="search" type="search" label="Buscar solicitud" placeholder="Control, empresa o responsable"><template #icon><Search/></template></TField>
                </div>
                <label class="w-44">Estado<select v-model="status"><option value="">Todos</option><option value="open">Pendientes</option><option value="review">En revisión</option><option value="approved">Aprobadas</option><option value="observed">Observadas</option><option value="late">Atrasadas ({{late}})</option></select></label>
                <TButton v-if="search || status" variant="ghost" @click="search='';status=''">Limpiar filtros</TButton>
                <p role="status" class="self-end pb-2 text-muted sm:ml-auto">{{visible.length===1?'1 evidencia':visible.length+' evidencias'}}</p>
            </div>
            <p v-if="!batches.length" class="empty">{{items.length?'Sin coincidencias. Prueba otros filtros.':officer&&!decisions.length?'Registra controles aplicables para solicitar evidencias.':'No tienes solicitudes para revisar.'}}</p>
            <section v-else class="ds-panel divide-y divide-line" aria-label="Solicitudes de evidencia">
                <article v-for="batch in batches" :key="batch.key" class="grid items-center gap-3 py-4 first:pt-0 last:pb-0" :class="{'xl:grid-cols-[2fr_3fr]':batch.total===1}">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base leading-6">{{batch.visible[0].title}}</h2>
                            <p class="ds-description">{{batch.visible[0].owner}} · Del {{batch.visible[0].period_from}} al {{batch.visible[0].period_until}}</p>
                        </div>
                        <div v-if="batch.total>1" class="w-full sm:w-auto sm:min-w-48">
                            <p class="ds-label tabular-nums">{{batch.approved}} de {{batch.total}} aprobadas
                                <span v-if="batch.visible.length<batch.total"> · {{batch.visible.length===1?'1 coincidencia':batch.visible.length+' coincidencias'}}</span>
                            </p>
                            <TProgress :label="'Aprobación del lote '+batch.visible[0].title" :value="100*batch.approved/batch.total"/>
                        </div>
                    </div>
                    <ul class="grid gap-2">
                        <li v-for="row in batch.visible" :key="row.id" class="flex flex-wrap items-center gap-3 rounded-lg bg-soft px-3 py-2" :class="{'xl:bg-transparent xl:pr-0':batch.total===1}">
                            <div class="min-w-0 basis-full sm:flex-1">
                                <strong>{{row.code}} · {{row.company}}</strong><p class="text-muted">{{row.service}} · Plazo {{row.due_on}}</p>
                            </div>
                            <TStatus :tone="row.late?'danger':row.status==='approved'?'success':row.status==='review'?'info':'warning'">{{stateNames[row.status]}}{{row.late?' · Atrasada':''}}</TStatus>
                            <TButton variant="secondary" size="sm" class="ml-auto" aria-haspopup="dialog"
                                :aria-label="'Ver detalle de solicitud '+row.code+' de '+row.company+' · '+row.service+' · '+row.period_from" @click="detail(row.id,$event)">Ver detalle</TButton>
                        </li>
                    </ul>
                </article>
            </section>
            <RequestDetail v-if="review" v-bind="review" :total="visible.length" :decision :today :positions :staffed @move="detail" @close="closeDetail"/>
            <RequestForm v-else-if="creating && decisions.length" :positions :staffed :decisions :initial="selectedDecision" @saved="requestCreated" @close="navigate('solicitudes')"/>
        </template>
        <section v-else-if="tab==='lecturas'" class="ds-panel grid gap-4">
            <div>
                <h2>Documentos vigentes</h2>
                <p class="ds-description">Versiones publicadas para tu cuenta. En Documentos, los gestores preparan y revisan los cambios.</p>
            </div>
            <div v-if="missingDocument || (readingId!==undefined && !openedReading)" class="empty" role="status">
                <span>{{missingDocument?'La versión del enlace no está disponible para tu cuenta.':'La lectura del enlace no está disponible para tu cuenta.'}}</span>
                <TButton size="sm" variant="ghost" @click="navigate('lecturas')">Volver a mis lecturas</TButton>
            </div>
            <p v-if="!readings.length" class="empty">No hay documentos publicados y vigentes para tu cuenta.</p>
            <div v-else class="flex flex-wrap items-end gap-3">
                <div class="flex-1 basis-56 sm:max-w-md">
                    <TField v-model="readingSearch" type="search" label="Buscar documento"><template #icon><Search/></template></TField>
                </div>
                <label>Tipo de documento
                    <select v-model="readingKind">
                        <option value="">Todos</option>
                        <option v-for="(label, key) in documentKinds" :key="key" :value="key">{{label}}</option>
                    </select>
                </label>
                <label><input v-model="onlyPending"  type="checkbox">Solo pendientes de confirmación ({{pending}})</label>
            </div>
            <p v-if="readings.length && !shownReadings.length" class="empty" role="status">Sin lecturas para esta consulta.
                <TButton variant="ghost" @click="readingSearch='';readingKind='';onlyPending=false">Limpiar filtros</TButton>
            </p>
            <article v-for="reading in shownReadings" :key="reading.id" class="flex flex-wrap items-center gap-4 border-t border-line py-4">
                <div class="mr-auto"><h3>{{reading.title}} · v{{reading.number}}</h3><p class="ds-description">{{documentKinds[reading.kind]}} · {{ reading.valid_until ? 'Hasta ' + versionDate(reading.valid_until) : 'Sin vencimiento' }}<template v-if="reading.organization_wide"> · Toda la organización</template></p></div>
                <TButton v-if="reading.previewable" size="sm" variant="secondary" aria-haspopup="dialog" @click="selectReading(reading.id)">
                    <template #icon><BookOpen/></template>Leer documento
                </TButton>
                <a v-else :href="'/evidencias/versiones/'+reading.id"  :aria-label="'Descargar '+reading.title+' · v'+reading.number"><Download :size="16" aria-hidden="true"/>Descargar</a>
                <TButton v-if="reading.transcribed" size="sm" variant="secondary" aria-haspopup="dialog" @click="selectReading(reading.id)">
                    <template #icon><BookOpen/></template>Ver transcripción
                </TButton>
                <TStatus v-if="reading.read_on" tone="success">Lectura del {{reading.read_on}}</TStatus>
                <template v-else-if="reading.due_on">
                    <TStatus :tone="reading.due_on<today?'danger':'warning'">Plazo {{reading.due_on}}</TStatus>
                    <PostForm inline :action="'/evidencias/versiones/'+reading.id+'/lectura'" submit="Confirmar mi lectura"/>
                </template>
                <TStatus v-else tone="neutral">Sin confirmación obligatoria</TStatus>
            </article>
            <WorkDialog v-if="openedReading" reading :title="openedReading.title+' · v'+openedReading.number" @close="selectReading()">
                <div class="grid min-w-0 gap-4">
                    <p class="text-muted">DOC-{{openedReading.document_id}} · {{documentKinds[openedReading.kind]}} · Vigencia · {{ documentPeriod(openedReading.valid_from, openedReading.valid_until) }}</p>
                    <Transcription v-if="openedReading.transcribed" :key="openedReading.id" :id="openedReading.id" transcribed read-only/>
                    <DocumentReader v-else-if="openedReading.previewable" :id="openedReading.id"/>
                    <template v-else>
                        <a :href="'/evidencias/versiones/'+openedReading.id"><Download :size="16" aria-hidden="true"/>Descargar original</a>
                        <DocumentHashes :id="openedReading.id"/>
                    </template>
                    <div v-if="openedReading.due_on || openedReading.read_on" class="border-t border-line pt-4">
                        <TStatus v-if="openedReading.read_on" tone="success">Lectura del {{openedReading.read_on}}</TStatus>
                        <PostForm v-else inline :action="'/evidencias/versiones/'+openedReading.id+'/lectura'" submit="Confirmar mi lectura"/>
                    </div>
                </div>
            </WorkDialog>
        </section>
        <template v-else-if="tab==='plantillas'">
            <TemplateLibrary :officer @use="picked=$event"/>
            <DocumentForm v-if="picked" :data="props" :initial-template="picked"
                @close="picked=undefined" @saved="picked=undefined;navigate('documentos')"/>
        </template>
        <Documents v-else-if="tab==='documentos'" :data="props"/>
        <Schedules v-else-if="tab==='programaciones' && officer" :schedules :positions :staffed :decisions/>
        <ReviewRules v-else-if="tab==='reglas' && officer" :companies :rules :roles :scopes/>
    </div>
</template>
