<script setup lang="ts">
import {computed,ref} from 'vue'
import {Head,router,usePage} from '@inertiajs/vue3'
import {Search,Plus,ChevronRight,BookOpen,Building2,SlidersHorizontal,Grid2X2,ListChecks,Scale,ChartNoAxesCombined,Library,ShieldCheck} from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TStatus from '../../Design/TStatus.vue'
import TProgress from '../../Design/TProgress.vue'
import TField from '../../Design/TField.vue'
import ApplicabilityDialog from './ApplicabilityDialog.vue'
import ControlPanel from './ControlPanel.vue'
import Catalog from './Catalog.vue'
import GroupDeclarations from './GroupDeclarations.vue'
import Maturity from './Maturity.vue'
import LegalMatrix from './LegalMatrix.vue'
import {matches,nameFor,type Controls} from './types'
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
                <TButton v-if="manage && (tab===1 || (tab===0 && !matrix.length))" :disabled="loading" @click="registration={mode:'decide'}">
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
            <p v-if="loading && tab>=2" role="status" class="text-muted">Consultando controles…</p>
            <fieldset :disabled="loading" :aria-busy="loading" aria-label="Resultados de controles" class="grid grid-cols-1 gap-4 disabled:opacity-60">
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
            </fieldset>
        </section>
        <GroupDeclarations v-else-if="manage && tab===groupTab" :companies :declarations/>
        <Catalog v-else :data="props" :benchmarks="tab===5" :iso="tab===isoTab"
            @scope="registration={mode:'scope'}" @decide="registration={mode:'decide',editionId:$event}"/>
        <ApplicabilityDialog v-if="manage && registration" v-bind="registration" :data="props" @close="registration=undefined"/>
        <ControlPanel v-if="cell" :key="cell.id" :cell :data="props" @close="selected=0"/>
    </div>
</template>
