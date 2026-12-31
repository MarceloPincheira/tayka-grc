<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import RecordSummary from '../../Design/RecordSummary.vue'
import TButton from '../../Design/TButton.vue'
import TStatus from '../../Design/TStatus.vue'
import TField from '../../Design/TField.vue'
import TSortHeader from '../../Design/TSortHeader.vue'
import { useTableSort } from '../../Design/tableSort'
import { ArrowLeft, ClipboardCheck, KeyRound, ListFilter, Plus, UsersRound } from 'lucide-vue-next'
import ContextPanel from '../Workspace/Operations/ContextPanel.vue'
import IdentityDialog from './Shared/IdentityDialog.vue'
import SelectEntry from './Shared/SelectEntry.vue'
import { dateTime, grantStatus, interval, nameOf, roles as roleNames, type Account, type Entry } from './Organization/organization'

import Catalog from './Access/Catalog.vue'
import Permissions from './Access/Permissions.vue'
import Request from './Access/Request.vue'
import Sources from './Access/Sources.vue'
import { companyScope, type Audit, type Grant, type Operations, type Profile, type RequestContext, type Source } from './Access/access'

const props = defineProps<{
    admin: boolean, approver: boolean, bootstrap: boolean, actorId: number,
    users: Account[], companies: Entry[], requests: Grant[], roles: string[],
    profiles: Profile[], operations: Operations, myAccess: Source[], audits: Audit[],
}>()
const operationalPage = usePage<{ auth: { roles: string[] } }>()
const operationalQuery = computed(() => new URLSearchParams(operationalPage.url.split('?')[1] ?? ''))
const campaign = computed(() => Number(operationalQuery.value.get('campana')) || 0)
const names: Record<string, string> = {
    ...roleNames, inventory: 'Inventario', dashboard: 'Indicadores', diligence: 'Debida diligencia', exchange: 'Intercambio Excel',
    communication: 'Comunicaciones', audit_events: 'Bitácora', control: 'Controles', document: 'Documentos', evidence: 'Evidencias',
    risks: 'Riesgos', actions: 'Acciones', incidents: 'Incidentes', audits: 'Auditorías',
    continuity: 'Continuidad', training: 'Capacitación', changes: 'Cambios', privacy: 'Privacidad',
    privacy_cases: 'Expedientes de privacidad por tratamiento',
    grant: 'Asignar rol', remove: 'Retirar rol', manage: 'Administrar', view: 'Consultar', upload: 'Cargar',
    approve: 'Aprobar', create: 'Crear', update: 'Actualizar', extend: 'Prorrogar',
    granted: 'Concedida', pending: 'Pendiente de aprobación', committee: 'En comité', verification: 'Pendiente de verificación',
    rejected: 'Rechazada', revoked: 'Revocada', expired: 'Vencida', scheduled: 'Programada', removed: 'Rol retirado',
    aprobar: 'Aprobar', rechazar: 'Rechazar', verificar: 'Verificar concesión', revocar: 'Revocar',
    assets: 'Activo', services: 'Servicio', processes: 'Proceso', integrations: 'Integración', contracts: 'Contrato',
    review: 'Requiere nueva solicitud', withdrawal: 'Retiro de acceso',
    ambiguous: 'Sin acceso · falta identificar el registro',
}
const candidates = computed(() => props.users.filter(user => user.active && !user.roles.includes('arranque') && (props.approver || props.actorId !== user.id)))
const officer = computed(() => props.admin && !props.bootstrap && operationalPage.props.auth.roles.includes('oficial'))
const reviews = computed(() => officer.value ? props.users.filter(user => user.review_due_since && user.active) : [])
const page = usePage()
const params = new URL(page.url, 'https://tayka.local').searchParams
const title = computed(() => props.admin ? 'Accesos' : 'Mis accesos')
const filter = ref(props.admin ? props.users.find(u => u.id === Number(params.get('cuenta')))?.id ?? null : null)
const origin = params.get('desde') === 'ficha' ? filter.value : null
const account = computed(() => props.users.find(user => user.id === (props.admin ? filter.value : props.actorId)))
const pendingReview = computed(() => reviews.value.find(user => user.id === filter.value))
const facts = computed(() => [
    { label: 'Cuenta', value: account.value?.name ?? '' },
    { label: 'Roles de la cuenta', value: account.value?.roles.map(role => roleNames[role] ?? role).join(' · ') || 'Sin roles organizacionales' },
    ...(pendingReview.value ? [{ label: 'Revisión pendiente desde', value: dateTime(pendingReview.value.review_due_since) + ' UTC' }] : []),
])
const section = ref(officer.value && params.get('seccion') === 'perfiles' ? 'perfiles'
    : params.get('tab') === 'revisiones' && reviews.value.length ? 'revisiones'
    : !props.admin || params.get('seccion') === 'mis-accesos' ? 'mis-accesos' : 'solicitudes')
const own = computed(() => section.value === 'mis-accesos')
const requestsForSection = computed(() => props.requests.filter(item => !own.value || item.user_id === props.actorId))
const tabs = computed(() => [
    { key: 'solicitudes', label: 'Solicitudes', icon: ListFilter },
    { key: 'perfiles', label: 'Perfiles', icon: UsersRound },
    { key: 'mis-accesos', label: 'Mis accesos', icon: KeyRound },
    ...(reviews.value.length ? [{ key: 'revisiones', label: 'Revisiones', icon: ClipboardCheck }] : []),
])
const status = (item: Grant) => grantStatus(item)
const states = computed(() => [...new Set(requestsForSection.value.map(status))])
const state = ref('')
const visible = computed(() => requestsForSection.value.filter(item => (own.value || !filter.value || item.user_id === filter.value)
    && (!state.value || status(item) === state.value)))
const order = useTableSort(() => visible.value, {
    account: item => [nameOf(props.users, item.user_id), item.id],
    permission: item => [description(item), item.starts_at, item.ends_at],
    state: item => [names[status(item)], ...available(item).map(action => names[action])],
})
watch(section, () => { state.value = '' })
watch([section, filter], () => {
    const query = new URLSearchParams()
    if (section.value === 'revisiones') query.set('tab', 'revisiones')
    else if (section.value !== 'solicitudes') query.set('seccion', section.value)
    if (filter.value) query.set('cuenta', String(filter.value))
    if (origin && filter.value === origin) query.set('desde', 'ficha')
    const url = '/accesos' + (query.size ? '?' + query : '')
    if (url !== page.url) router.replace({ url, preserveScroll: true, preserveState: true })
})
const requesting = ref<RequestContext>()
const decision = useForm({ reason: '' })
const review = ref<Account>()
const selected = ref<{ item: Grant, action: string }>()
function showRequests(id: number | null) {
    section.value = 'solicitudes'
    filter.value = id
    state.value = ''
}
function commit() {
    const target = selected.value
    const url = target ? '/accesos/' + target.item.id + '/' + target.action : '/organizacion/cuentas/' + review.value?.id + '/revisar'
    decision.post(url, { preserveScroll: true, onSuccess() {
        if (section.value === 'revisiones' && !reviews.value.length) section.value = 'solicitudes'
        if (!visible.value.length) state.value = ''
        selected.value = undefined
        review.value = undefined
        decision.reset()
    } })
}
function description(item: Grant) {
    return [item.label || [names[item.action], names[item.resource]].join(' · '),
        item.inventory_type && names[item.inventory_type], item.scope_type && (props.operations[item.scope_type + '.view']?.resource ?? item.scope_type),
        item.resource_id && '#' + item.resource_id, companyScope(props.companies, item.company_id)].filter(Boolean).join(' · ')
}
function available(item: Grant) {
    const target = props.users.find(user => user.id === item.user_id)
    if (!props.approver || !target?.active) return []
    if (officer.value && item.profile_version_id && ['granted','scheduled'].includes(status(item))) return ['revocar']
    if (officer.value && target.roles.includes('oficial') && ['granted','scheduled'].includes(status(item))
        && !props.roles.includes(item.resource)) return ['revocar']
    if (item.user_id === props.actorId) return []
    if (props.bootstrap && (item.requested_by !== props.actorId || item.action !== 'grant')) return []
    if (!props.bootstrap && (item.resource === 'oficial' || props.users.find(u => u.id === item.user_id)?.roles.includes('oficial'))
        && !(item.committee_id && item.status === 'verification')) return []
    switch (status(item)) {
        case 'pending': return ['aprobar','rechazar']
        case 'verification': return ['verificar','rechazar']
        case 'ambiguous': return item.status === 'granted' ? ['revocar'] : ['rechazar']
        case 'granted': case 'scheduled': return props.roles.includes(item.resource) ? [] : ['revocar']
        default: return []
    }
}
</script>

<template>
    <Head :title />
    <header class="mb-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <Link v-if="origin && filter === origin" :href="'/organizacion?tab=personas&cuenta=' + origin"
               class="mb-2 inline-flex items-center gap-1.5 text-sm font-semibold text-brand">
                <ArrowLeft :size="16" aria-hidden="true" />Volver a la ficha
            </Link>
            <h1 class="text-[32px] leading-10 font-extrabold">{{ title }}</h1>
            <p class="ds-description">{{ admin ? 'Asignar un cargo no concede permisos. Revisa la cuenta, el alcance y la vigencia de cada solicitud.' : 'Consulta tus roles, permisos y fechas de vigencia.' }}</p>
        </div>
        <TButton v-if="admin && section === 'solicitudes' && candidates.length" aria-haspopup="dialog" @click="requesting = {}">
            <template #icon><Plus /></template>Solicitar acceso
        </TButton>
        <Link v-else-if="admin && !candidates.length" href="/organizacion" class="font-semibold text-brand">Crear una cuenta en Organización</Link>
    </header>
    <nav v-if="officer" aria-label="Accesos" class="mb-5 flex flex-wrap gap-x-5 border-b border-line">
        <button v-for="tab in tabs" :key="tab.key" class="flex items-center gap-1.5 border-b-2 py-3 font-semibold"
            :class="section === tab.key ? 'border-brand text-brand' : 'border-transparent text-muted'"
            :aria-current="section === tab.key ? 'page' : undefined" @click="section = tab.key">
            <component :is="tab.icon" :size="16" aria-hidden="true" />{{ tab.label }}
            <span v-if="tab.key === 'revisiones'" class="rounded-full bg-warning-soft px-2 text-xs tabular-nums text-warning">{{ reviews.length }}</span>
        </button>
    </nav>
    <ContextPanel v-if="officer && section === 'solicitudes'" :key="campaign"
        kind="campanas" :id="campaign" label="Campañas de revisión de accesos" class="mb-5"
        :auto="campaign > 0 || operationalQuery.get('panel') === 'campanas'" />
    <Sources v-if="own" :sources="myAccess" :operations :companies />
    <Catalog v-if="officer && section === 'perfiles'" :profiles :operations :users :requests
        @assign="requesting = { profile: $event }" @account="showRequests" />
    <section v-else-if="section === 'revisiones' && reviews.length" class="ds-panel wrap-anywhere">
        <h2 class="ds-title">Revisiones por cambio de organización</h2>
        <p class="ds-description mb-4">Comprueba si la cuenta aún necesita sus permisos tras el cambio de empresa o de cargo.</p>
        <article v-for="user in reviews" :key="user.id" class="flex flex-wrap items-center justify-between gap-3 border-t border-line py-4">
            <div>
                <h3 class="font-semibold">{{ user.name }}</h3>
                <p class="text-xs text-muted">Pendiente desde {{ dateTime(user.review_due_since) }} UTC</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <TButton variant="ghost" size="sm" @click="showRequests(user.id)">Ver solicitudes</TButton>
                <TButton v-if="approver && !bootstrap" variant="secondary" size="sm" aria-haspopup="dialog" @click="review = user">Registrar revisión</TButton>
            </div>
        </article>
    </section>
    <section v-else class="ds-panel wrap-anywhere">
        <RecordSummary v-if="account && (!own || !admin)" :facts class="mb-5">
            <template #status>
                <TStatus :tone="account.active ? 'success' : 'neutral'">{{ account.active ? 'Cuenta activa' : 'Cuenta inactiva' }}</TStatus>
                <TStatus v-if="pendingReview" tone="warning">Revisar permisos por cambio de empresa o cargo</TStatus>
            </template>
            <TButton v-if="pendingReview && approver && !bootstrap" size="sm" aria-haspopup="dialog" @click="review = pendingReview">Registrar revisión</TButton>
        </RecordSummary>
        <header class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h2 class="ds-title">Solicitudes · {{ visible.length }}</h2>
            <TButton v-if="(!own && filter) || state" variant="ghost" size="sm" @click="state = ''; if (!own) filter = null">Limpiar filtros</TButton>
        </header>
        <div v-if="requestsForSection.length || (!own && filter)" class="mb-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <SelectEntry v-if="admin && !own" v-model="filter" label="Filtrar por cuenta" :options="users" empty="Todas" />
            <label v-if="states.length" class="grid min-w-0 gap-1.5 font-medium">Estado
                <select v-model="state" class="ds-input min-w-0 font-normal">
                    <option value="">Todos</option>
                    <option v-for="key in states" :key="key" :value="key">{{ names[key] }}</option>
                </select>
            </label>
        </div>
        <p v-if="!visible.length" role="status" class="rounded-xl bg-soft p-4 text-muted">
            {{ (!own && filter) || state ? 'No hay solicitudes para estos filtros.' : 'Aún no hay solicitudes registradas.' }}
        </p>
        <div v-if="visible.length" class="flex flex-wrap gap-x-4 gap-y-1 rounded-lg bg-soft px-3 py-2 text-xs font-semibold text-muted lg:grid lg:grid-cols-[1fr_1.5fr_12rem]">
            <TSortHeader as="div" :order column="account" label="Cuenta y solicitud" />
            <TSortHeader as="div" :order column="permission" label="Permiso y vigencia" />
            <TSortHeader as="div" :order column="state" label="Estado y acciones" class="lg:justify-self-end" />
        </div>
        <article v-for="item in order.rows.value" :key="item.id" class="grid grid-cols-1 gap-3 border-t border-line py-4 wrap-anywhere lg:grid-cols-[1fr_1.5fr_12rem] lg:gap-4 lg:px-3">
            <div class="grid content-start gap-1">
                <h3 class="font-bold">{{ nameOf(users, item.user_id) }}</h3>
                <p class="text-xs text-muted">Solicitud #{{ item.id }}</p>
                <p v-if="item.requested_by && admin" class="text-xs text-muted">Solicitante · {{ nameOf(users, item.requested_by) }}</p>
                <p v-if="item.supersedes_id" class="text-xs text-muted">Reemplaza la solicitud #{{ item.supersedes_id }}</p>
                <p v-if="item.committee_id" class="text-xs text-muted">Asunto del comité #{{ item.committee_id }}</p>
                <p v-else-if="item.decided_by && admin" class="text-xs text-muted">Decisión de {{ nameOf(users, item.decided_by) }}</p>
            </div>
            <div class="grid content-start gap-1">
                <p>{{ description(item) }}</p>
                <Permissions :operations :permissions="item.permissions" label="Permisos de la solicitud" />
                <p v-if="status(item) === 'ambiguous'" class="text-warning">Solicita una nueva aprobación indicando empresa, tipo y número de registro.</p>
                <p class="text-xs text-muted">{{ interval(item) }}</p>
                <details v-if="item.reason.length > 110" class="text-sm">
                    <summary class="font-semibold text-brand">Ver motivo</summary>
                    <p class="text-muted">{{ item.reason }}</p>
                </details>
                <p v-else class="text-muted">{{ item.reason }}</p>
                <a v-if="item.slack_url" :href="item.slack_url" target="_blank" rel="noopener noreferrer" class="font-medium text-brand">Ver aprobación en Slack</a>
            </div>
            <div class="grid content-start justify-items-start gap-2 lg:justify-items-end">
                <TStatus :tone="status(item) === 'granted' ? 'success' : ['verification','pending','ambiguous'].includes(status(item)) ? 'warning' : 'neutral'">{{ names[status(item)] }}</TStatus>
                <TButton v-if="officer && item.profile_version_id && ['granted','scheduled'].includes(status(item))"
                    size="sm" variant="secondary" aria-haspopup="dialog" @click="requesting = { previous: item }">Reemplazar</TButton>
                <div v-if="available(item).length" class="flex flex-wrap gap-2 lg:justify-end">
                    <TButton v-for="action in available(item)" :key="action" size="sm" :variant="['rechazar','revocar'].includes(action) ? 'secondary' : 'primary'"
                        aria-haspopup="dialog" @click="selected = { item, action }">{{ names[action] }}</TButton>
                </div>
            </div>
        </article>
    </section>
    <Request v-if="admin && requesting" :context="requesting" :operations :profiles :audits :companies :candidates :roles :bootstrap
        :account="candidates.some(c => c.id === filter) ? filter : null" @close="requesting = undefined"
        @saved="requesting = undefined; showRequests($event)" />
    <IdentityDialog v-if="review" :title="'Registrar revisión de ' + review.name" submit="Confirmar revisión"
        :busy="decision.processing" :errors="decision.errors" @close="review = undefined; decision.resetAndClearErrors()" @save="commit">
        <TField v-model="decision.reason" label="Conclusión de la revisión" required minlength="5" maxlength="1000" />
    </IdentityDialog>
    <IdentityDialog v-if="selected" :title="names[selected.action] + ' · Solicitud #' + selected.item.id" submit="Confirmar decisión"
        :danger="['rechazar', 'revocar'].includes(selected.action)" :busy="decision.processing" :errors="decision.errors"
        @close="selected = undefined; decision.resetAndClearErrors()" @save="commit">
        <strong>{{ nameOf(users, selected.item.user_id) }}</strong>
        <p>{{ description(selected.item) }}</p>
        <p class="text-muted">{{ interval(selected.item) }}</p>
        <Permissions :operations :permissions="selected.item.permissions" label="Permisos" />
        <p v-if="selected.action === 'revocar' && users.find(user => user.id === selected?.item.user_id)?.roles.includes('oficial')"
           class="text-warning">El comité deberá decidir sobre este retiro.</p>
        <p class="rounded-lg bg-soft p-3">{{ selected.item.reason }}</p>
        <p v-if="selected.action === 'aprobar' && selected.item.slack_url" class="text-warning">La concesión quedará pendiente de verificación.</p>
        <TField v-model="decision.reason" label="Fundamento de la decisión" :required="['verificar', 'revocar'].includes(selected.action)" minlength="5" maxlength="1000" />
    </IdentityDialog>
</template>
