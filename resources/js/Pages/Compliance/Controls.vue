<script setup lang="ts">
import {computed,nextTick,ref} from 'vue'
import {Head,router,usePage} from '@inertiajs/vue3'
import {Search,Plus,ChevronRight,BookOpen,Building2,SlidersHorizontal,Grid2X2,ListChecks,Scale,ChartNoAxesCombined,Library} from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TSortHeader from '../../Design/TSortHeader.vue'
import {useTableSort} from '../../Design/tableSort'
import ControlStatusTable from './Controls/ControlStatusTable.vue'
import {versionDate} from './Documents/libraryContent'
import TField from '../../Design/TField.vue'
import ApplicabilityDialog from './Controls/ApplicabilityDialog.vue'
import ControlPanel from './Controls/ControlPanel.vue'
import GroupControlPanel from './Controls/GroupControlPanel.vue'
import {coverageName, controlDestination} from './Controls/coverageView'
import Catalog from './Catalog/Catalog.vue'
import { initialCatalogView } from './Catalog/catalogAccess'
import GroupDeclarations from './Scope/GroupDeclarations.vue'
import Maturity from './Maturity/Maturity.vue'
import {filterObligations,validityLabels,type LegalValidity} from './Legal/legalMatrix'
import LegalMatrix from './Legal/LegalMatrix.vue'
import {matches,nameFor,type Controls,type Row} from './types'
import './compliance.css'

const props=defineProps<Controls>()
const tabs = [
    {id:'cobertura', label:'Estado de controles', icon:Grid2X2},
    {id:'aplicabilidad', label:'Aplicabilidad', icon:ListChecks},
    {id:'legal', label:'Matriz legal', icon:Scale},
    {id:'madurez', label:'Madurez', icon:ChartNoAxesCombined},
    {id:'marcos', label:'Marcos y alcances', icon:Library},
]
const marcosTab=tabs.findIndex(view=>view.id==='marcos')
const isoTab=tabs.length
const groupTab=isoTab+1
const page=usePage<{ auth: { sgsiGroup: string | null } }>()
const sgsiGroup=computed(()=>page.props.auth.sgsiGroup)
const requested=new URL(page.url,'https://tayka.local').searchParams
const defaultView = initialCatalogView({
    matrix: !!props.matrix.length, legal: !!props.legalCompanies.length || !!props.legalCells.length, frameworks: props.frameworkAccess.view,
    benchmarks: props.benchmarkAccess.view, iso: !props.scopes.length && props.editions.some(e=>e.iso), manage: props.manage,
})
const requestedTab = requested.get('tab') || (props.frameworkAccess.view && requested.get('catalog')==='iso' ? 'iso' : defaultView)
const benchmarkOpen=ref(props.benchmarkAccess.view && requestedTab==='benchmarks')
const viewIndex = tabs.findIndex(view => view.id === requestedTab)
const tab = ref(benchmarkOpen.value ? marcosTab : viewIndex >= 0 ? viewIndex :
    props.frameworkAccess.view && requestedTab==='grupo' ? groupTab :
    props.frameworkAccess.view && requestedTab==='iso' ? isoTab : 0)
function openTab(index:number) {
    missingDestination.value=false
    if (index!==marcosTab) benchmarkOpen.value=false
    tab.value=index
    const url=new URL(page.url,'https://tayka.local')
    url.searchParams.delete('decision_id')
    if(index===isoTab) url.searchParams.set('catalog','iso')
    else url.searchParams.delete('catalog')
    if(index===isoTab) url.searchParams.delete('tab')
    else url.searchParams.set('tab',index===groupTab ? 'grupo' : tabs[index].id)
    const path=url.pathname+url.search
    if(page.url!==path) router.replace({url:path,preserveScroll:true,preserveState:true})
}
const controlSearch=ref('')
const legalSearch=ref<string>()
const legalValidity=ref<LegalValidity>('all')
const legalDate=computed(()=>props.filters.date||props.today)
const legalMatrix=ref<InstanceType<typeof LegalMatrix>>()
const search=computed({
    get:()=>tab.value===2 ? legalSearch.value??'' : controlSearch.value,
    set:(value:string)=>{ if(tab.value===2) legalSearch.value=value
        else controlSearch.value=value },
})
const rows=computed(()=>props.matrix.filter(row=>matches(row.code+' '+row.name,search.value)))
function applicability(row: Row) {
    if (row.cells.every(cell => cell.applicable)) return 'Aplica en los alcances visibles'
    return row.cells.every(cell => !cell.applicable) ? 'No aplica en los alcances visibles' : 'Decisiones distintas según alcance'
}
const order = useTableSort(() => rows.value, {
    control: row => [row.code, row.name],
    applicability,
    implementation: row => row.coverage,
    detail: row => [row.code, row.name],
})
const cells=computed(()=>rows.value.flatMap(row=>row.cells))
const legalCells=computed(()=>{
    const visible = new Map(props.matrix.flatMap(row=>row.cells).map(cell=>[cell.id,cell]))
    return props.legalCells.map(cell=>({
        ...cell, documents:visible.get(cell.id)?.documents??[], openable:visible.has(cell.id),
        writable:props.legalEditable.includes(cell.company_id),
    }))
})
const legalDestinations=computed(()=>props.companies.filter(company=>props.legalEditable.includes(company.id)))
const legalWrite=computed(()=>legalDestinations.value.length > 0)
const obligations=computed(()=>filterObligations(props.obligations,legalCells.value,search.value,{
    date:legalDate.value, validity:legalValidity.value,
}))
const groupName=computed(()=>props.corporateName ?? props.declarations[0]?.group_name ?? (props.matrix.some(row=>row.company_count>1) ? 'Grupo' : coverageName([],props.companies)))
const groupCompanies=computed(()=>{
    const members=props.declarations[0]?.companies
    return members?.length ? props.companies.filter(company=>members.some(member=>member.id===company.id)) : props.companies
})
const missingCompanies=(row:Row)=>groupCompanies.value.filter(company=>!row.cells.some(cell=>cell.company_id===company.id)).length
const groupControl=ref<number>(0)
const returningEntry=ref<number>(0)
function openEntry(id:number) { returningEntry.value=id; selected.value=id }
function closeGroup() {
    const id=groupControl.value
    groupControl.value=0
    returningEntry.value=0
    void nextTick(()=>document.querySelector<HTMLButtonElement>(`[data-group-control="${id}"]`)?.focus())
}
const groupRow=computed(()=>props.matrix.find(row=>row.id===groupControl.value))
const registration=ref<{mode:'scope'|'decide';editionId?:number}>()
const selected=ref(tab.value===0 ? controlDestination(requested, props.matrix) ?? 0 : 0)
const missingDestination=ref(requested.has('decision_id') && !selected.value)
function openStatus(row: Row) {
    if (row.cells.length !== 1) {
        groupControl.value = row.id
        return
    }
    selected.value = row.cells[0].id
    replaceDestination(selected.value)
}
function replaceDestination(decision?: number) {
    missingDestination.value = false
    const url = new URL(page.url, 'https://tayka.local')
    if (decision) {
        url.searchParams.set('tab','cobertura')
        url.searchParams.set('decision_id', String(decision))
    } else url.searchParams.delete('decision_id')
    const path = url.pathname + url.search
    if (path !== page.url) router.replace({url:path,preserveScroll:true,preserveState:true})
}
function closeEntry() {
    const control = cell.value?.control_id
    selected.value = 0
    if (!groupControl.value && tab.value === 0) {
        replaceDestination()
        void nextTick(()=>document.querySelector<HTMLButtonElement>(`[data-group-control="${control}"]`)?.focus())
    }
}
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
        tab.value===2 && legalValidity.value!=='all' && validityLabels[legalValidity.value],
    ].filter(Boolean)
})
const filterCompanies = computed(() => tab.value===2 ? props.companies.filter(c=>props.legalCompanies.includes(c.id)) : props.companies)
const companiesInCountry = computed(() => filterCompanies.value.filter(c=>!filters.value.country || c.country===filters.value.country))
const availableScopes = computed(() => props.scopes.filter(s=>filters.value.company_id
    ? Number(filters.value.company_id)===s.company_id : companiesInCountry.value.some(c=>c.id===s.company_id)))
const loading=ref(false)
const failed=ref(false)
function apply(clear=false) {
    missingDestination.value=false
    failed.value=false
    if(clear){
        filters.value={}
        search.value=''
        if(tab.value===2) legalValidity.value='all'
    }
    router.get('/controles',{...filters.value,tab:tabs[tab.value].id},{preserveState:true,preserveScroll:true,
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
                <p class="ds-description">{{ sgsiGroup ? sgsiGroup + ' · Seguimiento por servicio y período.' : 'Seguimiento por empresa, servicio y período.' }}</p>
                <p v-if="partial" class="mt-1 text-sm text-muted">
                    Alcance parcial · Solo puedes abrir las aplicaciones autorizadas. Los totales corresponden al grupo.
                </p>
                <p v-else-if="filters.company_id || filters.scope_id" class="mt-1 text-sm text-muted">
                    El detalle muestra tu selección. La verificación del grupo exige respaldo en todas las sociedades aplicables.
                </p>
            </div>
            <div v-if="frameworkAccess.view" class="flex flex-wrap gap-2" role="group" aria-label="Alcance y referencias">
                <TButton :variant="tab===groupTab?'primary':'secondary'" :aria-pressed="tab===groupTab" :disabled="loading" @click="openTab(groupTab)"><template #icon><Building2/></template>Alcance del grupo</TButton>
                <TButton :variant="tab===isoTab?'primary':'secondary'" :aria-pressed="tab===isoTab" :disabled="loading" @click="openTab(isoTab)"><template #icon><BookOpen/></template>Catálogo ISO</TButton>
            </div>
        </header>
        <nav aria-label="Vistas de controles" class="max-sm:gap-x-1">
            <button v-for="(view,index) in tabs" :key="view.id" class="max-sm:text-xs" :aria-current="tab===index?'page':undefined" :disabled="loading" @click="openTab(index)">
                <component :is="view.icon" :size="16" class="hidden shrink-0 sm:block" aria-hidden="true"/>{{view.label}}
            </button>
        </nav>
        <p v-if="missingDestination && !tab" role="status" class="rounded-lg bg-warning-soft p-3 text-warning">
            El control del enlace no está disponible para tu cuenta o período.
            <button type="button" class="font-semibold underline" @click="replaceDestination()">Descartar aviso</button>
        </p>
        <section v-if="tab<marcosTab" class="ds-panel grid grid-cols-1 gap-4">
            <div class="flex flex-wrap items-end gap-3">
                <div v-if="tab<2" class="mr-auto w-full lg:w-auto">
                    <h2>{{tab?'Declaración de aplicabilidad (SoA)':groupName}}</h2>
                    <p class="ds-description" role="status">
                        {{ loading ? 'Consultando…' : rows.length===1 ? '1 control' : rows.length+' controles' }}
                        <template v-if="tab"> · {{ cells.length===1?'1 decisión':cells.length+' decisiones' }}</template>
                        · Al {{ versionDate(props.filters.date||today) }}
                    </p>
                </div>
                <div v-else-if="tab===2" class="flex w-full flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2>Matriz legal y regulatoria</h2>
                        <p class="ds-description" role="status">{{obligations.length===1?'1 obligación':obligations.length+' obligaciones'}} · Consulta al {{legalDate.split('-').reverse().join('/')}}</p>
                    </div>
                    <TButton v-if="legalWrite" :disabled="loading" aria-haspopup="dialog" @click="legalMatrix?.create()">
                        <template #icon><Plus/></template>Agregar obligación
                    </TButton>
                </div>
                <div v-if="tab===3" class="mr-auto">
                    <h2>Madurez por control</h2>
                    <p class="ds-description">{{props.filters.date||today}} · Elige un control para consultar o registrar su evaluación.</p>
                </div>
                <div v-else :class="tab===2?'w-full sm:min-w-56 sm:flex-1':'flex-1 sm:max-w-xs lg:min-w-56'">
                    <TField v-model="search" type="search" :label="tab===2?'Buscar obligación':'Buscar por código o nombre'" :placeholder="tab===2?'Norma, artículo, obligación o empresa':'Buscar control'"><template #icon><Search/></template></TField>
                </div>
                <label v-if="tab===2" class="w-full sm:w-52">Vigencia de la obligación
                    <select v-model="legalValidity" :disabled="loading">
                        <option v-for="(label,value) in validityLabels" :key="value" :value="value">{{label}}</option>
                    </select>
                </label>
                <TButton variant="secondary" aria-controls="control-filters" :aria-expanded="expanded" :disabled="loading" @click="expanded=!expanded">
                    <template #icon><SlidersHorizontal/></template>Filtros{{activeFilters.length?' · '+activeFilters.length:''}}
                </TButton>
                <TButton v-if="manage && (tab===1 || (tab===0 && !matrix.length))" :disabled="loading" @click="registration={mode:'decide'}">
                    <template #icon><Plus/></template>Registrar aplicabilidad
                </TButton>
            </div>
            <div v-if="activeFilters.length || (tab<3 && search)" class="flex flex-wrap items-center gap-3">
                <span class="text-sm font-medium wrap-anywhere text-muted">{{activeFilters.join(' · ')}}</span>
                <TButton size="sm" variant="ghost" :disabled="loading" @click="apply(true)">Limpiar filtros</TButton>
            </div>
            <form id="control-filters" v-show="expanded" class="grid gap-3 rounded-xl border border-line bg-white p-4 sm:grid-cols-2 xl:items-end"
                :class="tab!==2 && sgsiGroup && !filters.company_id ? 'xl:grid-cols-[1fr_1.5fr_1fr_auto]' : 'xl:grid-cols-[1fr_1.3fr_1.5fr_1fr_auto]'" @submit.prevent="apply()">
                <label>País<select v-model="filters.country" @change="filters.company_id=undefined;filters.scope_id=undefined">
                    <option :value="undefined">Todos</option>
                    <option v-for="country in new Set(filterCompanies.map(c=>c.country))" :key="country">{{country}}</option>
                </select></label>
                <label v-if="tab===2 || !sgsiGroup || filters.company_id">Empresa<select v-model="filters.company_id" @change="filters.scope_id=undefined">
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
                <LegalMatrix ref="legalMatrix" v-if="tab===2" :cells="legalCells" :companies="legalDestinations" :defaults="legalDefaults"
                    :today :evidence-options="evidence" :filtered="!!search || !!activeFilters.length || legalValidity!=='all'" :obligations :positions :staffed :manage="legalWrite" @open="selected=$event"/>
                <Maturity v-else-if="tab===3" :maturity :matrix :key="JSON.stringify(props.filters)" @open="selected=$event" @open-group="groupControl=$event"/>
                <p v-else-if="!rows.length" class="empty">
                    <template v-if="search || activeFilters.length">Sin coincidencias. Cambia la búsqueda o limpia los filtros.</template>
                    <template v-else-if="manage">Registra la aplicabilidad de un control para ver su cobertura.
                        <span v-if="!scopes.length">Podrás crear el primer alcance durante el registro.</span>
                    </template>
                    <template v-else>No hay controles disponibles para esta fecha. Prueba otra fecha de consulta.</template>
                </p>
                <ControlStatusTable v-else-if="!tab" :rows :date="legalDate" :missing-companies="missingCompanies" @open="openStatus"/>
                <div v-else class="overflow-x-auto" role="region" aria-label="Decisiones de aplicabilidad consolidadas" tabindex="0">
                    <table class="record-table w-full">
                        <thead><tr>
                            <TSortHeader :order column="control" label="Control" />
                            <TSortHeader :order column="applicability" :label="groupName" />
                            <TSortHeader :order column="implementation" label="Implementación" />
                            <TSortHeader :order column="detail" label="Detalle" />
                        </tr></thead>
                        <tbody><tr v-for="row in order.rows.value" :key="row.id">
                            <td><span class="ds-label">{{row.code}}</span><p class="mt-1 font-semibold">{{row.name}}</p></td>
                            <td :data-label="groupName">{{ applicability(row) }}</td>
                            <td data-label="Implementación"><span v-if="row.coverage!==null">{{row.implemented_count}} de {{row.company_count}} empresas · {{row.coverage}} %</span><span v-else>No aplica</span></td>
                            <td><TButton variant="ghost" :data-group-control="row.id" :aria-label="'Ver detalle de '+row.code+' · '+row.name" aria-haspopup="dialog" @click="groupControl=row.id">Ver detalle <ChevronRight :size="16" aria-hidden="true"/></TButton></td>
                        </tr></tbody>
                    </table>
                </div>
            </fieldset>
        </section>
        <GroupDeclarations v-else-if="frameworkAccess.view && tab===groupTab" :access="frameworkAccess" :companies :declarations :corporate-name="corporateName"/>
        <Catalog v-else :data="props" :benchmark-open="benchmarkOpen" :iso="tab===isoTab"
            @scope="registration={mode:'scope'}" @decide="registration={mode:'decide',editionId:$event}"/>
        <ApplicabilityDialog v-if="registration && (registration.mode==='scope' ? frameworkAccess.scope : manage)" v-bind="registration" :data="props" @close="registration=undefined"/>
        <GroupControlPanel v-if="groupRow && !cell" :row="groupRow" :measures="measures" :group-name="groupName" :companies="groupCompanies" :restore-id="returningEntry" @close="closeGroup" @open="openEntry"/>
        <ControlPanel v-if="cell" :key="cell.id" :cell :data="props" @close="closeEntry"/>
    </div>
</template>
