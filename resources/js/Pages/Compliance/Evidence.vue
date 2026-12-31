<script setup lang="ts">
import {computed,defineAsyncComponent,nextTick,ref,shallowRef,watch} from 'vue'
import {Head,usePage,router} from '@inertiajs/vue3'
import {Plus,Search,Download,ListChecks,BookOpen,CalendarDays,Settings2} from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TField from '../../Design/TField.vue'
import TStatus from '../../Design/TStatus.vue'
import RequestTracking from './Evidence/RequestTracking.vue'
import RequestDetail from './Evidence/RequestDetail.vue'
import {requestBatches,reviewPosition,useRequestOrder,type RequestFilters} from './Evidence/requestBatches'
import type { Template } from './Templates/template'
import DocumentForm from './Documents/DocumentForm.vue'
import Documents from './Documents/Documents.vue'
import LibraryTabs from './Documents/LibraryTabs.vue'
import DocumentReader from './Documents/DocumentReader.vue'
import { documentPeriod, libraryDestination, libraryUrl, versionDate } from './Documents/libraryContent'
import DocumentHashes from './Documents/DocumentHashes.vue'
import WorkDialog from './Shared/WorkDialog.vue'
import Schedules from './Evidence/Schedules.vue'
import RequestForm from './Evidence/RequestForm.vue'
import ReviewRules from './Evidence/ReviewRules.vue'
import PostForm from './Evidence/PostForm.vue'
import {matches,documentKinds,type Evidence} from './types'
import './compliance.css'

const Transcription = defineAsyncComponent(() => import('./Documents/Transcription.vue'))
const TemplateLibrary=defineAsyncComponent(()=>import('./Templates/TemplateLibrary.vue'))
const picked=shallowRef<Template>()
const props=defineProps<Evidence>()
const page=usePage<{ auth: { nav: string[]; corporateName:string|null } }>()
const corporateName=computed(()=>page.props.auth.corporateName)
const query=new URL(page.url,'https://tayka.local').searchParams
const canList=computed(()=>!!(props.can_create || props.manage || props.versions.length || page.props.auth.nav.includes('/evidencias?view=documentos')))
const tabs=computed(()=>[
    {id:'solicitudes',label:'Seguimiento',icon:ListChecks},
    ...(props.officer?[{id:'programaciones',label:'Programaciones',icon:CalendarDays},{id:'reglas',label:'Reglas de revisión',icon:Settings2}]:[]),
])
const inLibrary=(id:string)=>id==='lecturas'||id==='documentos'||id==='plantillas'
function initialView() {
    if (query.has('decision_id') || query.has('request_id')) return 'solicitudes'
    const id = query.get('view') ?? ''
    if (id === 'documentos' && !canList.value || id === 'plantillas' && !props.manage) return 'lecturas'
    return inLibrary(id) || tabs.value.some(view => view.id === id) ? id : 'solicitudes'
}
const tab=ref(initialView())
const library=computed(()=>inLibrary(tab.value))
const title=computed(()=>library.value?'Biblioteca documental':'Evidencias')
const search=ref('')
const status=ref('')
const filters=ref<RequestFilters>({})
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
const order=useRequestOrder(()=>requestBatches(props.items,search.value,status.value,filters.value,props.today))
const batches=order.rows
const visible=computed(()=>batches.value.flatMap(batch=>batch.visible))
const selected=ref(Number(query.get('request_id')))
const review=computed(()=>reviewPosition(visible.value,selected.value))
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
    filters.value={}
    navigate('solicitudes')
}
const pending=computed(()=>props.readings.filter(item=>item.due_on&&!item.read_on).length)
const shownReadings=computed(()=>props.readings.filter(item=>(!readingKind.value || item.kind===readingKind.value) && (!onlyPending.value || (item.due_on&&!item.read_on)) && matches([item.title,item.sgsi_group_name].join(' '),readingSearch.value)))
const remaining=computed(()=>props.items.filter(i=>i.status==='open' || i.status==='observed').length)
const inReview=computed(()=>props.items.filter(i=>i.status==='review').length)
</script>
<template>
    <Head :title/>
    <div class="compliance">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1>{{ title }}</h1>
                <p v-if="tab==='lecturas'" class="ds-description">{{pending===1?'1 lectura por confirmar':pending+' lecturas por confirmar'}}</p>
                <p v-else-if="library" class="ds-description">Consulta las versiones y la vigencia de los documentos del SGSI.</p>
                <p v-else class="ds-description"><span v-if="corporateName">{{ corporateName }} · </span>{{remaining===1?'1 entrega pendiente':remaining+' entregas pendientes'}} · {{inReview}} en revisión</p>
            </div>
            <TButton v-if="tab==='solicitudes' && decisions.length" @click="creating=true"><template #icon><Plus/></template>Solicitar evidencia</TButton>
        </header>
        <LibraryTabs v-if="library" :active="tab" :documents="canList" :templates="manage" @select="navigate"/>
        <nav v-else-if="tabs.length>1" aria-label="Vistas de evidencias">
            <button v-for="view in tabs" :key="view.id" :aria-current="tab===view.id?'page':undefined" @click="navigate(view.id)">
                <component :is="view.icon" :size="16" class="hidden shrink-0 sm:block" aria-hidden="true"/>{{view.label}}
            </button>
        </nav>
        <template v-if="tab==='solicitudes'">
            <p v-if="missing" class="empty" role="status">La solicitud o el control del enlace no está disponible para tu cuenta.</p>
            <RequestTracking v-model:search="search" v-model:status="status" v-model:filters="filters"
                :items :today :batches :order :count="visible.length" :needs-control="officer && !decisions.length" :corporate-name @detail="detail"/>
            <RequestDetail v-if="review" v-bind="review" :total="visible.length" :today :positions :staffed @move="detail" @close="closeDetail"/>
            <RequestForm v-else-if="creating && decisions.length" :positions :staffed :decisions :initial="selectedDecision"
                :require-initial="!!selectedDecision" @saved="requestCreated" @close="navigate('solicitudes')"/>
        </template>
        <section v-else-if="tab==='lecturas'" class="ds-panel grid gap-4">
            <div>
                <h2>Documentos vigentes</h2>
                <p class="ds-description">Aquí puedes leer las políticas, procedimientos y anexos publicados para tu cuenta.</p>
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
                <div class="mr-auto min-w-0 wrap-anywhere">
                    <h3>{{reading.title}} · v{{reading.number}}</h3>
                    <p class="ds-description">
                        {{documentKinds[reading.kind]}}
                        <template v-if="reading.sgsi_group_name"> · {{reading.sgsi_group_name}}</template>
                        · {{ reading.valid_until ? 'Hasta ' + versionDate(reading.valid_until) : 'Sin vencimiento' }}
                        <template v-if="reading.organization_wide"> · Toda la organización</template>
                    </p>
                </div>
                <TButton v-if="reading.can_file && reading.previewable" size="sm" variant="secondary" aria-haspopup="dialog" @click="selectReading(reading.id)">
                    <template #icon><BookOpen/></template>Leer documento
                </TButton>
                <a v-else-if="reading.can_download" :href="'/evidencias/versiones/'+reading.id"  :aria-label="'Descargar '+reading.title+' · v'+reading.number"><Download :size="16" aria-hidden="true"/>Descargar</a>
                <TButton v-if="reading.can_file && reading.transcribed" size="sm" variant="secondary" aria-haspopup="dialog" @click="selectReading(reading.id)">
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
                    <p class="text-muted wrap-anywhere">
                        DOC-{{openedReading.document_id}} · {{documentKinds[openedReading.kind]}}
                        <template v-if="openedReading.sgsi_group_name"> · {{ openedReading.sgsi_group_name }}</template>
                        · Vigencia · {{ documentPeriod(openedReading.valid_from, openedReading.valid_until) }}
                    </p>
                    <Transcription v-if="openedReading.can_file && openedReading.transcribed" :allow-download="openedReading.can_download" :key="openedReading.id" :id="openedReading.id" transcribed read-only/>
                    <DocumentReader v-else-if="openedReading.can_file && openedReading.previewable" :allow-download="openedReading.can_download" :allow-export="openedReading.can_export" :id="openedReading.id"/>
                    <template v-else>
                        <a v-if="openedReading.can_download" :href="'/evidencias/versiones/'+openedReading.id"><Download :size="16" aria-hidden="true"/>Descargar original</a>
                        <DocumentHashes v-if="openedReading.can_file" :id="openedReading.id"/>
                        <p v-else-if="!openedReading.can_download" class="text-muted">Tu acceso permite consultar la ficha.</p>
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
