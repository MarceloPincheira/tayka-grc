<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import RecordSummary from '../../Design/RecordSummary.vue'
import TButton from '../../Design/TButton.vue'
import TStatus from '../../Design/TStatus.vue'
import TField from '../../Design/TField.vue'
import TSortHeader from '../../Design/TSortHeader.vue'
import { useTableSort } from '../../Design/tableSort'
import { ArrowLeft, ClipboardCheck, ListFilter, Plus } from 'lucide-vue-next'
import ContextPanel from '../Workspace/Operations/ContextPanel.vue'
import IdentityDialog from './Shared/IdentityDialog.vue'
import SelectEntry from './Shared/SelectEntry.vue'
import { dateTime, grantStatus, interval, nameOf, roles as roleNames, type Account, type Entry, type Period } from './Organization/organization'

type Grant = Period & {
    status: string, action: string, resource: string, resource_id: number | null, company_id: number | null,
    user_id: number, requested_by?: number, decided_by?: number | null, committee_id: number | null, inventory_type: string | null,
    reason: string, slack_url: string | null,
}
const props = defineProps<{
    admin: boolean, approver: boolean, bootstrap: boolean, actorId: number,
    users: Account[], companies: Entry[], requests: Grant[], resources: string[], roles: string[], actions: Record<string, string[]>,
    companyOnly: string[], inventoryTypes: string[],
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
    ambiguous: 'Sin acceso · falta identificar el registro',
}
const form = useForm({
    user_id: null as number | null, resource: 'oficial', action: 'grant', reason: '', company_id: null as number | null,
    inventory_type: '', resource_id: '', starts_at: '', ends_at: '', slack_url: '',
})
const isRole = computed(() => props.roles.includes(form.resource))
const actions = computed(() => isRole.value ? (props.bootstrap ? ['grant'] : ['grant', 'remove']) : props.actions[form.resource])
const inventory = computed(() => form.resource === 'inventory')
const canScope = computed(() => !props.companyOnly.includes(form.resource) && form.action !== 'create' && (!inventory.value || form.action === 'view'))
watch(() => form.resource, () => { form.reset('company_id','resource_id','inventory_type','starts_at','ends_at','slack_url'); form.action = actions.value[0] })
watch(() => form.action, () => form.reset('resource_id', 'inventory_type'))
watch(() => form.inventory_type, () => form.reset('resource_id'))
watch(() => form.company_id, () => form.reset('resource_id'))
const candidates = computed(() => props.users.filter(user => user.active && !user.roles.includes('arranque') && (props.approver || props.actorId !== user.id)))
const reviews = computed(() => props.users.filter(user => user.review_due_since && user.active))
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
const reviewing = ref(params.get('tab') === 'revisiones' && !!reviews.value.length)
const status = (item: Grant) => grantStatus(item)
const states = computed(() => [...new Set(props.requests.map(status))])
const state = ref('')
const visible = computed(() => props.requests.filter(item => (!filter.value || item.user_id === filter.value)
    && (!state.value || status(item) === state.value)))
const order = useTableSort(() => visible.value, {
    account: item => [nameOf(props.users, item.user_id), item.id],
    permission: item => [description(item), item.starts_at, item.ends_at],
    state: item => [names[status(item)], ...available(item).map(action => names[action])],
})
watch([reviewing, filter], () => {
    const query = new URLSearchParams()
    if (reviewing.value) query.set('tab', 'revisiones')
    if (filter.value) query.set('cuenta', String(filter.value))
    if (origin && filter.value === origin) query.set('desde', 'ficha')
    const url = '/accesos' + (query.size ? '?' + query : '')
    if (url !== page.url) router.replace({ url, preserveScroll: true, preserveState: true })
})
const requesting = ref(false)
const decision = useForm({ reason: '' })
const review = ref<Account>()
const selected = ref<{ item: Grant, action: string }>()
function showRequests(id: number | null) {
    reviewing.value = false
    filter.value = id
    state.value = ''
}
function request() {
    const account = form.user_id
    form.post('/accesos', { preserveScroll: true, onSuccess() {
        requesting.value = false
        showRequests(account)
        form.reset()
    } })
}
function commit() {
    const target = selected.value
    const url = target ? '/accesos/' + target.item.id + '/' + target.action : '/organizacion/cuentas/' + review.value?.id + '/revisar'
    decision.post(url, { preserveScroll: true, onSuccess() {
        if (!reviews.value.length) reviewing.value = false
        if (!visible.value.length) state.value = ''
        selected.value = undefined
        review.value = undefined
        decision.reset()
    } })
}
function description(item: Grant) {
    return [names[item.action], names[item.resource], item.inventory_type && names[item.inventory_type],
        item.resource_id && '#' + item.resource_id, item.company_id ? nameOf(props.companies, item.company_id) : 'Todo el grupo'].filter(Boolean).join(' · ')
}
function available(item: Grant) {
    if (!props.approver || item.user_id === props.actorId || !props.users.find(user => user.id === item.user_id)?.active) return []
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
        <TButton v-if="admin && candidates.length" aria-haspopup="dialog"
            @click="form.user_id = candidates.some(c => c.id === filter) ? filter : null; requesting = true">
            <template #icon><Plus /></template>Solicitar acceso
        </TButton>
        <Link v-else-if="admin" href="/organizacion" class="font-semibold text-brand">Crear una cuenta en Organización</Link>
    </header>
    <ContextPanel v-if="operationalPage.props.auth.roles.some(role => role === 'oficial' || role === 'comite')" :key="campaign"
        kind="campanas" :id="campaign" label="Campañas de revisión de accesos" class="mb-5"
        :auto="campaign > 0 || operationalQuery.get('panel') === 'campanas'" />
    <nav v-if="reviews.length" aria-label="Accesos" class="mb-5 flex flex-wrap gap-x-5 border-b border-line">
        <button class="flex items-center gap-1.5 border-b-2 py-3 font-semibold" :class="!reviewing ? 'border-brand text-brand' : 'border-transparent text-muted'"
            :aria-current="!reviewing ? 'page' : undefined" @click="reviewing = false">
            <ListFilter :size="16" aria-hidden="true" />Solicitudes
        </button>
        <button class="flex items-center gap-1.5 border-b-2 py-3 font-semibold" :class="reviewing ? 'border-brand text-brand' : 'border-transparent text-muted'"
            :aria-current="reviewing ? 'page' : undefined" @click="reviewing = true">
            <ClipboardCheck :size="16" aria-hidden="true" />Revisiones
            <span class="rounded-full bg-warning-soft px-2 text-xs tabular-nums text-warning">{{ reviews.length }}</span>
        </button>
    </nav>
    <section v-if="reviewing && reviews.length" class="ds-panel wrap-anywhere">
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
        <RecordSummary v-if="account" :facts class="mb-5">
            <template #status>
                <TStatus :tone="account.active ? 'success' : 'neutral'">{{ account.active ? 'Cuenta activa' : 'Cuenta inactiva' }}</TStatus>
                <TStatus v-if="pendingReview" tone="warning">Revisar permisos por cambio de empresa o cargo</TStatus>
            </template>
            <TButton v-if="pendingReview && approver && !bootstrap" size="sm" aria-haspopup="dialog" @click="review = pendingReview">Registrar revisión</TButton>
        </RecordSummary>
        <header class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h2 class="ds-title">Solicitudes · {{ visible.length }}</h2>
            <TButton v-if="filter || state" variant="ghost" size="sm" @click="showRequests(null)">Limpiar filtros</TButton>
        </header>
        <div v-if="requests.length || filter" class="mb-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <SelectEntry v-if="admin" v-model="filter" label="Filtrar por cuenta" :options="users" empty="Todas" />
            <label v-if="states.length" class="grid min-w-0 gap-1.5 font-medium">Estado
                <select v-model="state" class="ds-input min-w-0 font-normal">
                    <option value="">Todos</option>
                    <option v-for="key in states" :key="key" :value="key">{{ names[key] }}</option>
                </select>
            </label>
        </div>
        <p v-if="!visible.length" role="status" class="rounded-xl bg-soft p-4 text-muted">
            {{ filter || state ? 'No hay solicitudes para estos filtros.' : 'Aún no hay solicitudes registradas.' }}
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
                <p v-if="item.committee_id" class="text-xs text-muted">Asunto del comité #{{ item.committee_id }}</p>
                <p v-else-if="item.decided_by && admin" class="text-xs text-muted">Decisión de {{ nameOf(users, item.decided_by) }}</p>
            </div>
            <div class="grid content-start gap-1">
                <p>{{ description(item) }}</p>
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
                <div v-if="available(item).length" class="flex flex-wrap gap-2 lg:justify-end">
                    <TButton v-for="action in available(item)" :key="action" size="sm" :variant="['rechazar','revocar'].includes(action) ? 'secondary' : 'primary'"
                        aria-haspopup="dialog" @click="selected = { item, action }">{{ names[action] }}</TButton>
                </div>
            </div>
        </article>
    </section>
    <IdentityDialog v-if="admin && requesting" title="Solicitar acceso" submit="Registrar solicitud"
        :disabled="!candidates.length" :busy="form.processing" :errors="form.errors"
        @close="requesting = false; form.resetAndClearErrors()" @save="request">
        <SelectEntry v-model="form.user_id" label="Cuenta" :options="candidates" />
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <label class="grid min-w-0 gap-1.5 font-medium">Rol o recurso
                <select v-model="form.resource" class="ds-input w-full font-normal">
                    <optgroup label="Roles del grupo"><option v-for="item in roles" :key="item" :value="item">{{ names[item] }}</option></optgroup>
                    <optgroup v-if="!bootstrap" label="Permisos funcionales"><option v-for="item in resources" :key="item" :value="item">{{ names[item] }}</option></optgroup>
                </select>
            </label>
            <label class="grid min-w-0 gap-1.5 font-medium">Acción
                <select v-model="form.action" class="ds-input font-normal"><option v-for="item in actions" :key="item" :value="item">{{ names[item] }}</option></select>
            </label>
        </div>
        <p v-if="isRole" class="text-muted">El rol se aplica a todo el grupo sin fecha de término.</p>
        <template v-else>
            <p v-if="form.resource === 'audit_events'" class="text-sm text-muted">La bitácora permite consultar eventos de todo el grupo.</p>
            <SelectEntry v-else v-model="form.company_id" label="Empresa" :options="companies" :empty="form.inventory_type ? undefined : 'Todas las empresas'" />
            <label v-if="inventory && canScope" class="grid min-w-0 gap-1.5 font-medium">Tipo de registro
                <select v-model="form.inventory_type" class="ds-input min-w-0 font-normal">
                    <option value="">Todo el inventario del ámbito</option>
                    <option v-for="type in inventoryTypes" :key="type" :value="type">{{ names[type] }}</option>
                </select>
            </label>
            <TField v-if="canScope && (!inventory || form.inventory_type)" v-model="form.resource_id" label="Identificador del registro" inputmode="numeric"
                pattern="[1-9][0-9]*" :required="inventory" :hint="inventory ? 'Copia el número de la ficha en Inventario.' : 'Déjalo vacío para incluir todos los registros.'" />
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <label class="grid min-w-0 gap-1.5 font-medium">Inicio UTC · por defecto ahora<input v-model="form.starts_at" type="datetime-local" class="ds-input w-full min-w-0"></label>
                <label class="grid min-w-0 gap-1.5 font-medium">Fin UTC · opcional<input v-model="form.ends_at" type="datetime-local" class="ds-input w-full min-w-0"></label>
            </div>
            <TField v-model="form.slack_url" label="Enlace de Slack" hint="Si incluyes un enlace, se deberá verificar la concesión antes de activar el permiso." />
        </template>
        <TField v-model="form.reason" label="Motivo" required minlength="5" maxlength="1000" />
    </IdentityDialog>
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
        <p class="rounded-lg bg-soft p-3">{{ selected.item.reason }}</p>
        <p v-if="selected.action === 'aprobar' && selected.item.slack_url" class="text-warning">La concesión quedará pendiente de verificación.</p>
        <TField v-model="decision.reason" label="Fundamento de la decisión" :required="['verificar', 'revocar'].includes(selected.action)" minlength="5" maxlength="1000" />
    </IdentityDialog>
</template>
