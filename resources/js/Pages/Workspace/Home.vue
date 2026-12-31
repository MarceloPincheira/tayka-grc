<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link, usePage, useForm, router } from '@inertiajs/vue3'
import { ArrowUpRight, CalendarDays, Inbox, ClipboardCheck, ShieldAlert, ListChecks, CircleAlert, Filter, Network, Target, ChevronRight, ChevronDown } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TStatus from '../../Design/TStatus.vue'
import TProgress from '../../Design/TProgress.vue'
import NoticeList from './Shared/NoticeList.vue'
import Shortcuts from './Shared/Shortcuts.vue'
import PageTitle from './Shared/PageTitle.vue'
import Indicators from './Dashboard/Indicators.vue'
import GapOverview from './Dashboard/GapOverview.vue'
import RiskDistribution from './Dashboard/RiskDistribution.vue'
import { distribution, scopeAtDate, type DashboardScope, type DashboardRisk as Risk, type GapCell } from './Dashboard/overview'
import { formatRisk } from '../../Design/guidedRisk'
import { descriptions } from '../Risk/models'
import { calendarDate, controlLink, type Indicator, type IndicatorMetric, type Company, type Notice } from './types'

type Cell=GapCell & {implemented:boolean;verified:boolean;history:{date:string;level:number|null;implemented:boolean}[]}
type Control={id:number;name:string;code:string;coverage:number|null;verified:boolean;cells:Cell[]}
type Item={id:number;url:string;name:string;date:string;status:string;progress:number|null}
type Due={id:number;action_id:number;name:string;recipient:string;due_on:string;internal:string;overdue:boolean}


const props=defineProps<{
    perspective:string;profiles:Record<string,string>;partial:boolean
    deliveries:{kind:string;title:string;url:string;due_on:string|null}[]
    companies:Company[];inbox:Notice[];filter:Record<string,string>;controls?:Control[];risks?:Risk[];
    today?:string;records?:Record<string,Item[]>;commitments?:Due[];indicators?:Indicator[];indicatorMetrics?:IndicatorMetric[];editable?:number[];scopes?:Record<string,DashboardScope>
}>()
const page = usePage<{ auth: { name:string; nav:string[]; corporateName:string|null } }>()
const auth = computed(() => page.props.auth)
const canOpen = (url: string) => auth.value.nav.includes(url.split(/[?#]/)[0])
const form=useForm({perspective:props.perspective,critical:props.filter.critical??'',company:props.filter.company??'',country:props.filter.country??'',scope:props.filter.scope??'',from:props.filter.from??'',until:props.filter.until??''})
const allowedCompanies=computed(()=>props.companies.filter(c=>!form.country || form.country===c.country))
const scopeOptions=computed(()=>Object.entries(props.scopes??{}).filter(([,s])=>
    scopeAtDate(s, form.until || props.today || '') &&
    (!form.company||s.company===Number(form.company)) && allowedCompanies.value.some(c=>c.id===s.company)
))
const scopeUnavailable = computed(() => form.scope && !scopeOptions.value.some(([id]) => id === String(form.scope)))
const activeScope = computed({
    get: () => scopeUnavailable.value ? '' : form.scope,
    set: (value: string) => { form.scope = value },
})
const filtersOpen = ref(false)
const emptyInbox = ref<HTMLElement>()
const filterSummary = computed(() => [
    props.filter.country,
    props.companies.find(c => c.id === Number(props.filter.company))?.name,
    props.scopes?.[props.filter.scope]?.name,
    props.filter.from && 'Desde ' + calendarDate(props.filter.from),
    props.filter.until && 'Hasta ' + calendarDate(props.filter.until),
    props.filter.critical && 'Umbral ' + props.filter.critical + ' %'
].filter(Boolean).join(' · '))
const active = ref(props.indicators && new URL(page.url, window.location.origin).searchParams.get('view') === 'indicadores' ? 'indicators' : 'overview')
function applyFilters() {
    form.scope = activeScope.value
    form.get(active.value === 'indicators' ? '/?view=indicadores' : '/', {
        preserveState: true,
        onSuccess: () => { filtersOpen.value = false },
        onError: () => { filtersOpen.value = true },
    })
}
function selectCard(key:string) {
    active.value = key
    const url = new URL(page.url, window.location.origin)
    if (key === 'indicators') url.searchParams.set('view','indicadores')
    else url.searchParams.delete('view')
    if (url.pathname + url.search !== page.url) router.replace({url:url.pathname+url.search, preserveState:true, preserveScroll:true})
}
const pending = computed(() => props.controls?.filter(control => control.cells.some(cell => cell.applicable && !cell.verified)) ?? [])
const openIncidents = computed(() => props.records?.incidents.filter(item => item.status !== 'cerrado') ?? [])
const deadlines = computed(() => [
    ...(props.records?.actions ?? []).filter(a => a.progress !== null && a.progress < 100 && a.date)
        .map(a => ({ id: a.id, name: a.name, date: a.date, type: 'Acción' })),
    ...(props.commitments ?? []).map(c => ({ id: c.action_id, name: c.name, date: c.due_on, type: 'Compromiso con ' + c.recipient })),
].sort((a,b) => a.date.localeCompare(b.date)))
const cutoff = computed(() => props.filter.until || props.today || '')
const overdue = computed(() => deadlines.value.filter(row => row.date < cutoff.value).length)
const quantity = (count: number, one: string, many: string) => count + ' ' + (count === 1 ? one : many)
const riskSummary = computed(() => {
    if (props.filter.critical) return quantity(props.risks?.filter(r => r.critical).length ?? 0, 'crítico', 'críticos')
    const { missing, withoutResidual } = distribution(props.risks ?? [], 'residual')
    return missing + ' sin evaluar' + (withoutResidual ? ' · ' + withoutResidual + ' sin residual' : '')
})
const summaries=computed(()=>[
    {key:'controls',name:'Controles',value:props.controls?.length,icon:ClipboardCheck,note:pending.value.length+' por verificar'},
    {key:'risks',name:'Riesgos',value:props.risks?.length,icon:ShieldAlert,note:riskSummary.value},
    {key:'incidents',name:'Incidentes',value:props.records?.incidents.length,icon:CircleAlert,note:openIncidents.value.length+' sin cerrar · '+quantity(props.records?.findings.length ?? 0, 'hallazgo', 'hallazgos')},
    {key:'actions',name:'Acciones',value:props.records?.actions.length,icon:ListChecks,note:quantity(overdue.value, 'plazo vencido', 'plazos vencidos')},
    {key:'indicators',name:'Indicadores',value:props.indicators?.length,icon:Target,note:'KPI, KRI y OKR'}
])
const labels:Record<string,string>={incidents:'Incidentes',findings:'Hallazgos',actions:'Acciones'}
</script>
<template>
    <PageTitle :title="active==='indicators'?'Indicadores':records?'Panel ejecutivo':'Resumen'" :description="active==='indicators'?'Consulta las mediciones y su evolución por empresa.':records?'Estado del SGSI al '+calendarDate(cutoff || null):'Te damos la bienvenida, '+auth.name+'.'">
        <div class="flex flex-wrap items-center gap-3">
            <button v-if="records" type="button" class="flex min-w-0 items-center gap-2 rounded-lg border border-line bg-white px-4 py-2.5 text-left font-semibold text-brand hover:border-brand"
                aria-controls="filtros-panel" :aria-expanded="filtersOpen" @click="filtersOpen = !filtersOpen">
                <Filter :size="17" class="shrink-0"/>
                <span>{{ filtersOpen ? 'Ocultar filtros' : 'Filtros del panel' }}
                    <span class="block text-xs font-normal text-muted wrap-anywhere sm:ml-3 sm:inline sm:text-sm">{{ filterSummary || auth.corporateName || 'Todas las empresas y alcances' }}</span>
                </span>
                <ChevronDown :size="17" class="ml-auto shrink-0" :class="{'rotate-180':filtersOpen}" aria-hidden="true"/>
            </button>
            <Link v-if="active!=='indicators' && canOpen('/mi-trabajo')" href="/mi-trabajo" class="flex items-center gap-2 rounded-lg border border-line bg-white px-4 py-2.5 font-semibold text-brand hover:border-brand">
                <CalendarDays :size="17" aria-hidden="true"/>Mi trabajo
            </Link>
            <Link v-if="active!=='indicators' && canOpen('/bandeja')" href="/bandeja" class="flex items-center gap-2 rounded-lg bg-brand px-4 py-2.5 font-semibold text-on-brand"><Inbox :size="17"/>Ver bandeja</Link>
        </div>
    </PageTitle>
    <Shortcuts v-if="active!=='indicators'"/>
    <section v-if="active!=='indicators'" class="mb-4 flex flex-wrap items-center gap-4 rounded-panel border border-line bg-white p-4">
        <label v-if="Object.keys(profiles).length > 1" class="flex flex-wrap items-center gap-3 font-medium">Perspectiva del panel
            <select class="ds-input" :value="perspective" @change="router.get('/',{...filter,perspective:($event.target as HTMLSelectElement).value})">
                <option v-for="(label,key) in profiles" :key="key" :value="key">{{label}}</option>
            </select>
        </label>
        <p v-if="partial" class="text-muted">Alcance parcial · Los resultados se limitan a tus permisos.</p>
        <div v-if="perspective==='responsable'" class="w-full">
            <h2 class="ds-title">Mis entregas</h2>
            <p v-if="!deliveries.length" class="text-muted">Sin pendientes personales.</p>
            <Link v-for="item in deliveries.slice(0,5)" :key="item.kind+item.url" :href="item.url" class="block py-1 text-brand">{{item.title}} · {{item.due_on??'Sin plazo'}}</Link>
        </div>
        <Link v-else-if="perspective==='auditor' && canOpen('/auditorias')" class="text-brand" href="/auditorias">Revisar auditorías · {{quantity(records?.findings.length ?? 0, 'hallazgo visible', 'hallazgos visibles')}}</Link>
        <button v-else-if="records && perspective==='direccion'" class="text-brand" @click="selectCard('indicators')">Tendencias de {{quantity(indicators?.length ?? 0, 'indicador', 'indicadores')}}</button>
        <button v-else-if="records" class="text-brand" @click="selectCard('controls')">Revisar brechas · {{quantity(pending.length, 'control', 'controles')}} por verificar</button>
        <p v-if="filter.scope || filter.company" class="text-muted">El detalle muestra tu selección. La verificación considera todos los alcances aplicables.</p>
    </section>
    <section v-if="!records" class="grid gap-5">
        <div v-if="auth.nav.includes('/organizacion')" class="ds-panel">
            <Network class="mb-4 text-brand"/>
            <h2 class="ds-title">Organización y accesos</h2>
            <p class="ds-description">Registra las empresas y las personas antes de asignar cuentas y responsabilidades.</p>
            <Link href="/organizacion" class="mt-5 inline-flex items-center gap-2 font-semibold text-brand">Abrir organización <ArrowUpRight :size="16"/></Link>
        </div>
        <div class="ds-panel">
            <h2 class="ds-title">Avisos sin leer</h2>
            <p v-if="!inbox.length" ref="emptyInbox" tabindex="-1" class="ds-description">No tienes avisos sin leer. Consulta tus pendientes en Mi trabajo.</p>
            <NoticeList :messages="inbox" class="mt-3" @empty="emptyInbox?.focus()" />
        </div>
    </section>
    <div v-else class="grid min-w-0 gap-5">
        <form id="filtros-panel" @submit.prevent="applyFilters"
            class="ds-panel grid-cols-1 items-end gap-3 md:grid-cols-3 2xl:grid-cols-4" :class="filtersOpen ? 'grid' : 'hidden'">
            <label class="ds-label grid min-w-0 gap-2">País<select class="ds-input" v-model="form.country" @change="form.company='';form.scope=''"><option value="">Todos</option><option v-for="c in new Set(companies.map(c=>c.country))" :key="c">{{ c }}</option></select></label>
            <label v-if="!auth.corporateName || form.company" class="ds-label grid min-w-0 grow gap-2">Empresa<select class="ds-input min-w-0" v-model="form.company" @change="form.scope=''"><option value="">Todas las empresas</option><option v-for="c in allowedCompanies" :key="c.id" :value="c.id">{{ c.name }}</option></select></label>
            <label class="ds-label grid min-w-0 grow gap-2">Alcance<select class="ds-input min-w-0" v-model="activeScope"><option value="">Todos</option><option v-for="[id,scope] in scopeOptions" :key="id" :value="id">{{ scope.name }}</option></select></label>
            <label class="ds-label grid min-w-0 gap-2">Desde<input type="date" v-model="form.from" class="ds-input"/></label>
            <label class="ds-label grid min-w-0 gap-2">Hasta<input type="date" :min="form.from" v-model="form.until" class="ds-input"/></label>
            <label class="ds-label grid min-w-0 gap-2">Umbral crítico residual (%)<input type="number" v-model="form.critical" min="1" max="100" placeholder="Sin definir" class="ds-input"/></label>
            <p v-if="scopeUnavailable" role="status" class="col-span-full text-sm text-muted">El alcance elegido no está disponible en la fecha de corte. Se consultarán todos los alcances permitidos.</p>
            <div class="flex gap-3 items-center md:col-span-3 2xl:col-span-2 2xl:justify-end"><TButton type="submit" :loading="form.processing"><template #icon><Filter/></template>Aplicar</TButton><Link :href="active==='indicators'?'/?view=indicadores':'/'" class="px-2 py-2.5 font-medium text-brand">Limpiar</Link></div>
        </form>
        <p v-if="filter.until && filter.until !== today && active !== 'indicators'" class="text-sm text-muted">
            Los vencimientos se comparan con el {{ calendarDate(cutoff) }}. Se muestran el avance actual de las acciones y el estado actual de los incidentes y hallazgos.
        </p>
        <div v-if="active!=='indicators'" class="grid grid-cols-2 gap-3 md:grid-cols-5">
            <button v-for="card in summaries" :key="card.key" class="min-w-0 rounded-panel border border-line bg-white p-4 text-left hover:border-brand aria-pressed:border-brand aria-pressed:ring-1 aria-pressed:ring-brand max-md:last:col-span-2 max-md:last:grid max-md:last:grid-cols-[1fr_auto] max-md:last:items-center max-md:last:gap-x-4"
                :aria-pressed="active===card.key" @click="selectCard(active===card.key?'overview':card.key)">
                <span class="flex items-center justify-between gap-1 text-[13px] font-medium text-muted">{{ card.name }} <component :is="card.icon" :size="18" class="text-brand"/></span>
                <span class="my-1.5 block font-display text-3xl font-extrabold tabular-nums" :class="{'max-md:row-span-2 max-md:my-0':card.key==='indicators'}">{{ card.value }}</span>
                <span class="text-xs text-muted">{{ card.note }}</span>
            </button>
        </div>
        <button v-if="active!=='overview'" type="button" class="inline-flex items-center gap-1 justify-self-start font-semibold text-brand hover:underline" @click="selectCard('overview')">
            <ChevronRight class="rotate-180" :size="16" aria-hidden="true"/>Volver al resumen
        </button>
        <div v-if="active==='overview'" class="grid min-w-0 gap-5 lg:grid-cols-2">
            <RiskDistribution :risks="risks??[]" :company="filter.company || scopes?.[filter.scope]?.company"
                :filtered="!!(filter.country || filter.scope || filter.from || filter.until || filter.critical)"/>
            <GapOverview :controls="controls??[]" :filter="filter"/>
            <section class="ds-panel lg:col-span-2" aria-labelledby="follow-up">
                <h2 id="follow-up" class="ds-title">Requieren atención</h2>
                <div class="mt-4 grid gap-6 lg:grid-cols-2">
                    <div>
                        <button class="inline-flex items-center gap-1 font-semibold text-brand hover:underline" @click="active='actions'">
                            Acciones y compromisos pendientes ({{ deadlines.length }}) <ChevronRight :size="16"/>
                        </button>
                        <p v-if="!deadlines.length" class="ds-description">Sin plazos pendientes.</p>
                        <component :is="canOpen('/acciones') ? Link : 'div'" v-for="(due, index) in deadlines.slice(0,3)" :key="index" :href="canOpen('/acciones') ? '/acciones?id='+due.id : undefined" class="mt-2 flex items-center justify-between gap-3 border-t border-line pt-2 [a&]:hover:underline">
                            <span class="wrap-anywhere">{{ due.name }}<span class="block text-xs text-muted">{{ due.type }}</span></span>
                            <TStatus v-if="due.date < cutoff" tone="danger">Venció el {{ calendarDate(due.date) }}</TStatus>
                            <span v-else class="text-sm tabular-nums">{{ calendarDate(due.date) }}</span>
                        </component>
                    </div>
                    <div>
                        <button class="inline-flex items-center gap-1 font-semibold text-brand hover:underline" @click="active='controls'">
                            Controles por verificar ({{ pending.length }}) <ChevronRight :size="16"/>
                        </button>
                        <p v-if="!pending.length" class="ds-description">Sin verificaciones pendientes.</p>
                        <component :is="canOpen('/controles') ? Link : 'div'" v-for="c in pending.slice(0,3)" :key="c.id" :href="canOpen('/controles') ? controlLink(c.id, filter) : undefined" class="mt-2 block border-t border-line pt-2 wrap-anywhere [a&]:hover:underline">
                            {{ c.code }} · {{ c.name }}
                            <span class="block text-xs text-muted">{{ c.cells.filter(cell=>cell.applicable && !cell.verified).map(cell=>cell.company+' · '+cell.service).join(' / ') }}</span>
                        </component>
                    </div>
                </div>
            </section>
        </div>
        <section v-else-if="active==='controls'" class="ds-panel">
            <h2 class="ds-title">{{ auth.corporateName ? 'Cobertura del grupo' : 'Cobertura de controles' }}</h2>
            <p class="ds-description mb-4">Los filtros delimitan el detalle. El porcentaje considera todas las empresas aplicables.</p>
            <p v-if="!controls?.length" class="text-muted">No hay controles en el alcance seleccionado.</p>
            <details v-for="control in controls" :key="control.id" class="group border-t border-line">
                <summary class="grid items-center gap-3 py-4 hover:bg-soft md:grid-cols-[2fr_1fr_140px]">
                    <span class="flex items-center gap-2 font-semibold wrap-anywhere"><ChevronRight :size="16" class="shrink-0 text-brand group-open:rotate-90" aria-hidden="true"/>{{ control.code }} · {{ control.name }}</span>
                    <TProgress v-if="control.coverage!==null" :value="control.coverage" :label="'Implementación de '+control.name"/>
                    <span v-else class="text-muted">Sin alcance aplicable</span>
                    <TStatus class="justify-self-start" :tone="control.coverage===null?'neutral':control.verified?'success':'warning'">{{ control.coverage===null?'No aplica':control.verified?'Verificado':'Pendiente' }}</TStatus>
                </summary>
                <p class="mb-2 text-sm text-muted">Consulta el estado de cada alcance y despliega su historial cuando lo necesites.</p>
                <details v-for="(cell,i) in control.cells" :key="i" class="mb-2 rounded-lg bg-soft p-3">
                    <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-2">
                        <span class="font-semibold">{{ cell.company }} · {{ cell.service }}</span>
                        <span class="text-sm text-muted">{{ !cell.applicable?'No aplica':(cell.implemented?'Implementado':'En proceso')+' · '+(cell.verified?'Verificado':'Verificación pendiente') }}</span>
                    </summary>
                    <ul class="mt-2 space-y-1 text-xs text-muted"><li v-for="(h,j) in cell.history" :key="j">{{ calendarDate(h.date) }} · {{ h.implemented?'Implementado':'En proceso' }} · Madurez {{ h.level??'sin evaluar' }}</li></ul>
                </details>
                <Link v-if="canOpen('/controles')" class="mb-4 block font-medium text-brand" :href="controlLink(control.id, filter)">Consultar control ↗</Link>
            </details>
        </section>
        <section v-else-if="active==='risks'" class="ds-panel">
            <h2 class="ds-title">Última evaluación residual</h2>
            <p v-if="canOpen('/riesgos')" class="ds-description">Abre cada riesgo para consultar sus decisiones y acciones vinculadas.</p>
            <p class="mt-2 text-xs text-muted">{{ filter.critical?'Crítico a partir del '+filter.critical+' % del puntaje máximo de cada escala.':'Define un umbral en los filtros para identificar riesgos críticos según su escala.' }}</p>
            <p v-if="!risks?.length" class="pt-5 text-muted">Sin riesgos en este alcance.</p>
            <component :is="canOpen('/riesgos') ? Link : 'div'" v-for="r in risks" :key="r.id" :href="canOpen('/riesgos') ? '/riesgos?id='+r.id : undefined" class="mt-3 flex flex-wrap items-center gap-3 border-t border-line py-3">
                <strong class="min-w-0 wrap-anywhere grow" :class="{ 'text-brand': canOpen('/riesgos') }">{{ r.name }}<span v-if="canOpen('/riesgos')"> ↗</span></strong>
                <TStatus v-if="r.critical" tone="danger">Crítico</TStatus>
                <TStatus v-if="r.pending" tone="warning">Verificación pendiente</TStatus>
                <span>{{ calendarDate(r.date) }}</span>
                <strong>{{ r.score===null?(r.inherent?'Sin residual':'Sin evaluar'):formatRisk(r.score)+' / '+r.maximum }}</strong>
            </component>
        </section>
        <Indicators v-else-if="active==='indicators'" :companies="companies" :editable="editable??[]" :indicators="indicators??[]" :metrics="indicatorMetrics??[]" :today="today" :from="filter.from" :until="filter.until"/>
        <template v-else>
            <section v-for="key in active==='incidents'?['incidents','findings']:['actions']" :key="key" class="ds-panel">
                <h2 class="ds-title">{{ labels[key] }}</h2>
                <p v-if="!records[key]?.length" class="ds-description">Sin registros para este período.</p>
                <component :is="canOpen(row.url) ? Link : 'div'" v-for="row in records[key]" :key="row.url" :href="canOpen(row.url) ? row.url : undefined" class="mt-3 flex flex-wrap items-center gap-4 border-t border-line py-3">
                    <strong class="min-w-0 wrap-anywhere grow" :class="{ 'text-brand': canOpen(row.url) }">{{ row.name }}<span v-if="canOpen(row.url)"> ↗</span></strong><span>{{ calendarDate(row.date) }}</span>
                    <TProgress class="min-w-40" v-if="row.progress!==null" :value="row.progress" :label="row.name"/><span v-else>{{ descriptions[row.status] ?? 'Sin estado' }}</span>
                </component>
            </section>
            <section v-if="active==='actions'" class="ds-panel">
                <h2 class="ds-title">Compromisos externos</h2>
                <p v-if="!commitments?.length" class="ds-description">Sin compromisos pendientes.</p>
                <component :is="canOpen('/acciones') ? Link : 'div'" v-for="c in commitments" :key="c.id" :href="canOpen('/acciones') ? '/acciones?id='+c.action_id : undefined" class="mt-3 flex flex-wrap items-center gap-4 border-t border-line py-3">
                    <strong class="min-w-0 wrap-anywhere grow">{{ c.name }} · {{ c.recipient }}</strong><span>Interno {{ calendarDate(c.internal) }}</span>
                    <TStatus :tone="c.overdue?'danger':'info'">Externo {{ calendarDate(c.due_on) }}</TStatus>
                </component>
            </section>
        </template>
    </div>
</template>
