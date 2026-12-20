<script setup lang="ts">
import {computed,nextTick,ref,watch} from 'vue'
import {Head,Link,router,usePage} from '@inertiajs/vue3'
import {Search,Plus,ChevronRight,BookOpen,Building2,SlidersHorizontal,Grid2X2,ListChecks,Scale,ChartNoAxesCombined,Library,ShieldCheck} from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TStatus from '../../Design/TStatus.vue'
import TProgress from '../../Design/TProgress.vue'
import TField from '../../Design/TField.vue'
import ApplicabilityDialog from './ApplicabilityDialog.vue'
import PositionField from '../../Design/PositionField.vue'
import Catalog from './Catalog.vue'
import GroupDeclarations from './GroupDeclarations.vue'
import IsoReference from './IsoReference.vue'
import Maturity from './Maturity.vue'
import {assessmentDraft} from './assessment'
import AssessmentLevels from './AssessmentLevels.vue'
import {maturityLevels,maturityScale} from './maturityScale'
import LegalMatrix from './LegalMatrix.vue'
import WorkDialog from './WorkDialog.vue'
import PostForm from './PostForm.vue'
import {framework,matches,nameFor,type Controls} from './types'
import './compliance.css'

const props=defineProps<Controls>()
const views = [
    {id:'cobertura', label:'Cobertura', icon:Grid2X2},
    {id:'aplicabilidad', label:'Aplicabilidad', icon:ListChecks},
    {id:'legal', label:'Matriz legal', icon:Scale},
    {id:'madurez', label:'Madurez', icon:ChartNoAxesCombined},
    {id:'marcos', label:'Marcos y alcances', icon:Library},
    {id:'benchmarks', label:'Benchmarks', icon:ShieldCheck},
]
const tabs = computed(() => props.manage ? views : views.slice(0,5))
const isoTab=6
const groupTab=7
const page=usePage()
const requested=new URL(page.url,'https://tayka.local').searchParams
const viewIndex = tabs.value.findIndex(view => view.id === requested.get('tab'))
const tab = ref(viewIndex >= 0 ? viewIndex : !props.manage ? 0 : requested.get('tab')==='grupo' ? groupTab :
    requested.get('catalog')==='iso' || (!props.scopes.length && props.editions.some(e=>e.iso)) ? isoTab : 0)
function openTab(index:number) {
    tab.value=index
    const url=new URL(page.url,'https://tayka.local')
    if(index===isoTab) url.searchParams.set('catalog','iso')
    else url.searchParams.delete('catalog')
    if(index===isoTab) url.searchParams.delete('tab')
    else url.searchParams.set('tab',index===groupTab ? 'grupo' : views[index].id)
    const path=url.pathname+url.search
    if(page.url!==path) router.replace({url:path,preserveScroll:true,preserveState:true})
}
const search=ref('')
const rows=computed(()=>props.matrix.filter(row=>matches(row.code+' '+row.name,search.value)))
const cells=computed(()=>rows.value.flatMap(row=>row.cells))
const obligations=computed(()=>props.obligations.filter(item=>cells.value.some(c=>c.id===item.decision_id)))
const columns=computed(()=>props.companies.filter(c=>cells.value.some(cell=>cell.company_id===c.id)))
const registration=ref<{mode:'scope'|'decide';editionId?:number}>()
const selected=ref<number>(0)
const cell=computed(()=>props.matrix.flatMap(row=>row.cells).find(item=>item.id===selected.value))
const latest=computed(()=>cell.value?.history[0])
const availableEvidence=computed(()=>cell.value?.documents.filter(file=>file.available_today) ?? [])
function newAssessment() {
    return assessmentDraft(latest.value, availableEvidence.value, props.policies)
}
const draft=ref(newAssessment())
const rating=computed(()=>draft.value.detailed || draft.value.current_level!=='' || draft.value.target_level!=='')
const saved=ref(false)
const assessmentNumber=ref(0)
const result=ref<HTMLElement>()
watch(selected,()=>{
    draft.value=newAssessment()
    saved.value=false
})
async function assessed() {
    await nextTick()
    draft.value=newAssessment()
    assessmentNumber.value++
    saved.value=true
    await nextTick()
    result.value?.focus()
}
const reusable=computed(()=>{
    const target=cell.value
    if(!target) return []
    const controls=new Set([target.control_id])
    for(const link of props.links){
        if(link.control_id===target.control_id)controls.add(link.equivalent_id)
        if(link.equivalent_id===target.control_id)controls.add(link.control_id)
    }
    const until=target.period_from>props.today?target.period_from:props.today
    return props.evidence.filter(v=>controls.has(v.control_id) && v.company_id===target.company_id && v.service===target.service
        && v.period_from<=target.period_from && v.period_until>=until && v.valid_until>=until && !target.documents.some(file=>file.id===v.id))
})
const filters=ref({...props.filters})
const expanded = ref(false)
const activeFilters = computed(() => {
    const f = props.filters
    const scope = props.scopes.find(item=>item.id===Number(f.scope_id))
    return [
        f.country,
        f.company_id && nameFor(props.companies, Number(f.company_id)),
        scope ? scope.service + ' · ' + scope.period_from : f.scope_id && 'Alcance #' + f.scope_id,
        f.control_id && (props.matrix.find(row=>row.id===Number(f.control_id))?.code ?? 'Control #' + f.control_id),
        f.date && f.date !== props.today && f.date,
    ].filter(Boolean)
})
const companiesInCountry = computed(() => props.companies.filter(c=>!filters.value.country || c.country===filters.value.country))
const availableScopes = computed(() => props.scopes.filter(s=>filters.value.company_id
    ? Number(filters.value.company_id)===s.company_id : companiesInCountry.value.some(c=>c.id===s.company_id)))
const loading=ref(false)
const failed=ref(false)
function apply(clear=false) {
    failed.value=false
    if(clear){filters.value={};search.value=''}
    router.get('/controles',{...filters.value,tab:views[tab.value].id},{preserveState:true,preserveScroll:true,
        onSuccess(){expanded.value=false;filters.value={...props.filters}},
        onStart(){loading.value=true},onFinish(){loading.value=false},onNetworkError(){failed.value=true},onHttpException(){failed.value=true}})
}
</script>
<template>
    <Head title="Controles"/>
    <div class="compliance">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1>Controles</h1>
                <p class="ds-description">Seguimiento por empresa, servicio y período.</p>
            </div>
            <div v-if="manage" class="flex flex-wrap gap-2" role="group" aria-label="Alcance y referencias">
                <TButton :variant="tab===groupTab?'primary':'secondary'" :aria-pressed="tab===groupTab" :disabled="loading" @click="openTab(groupTab)"><template #icon><Building2/></template>Alcance del grupo</TButton>
                <TButton :variant="tab===isoTab?'primary':'secondary'" :aria-pressed="tab===isoTab" :disabled="loading" @click="openTab(isoTab)"><template #icon><BookOpen/></template>Catálogo ISO</TButton>
            </div>
        </header>
        <nav aria-label="Vistas de controles">
            <button v-for="(view,index) in tabs" :key="view.id" :aria-current="tab===index?'page':undefined" :disabled="loading" @click="openTab(index)">
                <component :is="view.icon" :size="16" class="hidden shrink-0 sm:block" aria-hidden="true"/>{{view.label}}
            </button>
        </nav>
        <section v-if="tab<4" class="ds-panel grid grid-cols-1 gap-4">
            <div class="flex flex-wrap items-end gap-3">
                <div v-if="tab<2" class="mr-auto w-full lg:w-auto">
                    <h2>{{tab?'Declaración de aplicabilidad (SoA)':'Cobertura del grupo'}}</h2>
                    <p class="ds-description" role="status">{{loading?'Consultando…':(rows.length===1?'1 control':rows.length+' controles')+' · '+(cells.length===1?'1 decisión':cells.length+' decisiones')}} · {{props.filters.date||today}}</p>
                </div>
                <div v-if="tab===3" class="mr-auto">
                    <h2>Madurez por control</h2>
                    <p class="ds-description">{{props.filters.date||today}} · Elige un control para consultar o registrar su evaluación.</p>
                </div>
                <div v-else class="flex-1 sm:max-w-xs lg:min-w-56">
                    <TField v-model="search" type="search" label="Buscar por código o nombre" placeholder="Buscar control"><template #icon><Search/></template></TField>
                </div>
                <TButton variant="secondary" aria-controls="control-filters" :aria-expanded="expanded" :disabled="loading" @click="expanded=!expanded">
                    <template #icon><SlidersHorizontal/></template>Filtros{{activeFilters.length?' · '+activeFilters.length:''}}
                </TButton>
                <TButton v-if="manage && (tab===1 || (tab===0 && !matrix.length))" @click="registration={mode:'decide'}">
                    <template #icon><Plus/></template>Registrar aplicabilidad
                </TButton>
            </div>
            <div v-if="activeFilters.length || (tab!==3 && search)" class="flex flex-wrap items-center gap-3">
                <span class="text-sm font-medium wrap-anywhere text-muted">{{activeFilters.join(' · ')}}</span>
                <TButton size="sm" variant="ghost" :disabled="loading" @click="apply(true)">Limpiar filtros</TButton>
            </div>
            <form id="control-filters" v-show="expanded" class="grid gap-3 rounded-xl border border-line bg-white p-4 sm:grid-cols-2 xl:grid-cols-[1fr_1.3fr_1.5fr_1fr_auto] xl:items-end" @submit.prevent="apply()">
                <label>País<select v-model="filters.country" @change="filters.company_id=undefined;filters.scope_id=undefined">
                    <option :value="undefined">Todos</option>
                    <option v-for="country in new Set(companies.map(c=>c.country))" :key="country">{{country}}</option>
                </select></label>
                <label>Empresa<select v-model="filters.company_id" @change="filters.scope_id=undefined">
                    <option :value="undefined">Todas</option>
                    <option v-for="company in companiesInCountry" :key="company.id" :value="company.id">{{company.name}}</option>
                </select></label>
                <label>Alcance<select v-model="filters.scope_id">
                    <option :value="undefined">Todos</option>
                    <option v-for="scope in availableScopes" :key="scope.id" :value="scope.id">{{nameFor(companies,scope.company_id)}} · {{scope.service}} · {{scope.period_from}}</option>
                </select></label>
                <label>Fecha de consulta<input type="date" :value="filters.date||today" @input="filters.date=($event.target as HTMLInputElement).value||undefined"></label>
                <TButton type="submit" :loading>{{failed?'Reintentar':'Filtrar'}}</TButton>
            </form>
            <p v-if="failed" role="alert" class="text-danger">No se pudieron consultar los controles. Abre los filtros para reintentar.</p>
            <LegalMatrix v-if="tab===2" :cells :obligations :positions :staffed :manage @open="selected=$event"/>
            <Maturity v-else-if="tab===3" :maturity :matrix :key="JSON.stringify(props.filters)" @open="selected=$event"/>
            <p v-else-if="!rows.length" class="empty">
                <template v-if="search || activeFilters.length">Sin coincidencias. Cambia la búsqueda o limpia los filtros.</template>
                <template v-else-if="manage">Registra la aplicabilidad de un control para ver su cobertura.
                    <span v-if="!scopes.length">Podrás crear el primer alcance durante el registro.</span>
                </template>
                <template v-else>No hay controles disponibles para esta fecha. Prueba otra fecha de consulta.</template>
            </p>
            <template v-else-if="!tab">
                <p class="text-sm text-muted">El avance incluye a todas las filiales donde aplica el control. Abre un servicio para ver sus evidencias.</p>
                <div class="matrix-scroll" role="region" aria-label="Cobertura por empresa" tabindex="0">
                    <table class="record-table coverage-table">
                        <thead><tr><th>Control corporativo</th><th>Grupo</th><th v-for="company in columns" :key="company.id">{{company.name}}</th></tr></thead>
                        <tbody><tr v-for="row in rows" :key="row.id">
                            <td class="sm:min-w-44"><span class="ds-label">{{row.code}}</span><p class="mt-1 font-semibold">{{row.name}}</p>
                                <details v-if="columns.some(company=>!row.cells.some(c=>c.company_id===company.id))" class="mt-2 sm:hidden">
                                    <summary>Empresas sin decisión</summary>
                                    <ul><li v-for="company in columns.filter(company=>!row.cells.some(c=>c.company_id===company.id))" :key="company.id">{{company.name}}</li></ul>
                                </details>
                            </td>
                            <td data-label="Grupo" class="sm:min-w-52">
                                <template v-if="row.coverage!==null">
                                    <p class="mb-1 font-medium">{{row.implemented_count}} de {{row.company_count}} · {{row.coverage===100?'Implementado':'En proceso'}}</p>
                                    <TProgress :value="row.coverage" :label="'Implementación corporativa de '+row.name"/>
                                    <TStatus class="mt-2" :tone="row.verified?'success':'warning'">{{row.verified?'Verificado':'Verificación pendiente'}}</TStatus>
                                </template>
                                <span v-else>No aplica</span>
                            </td>
                            <td v-for="company in columns" :key="company.id" :data-label="company.name" class="sm:min-w-48" :class="{'max-sm:hidden':!row.cells.some(c=>c.company_id===company.id)}">
                                <button v-for="entry in row.cells.filter(c=>c.company_id===company.id)" :key="entry.id" class="relative grid w-full gap-1 rounded-lg border border-line p-2 text-left hover:border-brand hover:bg-teal-50 sm:border-transparent sm:px-0 sm:py-0 sm:hover:border-transparent [&+button]:mt-2" aria-haspopup="dialog" @click="selected=entry.id">
                                    <span class="flex items-center justify-between gap-3 font-semibold text-brand"><span><span class="sr-only">{{row.code}} · {{company.name}} · </span>{{entry.service}}</span><ChevronRight class="shrink-0" :size="15" aria-hidden="true"/></span>
                                    <span v-if="!entry.applicable">No aplica</span>
                                    <span v-else class="flex flex-wrap items-center gap-2">
                                        <span>{{entry.implemented?'Implementado':'En proceso'}}</span>
                                        <TStatus :tone="entry.verified?'success':'warning'">{{entry.verified?'Verificado':'Pendiente'}}</TStatus>
                                    </span>
                                </button>
                                <span v-if="!row.cells.some(c=>c.company_id===company.id)" class="text-muted">Sin decisión</span>
                            </td>
                        </tr></tbody>
                    </table>
                </div>
            </template>
            <div v-else class="matrix-scroll" role="region" aria-label="Decisiones de aplicabilidad" tabindex="0">
                <table class="record-table fixed-reference">
                    <thead><tr><th>Control</th><th>Alcance</th><th>Decisión y motivo</th><th>Implementación</th><th>Responsable</th><th>Evidencia</th><th>Revisión</th><th>Normativa</th></tr></thead>
                    <tbody><tr v-for="c in cells" :key="c.id">
                        <td class="sm:min-w-44"><button class="text-left font-semibold text-brand" aria-haspopup="dialog" @click="selected=c.id">{{c.code}} · {{c.name}}</button></td>
                        <td data-label="Alcance" class="sm:min-w-44">{{c.country}} · {{c.company}} · {{c.service}}</td>
                        <td data-label="Decisión y motivo" class="sm:min-w-48"><strong>{{c.applicable?'Aplica':'No aplica'}}</strong><p>{{c.justification}}</p></td>
                        <td data-label="Implementación">{{!c.applicable?'—':c.implemented?'Implementado':'En proceso'}}</td>
                        <td data-label="Responsable">{{c.owner||'Por asignar'}}</td>
                        <td data-label="Evidencia" class="sm:min-w-44"><a v-for="file in c.documents" :key="file.id" :href="'/evidencias/versiones/'+file.id">{{file.title}} · v{{file.number}}</a><span v-if="!c.documents.length">—</span></td>
                        <td data-label="Revisión" class="whitespace-nowrap">{{c.review_on||'Sin fecha'}}</td>
                        <td data-label="Normativa" class="sm:min-w-36"><button v-for="legal in obligations.filter(i=>i.decision_id===c.id)" :key="legal.id" class="text-left text-brand" @click="openTab(2)">{{legal.regulation}} · {{legal.article}}</button><span v-if="!obligations.some(i=>i.decision_id===c.id)">—</span></td>
                    </tr></tbody>
                </table>
            </div>
        </section>
        <GroupDeclarations v-else-if="manage && tab===groupTab" :companies :declarations/>
        <Catalog v-else :data="props" :benchmarks="tab===5" :iso="tab===isoTab"
            @scope="registration={mode:'scope'}" @decide="registration={mode:'decide',editionId:$event}"/>
        <ApplicabilityDialog v-if="manage && registration" v-bind="registration" :data="props" @close="registration=undefined"/>
        <WorkDialog v-if="cell" :key="cell.id" :title="cell.code+' · '+cell.name" @close="selected=0">
            <article class="grid gap-5">
                <div>
                    <h3>{{cell.company}} · {{cell.service}}</h3>
                    <p class="ds-description">{{framework[cell.framework]}} · {{cell.edition}} · {{cell.period_from}} al {{cell.period_until}}</p>
                </div>
                <p><strong>{{cell.applicable?'Aplica':'No aplica'}}</strong> · {{cell.justification}}</p>
                <section v-if="cell.applicable" aria-label="Madurez del control" class="grid gap-3 rounded-lg border border-line bg-soft p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3>Madurez del control</h3>
                        <span v-if="latest" class="text-sm text-muted">Evaluación del {{latest.created_at.slice(0,10)}}</span>
                    </div>
                    <template v-if="latest && latest.current_level!==null && latest.target_level!==null">
                        <AssessmentLevels :assessment="latest"/>
                        <div v-if="latest.version_id || latest.document_version_id" class="flex flex-wrap gap-x-5 gap-y-1">
                            <a v-if="latest.version_id" :href="'/evidencias/versiones/'+latest.version_id">Evidencia #{{latest.version_id}}</a>
                            <a v-if="latest.document_version_id" :href="'/evidencias/versiones/'+latest.document_version_id">Versión documental #{{latest.document_version_id}}</a>
                        </div>
                    </template>
                    <p v-else class="text-muted">Sin evaluar</p>
                </section>
                <section v-if="manage && !cell.owner_position_id && cell.period_until>=today && (!props.filters.date || props.filters.date===today)" class="grid gap-3 rounded-lg border border-line p-4">
                    <h3>Asignar cargo responsable</h3>
                    <p class="ds-description">Completa el cargo de esta decisión. Se conservan la justificación, la autoría y las evaluaciones anteriores.</p>
                    <PostForm :action="'/controles/decisiones/'+cell.id+'/cargo'" submit="Asignar cargo" :disabled="!positions.length">
                        <PositionField :positions :staffed :company-id="cell.company_id"/>
                    </PostForm>
                </section>
                <p v-if="!cell.applicable"><strong>Cargo responsable</strong> · {{cell.owner}}</p>
                <div v-if="!cell.iso && cell.guidance" class="rounded-lg bg-soft p-4">
                    <h3>Orientación ISO 27002</h3><p class="mt-1 whitespace-pre-line">{{cell.guidance}}</p>
                </div>
                <template v-if="cell.applicable">
                    <div><h3>{{cell.implemented?'Implementado':'En proceso'}} · {{cell.owner||'Sin responsable'}}</h3>
                        <p>{{cell.measure||'Sin evaluación registrada'}}</p>
                    </div>
                    <div class="grid gap-2">
                        <h3>{{cell.verified?'Respaldo verificado':'Verificación pendiente'}}</h3>
                        <a v-for="file in cell.documents" :key="file.id" :href="'/evidencias/versiones/'+file.id">{{file.title}} · v{{file.number}} · {{file.period_from}} al {{file.period_until}}</a>
                        <Link v-if="cell.requestable" :href="'/evidencias?decision_id='+cell.id">Solicitar evidencia</Link>
                    </div>
                </template>
                <IsoReference v-if="cell.iso" :edition-id="cell.edition_id" :as-of="props.filters.date"
                    :toggle-label="cell.framework==='annex'?'Consultar control y guía ISO 27002':'Consultar requisito ISO 27001'"/>
                <template v-if="cell.applicable">
                    <p v-if="cell.period_until<today" class="text-muted">El alcance terminó. Las evaluaciones y sus vínculos quedan disponibles para consulta.</p>
                    <details v-else-if="manage" name="control-task">
                        <summary>Reutilizar respaldo de un control equivalente</summary>
                        <p v-if="!reusable.length" class="text-muted">No hay otro respaldo vigente de un control vinculado que cubra esta empresa, servicio y período.</p>
                        <PostForm v-else :action="'/controles/decisiones/'+cell.id+'/reutilizar'" submit="Vincular evidencia">
                            <label class="col-span-full">Evidencia vigente<select required name="version_id">
                                <option v-for="v in reusable" :key="v.id" :value="v.id">{{v.title}} · v{{v.number}} · {{v.period_from}} al {{v.period_until}}</option>
                            </select></label>
                        </PostForm>
                    </details>
                    <details v-if="cell.editable" :key="assessmentNumber" name="control-task" @toggle="($event.target as HTMLDetailsElement).open && (saved=false)">
                        <summary>Registrar evaluación y madurez</summary>
                        <p v-if="latest" class="mb-3 text-muted">Revisa los datos de la última evaluación. Al guardar se añadirá una nueva al historial.</p>
                        <p v-if="props.filters.date && props.filters.date!==today" class="mb-3 text-muted">La consulta usa otra fecha. La evaluación se registrará con fecha de hoy, {{today}}.</p>
                        <PostForm :disabled="!positions.length || (draft.detailed && !availableEvidence.length)" :action="'/controles/decisiones/'+cell.id+'/evaluaciones'" submit="Guardar evaluación" @saved="assessed">
                            <label>Implementación<select name="implemented"><option value="0">En proceso</option><option value="1" :selected="cell.implemented">Implementado</option></select></label>
                            <PositionField :positions :staffed :company-id="cell.company_id" :value="cell.owner_position_id"/>
                            <label :class="{'col-span-full':draft.detailed}">Medida implementada<textarea v-model="draft.measure" name="measure" required maxlength="4000"/></label>
                            <label v-if="!draft.detailed">Justificación<textarea v-model="draft.justification" name="justification" required maxlength="4000"/></label>
                            <label class="col-span-full">Documento asociado<select v-model="draft.document_version_id" name="document_version_id">
                                <option value="">Sin documento</option><option v-for="p in policies" :key="p.id" :value="p.id">{{p.title}} · v{{p.number}}</option>
                            </select></label>
                            <p v-if="latest?.document_version_id && !policies.some(p=>p.id===latest?.document_version_id)" class="col-span-full text-muted">La versión documental anterior ya no está disponible para esta evaluación.</p>
                            <div class="col-span-full border-t border-line pt-3">
                                <label><input v-model="draft.detailed" type="checkbox" name="detailed" value="1">Análisis detallado</label>
                                <p class="text-sm text-muted">Añade el nivel proyectado tras las mejoras y justifica cada nivel por separado.</p>
                            </div>
                            <p v-if="!availableEvidence.length" class="col-span-full rounded-lg bg-soft p-3 text-muted">
                                {{draft.detailed?'Desactiva el análisis detallado para guardar solo la implementación.':'Puedes guardar la implementación.'}}
                                Para evaluar la madurez necesitas una evidencia aprobada y vigente de este alcance.
                            </p>
                            <p v-else-if="latest?.current_level!=null && !availableEvidence.some(v=>v.id===latest?.version_id)" class="col-span-full text-muted">La evidencia anterior ya no está disponible para esta evaluación. Selecciona una evidencia vigente para registrar la madurez.</p>
                            <p v-else-if="!draft.detailed" class="col-span-full text-muted">Para evaluar madurez indica ambos niveles de 0 a 5 y elige una evidencia vigente.</p>
                            <template v-if="draft.detailed">
                                <section class="col-span-full rounded-lg bg-soft p-4">
                                    <h3>Escala de madurez</h3>
                                    <ol start="0" class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                                        <li v-for="item in maturityScale" :key="item.level">
                                            <strong>{{item.level}} · {{item.name}}</strong>
                                            <p class="text-muted">{{item.criterion}}</p>
                                        </li>
                                    </ol>
                                </section>
                                <div v-for="level in maturityLevels" :key="level.field" class="col-span-full grid gap-3 sm:grid-cols-[12rem_1fr]">
                                    <label>{{level.title}}
                                        <input v-model="draft[level.field]" type="number" :name="level.field" min="0" max="5" required :disabled="!availableEvidence.length">
                                    </label>
                                    <label>{{level.prompt}}
                                        <textarea v-model="draft[level.reason]" :name="level.reason" required maxlength="4000" :disabled="!availableEvidence.length"/>
                                    </label>
                                </div>
                            </template>
                            <template v-else>
                                <label>Nivel actual<input v-model="draft.current_level" type="number" name="current_level" min="0" max="5" :disabled="!availableEvidence.length" :required="rating"></label>
                                <label>Nivel objetivo<input v-model="draft.target_level" type="number" name="target_level" min="0" max="5" :disabled="!availableEvidence.length" :required="rating"></label>
                            </template>
                            <label class="col-span-full">Evidencia{{rating?' (obligatoria)':''}}<select v-model="draft.version_id" name="version_id" :disabled="!availableEvidence.length" :required="rating"><option value="">{{rating?'Selecciona una evidencia':'Sin evidencia'}}</option>
                                <option v-for="v in availableEvidence" :key="v.id" :value="v.id">{{v.title}} · v{{v.number}}</option>
                            </select></label>
                        </PostForm>
                    </details>
                    <p v-if="saved" ref="result" role="status" tabindex="-1" class="rounded-lg bg-success-soft p-3 text-success">
                        Evaluación guardada el {{today}}.
                        <template v-if="props.filters.date && props.filters.date<today">Consulta la fecha de hoy para verla en el historial.</template>
                    </p>
                    <section v-if="cell.history.length">
                        <h3>Evaluaciones</h3>
                        <div v-for="a in cell.history" :key="a.id" class="mt-3 grid gap-1 border-t border-line pt-3">
                            <span class="ds-label">{{a.created_at.slice(0,10)}} · Edición {{a.edition}} · {{a.owner}}</span>
                            <strong>{{a.implemented?'Implementado':'En proceso'}} · {{a.measure}}</strong>
                            <AssessmentLevels v-if="a.projected_level!==null" :assessment="a"/>
                            <template v-else>
                                <p>{{a.justification}}</p>
                                <p v-if="a.current_level!==null">Madurez {{a.current_level}} de 5 · Objetivo {{a.target_level}}</p>
                            </template>
                            <a v-if="a.document_version_id" :href="'/evidencias/versiones/'+a.document_version_id">Versión documental #{{a.document_version_id}}</a>
                            <a v-if="a.version_id" :href="'/evidencias/versiones/'+a.version_id">Evidencia #{{a.version_id}}</a>
                        </div>
                    </section>
                </template>
                <section v-if="cell.topics.length" class="grid gap-3">
                    <h3>Decisiones del comité</h3>
                    <article v-for="topic in cell.topics" :key="topic.id" class="grid gap-2 border-t border-line pt-3">
                        <p>{{topic.title}} · {{topic.resolved_at.slice(0,10)}} · {{topic.status}}</p>
                        <Link v-if="can_committee" :href="'/comite#asunto-'+topic.id">Ver acuerdo</Link>
                        <Link v-for="task in topic.actions" :key="task.id" :href="'/acciones?id='+task.id">
                            {{task.name}} · {{task.progress}} % · Plazo {{task.due_on}}
                        </Link>
                    </article>
                </section>
                <div class="flex flex-wrap gap-4">
                    <Link v-if="can_risk" :href="'/riesgos?control='+cell.control_id">Ver impacto en riesgos</Link>
                    <Link v-if="can_committee" :href="'/comite?origin_type=control&origin_id='+cell.control_id">Elevar al comité</Link>
                </div>
            </article>
        </WorkDialog>
    </div>
</template>
