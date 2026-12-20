<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3'
import { computed, ref, watch } from 'vue'
import TButton from '../../Design/TButton.vue'
import TStatus from '../../Design/TStatus.vue'
import TField from '../../Design/TField.vue'
import SelectEntry from './SelectEntry.vue'
import { dateTime, instant, interval, nameOf, roles as roleNames, type Account, type Entry, type Period } from './organization'

type Grant = Period & {
    status: string, action: string, resource: string, resource_id: number | null, company_id: number | null,
    user_id: number, requested_by: number, decided_by: number | null, committee_id: number | null,
    reason: string, slack_url: string | null,
}
const props = defineProps<{
    admin: boolean, approver: boolean, bootstrap: boolean, actorId: number,
    users: Account[], companies: Entry[], requests: Grant[], resources: string[], roles: string[], actions: string[],
}>()
const names: Record<string, string> = {
    ...roleNames, inventory: 'Inventario', dashboard: 'Indicadores', diligence: 'Debida diligencia', exchange: 'Intercambio Excel',
    communication: 'Comunicaciones', audit_events: 'Bitácora', control: 'Controles', document: 'Documentos', evidence: 'Evidencias',
    risks: 'Riesgos', actions: 'Acciones', incidents: 'Incidentes', audits: 'Auditorías',
    grant: 'Asignar rol', remove: 'Retirar rol', manage: 'Administrar', view: 'Consultar', upload: 'Cargar',
    approve: 'Aprobar', create: 'Crear', update: 'Actualizar', extend: 'Prorrogar',
    granted: 'Concedida', pending: 'Pendiente de aprobación', committee: 'En comité', verification: 'Pendiente de verificación',
    rejected: 'Rechazada', revoked: 'Revocada', expired: 'Vencida', scheduled: 'Programada', removed: 'Rol retirado',
    aprobar: 'Aprobar', rechazar: 'Rechazar', verificar: 'Verificar concesión', revocar: 'Revocar',
}
const form = useForm({
    user_id: null as number | null, resource: 'oficial', action: 'grant', reason: '', company_id: null as number | null,
    resource_id: '', starts_at: '', ends_at: '', slack_url: '',
})
const isRole = computed(() => props.roles.includes(form.resource))
const actions = computed(() => isRole.value ? (props.bootstrap ? ['grant'] : ['grant', 'remove']) : props.actions)
watch(() => form.resource, () => { form.reset('company_id','resource_id','starts_at','ends_at','slack_url'); form.action = actions.value[0] })
const candidates = computed(() => props.users.filter(user => user.active && !user.roles.includes('arranque') && (props.approver || props.actorId !== user.id)))
const reviews = computed(() => props.users.filter(user => user.review_due_since && user.active))
const filter = ref<number | null>(null)
const visible = computed(() => props.requests.filter(item => !filter.value || item.user_id === filter.value))
const decision = useForm({ reason: '' })
const selected = ref('')
const endpoint = ref('')
function choose(id: string, url: string) {
    selected.value = id
    endpoint.value = url
    decision.reset()
}
function commit() {
    decision.post(endpoint.value, { onSuccess: () => choose('', '') })
}
function status(item: Grant) {
    if (['granted','verification','pending'].includes(item.status) && item.ends_at && instant(item.ends_at) <= Date.now()) return 'expired'
    if (item.status === 'granted' && item.action === 'remove') return 'removed'
    return item.status === 'granted' && instant(item.starts_at) > Date.now() ? 'scheduled' : item.status
}
function available(item: Grant) {
    if (!props.approver || item.user_id === props.actorId) return []
    if (props.bootstrap && (item.requested_by !== props.actorId || item.action !== 'grant')) return []
    if (!props.bootstrap && (item.resource === 'oficial' || props.users.find(u => u.id === item.user_id)?.roles.includes('oficial'))
        && !(item.committee_id && item.status === 'verification')) return []
    switch (status(item)) {
        case 'pending': return ['aprobar','rechazar']
        case 'verification': return ['verificar','rechazar']
        case 'granted': case 'scheduled': return props.roles.includes(item.resource) ? [] : ['revocar']
        default: return []
    }
}
</script>

<template>
    <Head title="Accesos" />
    <header class="mb-6">
        <h1 class="text-[32px] leading-10 font-extrabold">Accesos</h1>
        <p class="ds-description">{{ admin ? 'Los roles se aplican al grupo. Cada permiso funcional puede limitarse por empresa, registro y período.' : 'Consulta tus autorizaciones y su vigencia.' }}</p>
    </header>
    <div class="grid items-start gap-5" :class="admin && 'xl:grid-cols-[minmax(290px,1fr)_2fr]'">
        <form v-if="admin" class="ds-panel grid gap-4" @submit.prevent="form.post('/accesos', { onSuccess: () => form.reset() })">
            <h2 class="ds-title">Solicitar acceso</h2>
            <SelectEntry v-model="form.user_id" label="Cuenta" :options="candidates" />
            <Link v-if="!candidates.length" href="/organizacion" class="font-semibold text-brand">Crear una cuenta en Organización</Link>
            <label class="grid gap-1.5 font-medium">Rol o recurso
                <select v-model="form.resource" class="ds-input w-full font-normal">
                    <optgroup label="Roles del grupo"><option v-for="item in roles" :key="item" :value="item">{{ names[item] }}</option></optgroup>
                    <optgroup v-if="!bootstrap" label="Permisos funcionales"><option v-for="item in resources" :key="item" :value="item">{{ names[item] }}</option></optgroup>
                </select>
            </label>
            <label class="grid gap-1.5 font-medium">Acción
                <select v-model="form.action" class="ds-input font-normal"><option v-for="item in actions" :key="item" :value="item">{{ names[item] }}</option></select>
            </label>
            <template v-if="!isRole">
                <SelectEntry v-model="form.company_id" label="Empresa" :options="companies" empty="Todas las empresas" />
                <TField v-model="form.resource_id" label="Identificador del registro" inputmode="numeric" pattern="[1-9][0-9]*" hint="Déjalo vacío para incluir todos los registros." />
                <label class="grid gap-1.5 font-medium">Inicio UTC · por defecto ahora<input v-model="form.starts_at" type="datetime-local" class="ds-input w-full min-w-0"></label>
                <label class="grid gap-1.5 font-medium">Fin UTC · opcional<input v-model="form.ends_at" type="datetime-local" class="ds-input w-full min-w-0"></label>
                <TField v-model="form.slack_url" label="Enlace de Slack" hint="Si incluyes un enlace, se deberá verificar la concesión antes de activar el permiso." :error="form.errors.slack_url" />
            </template>
            <TField v-model="form.reason" label="Motivo" required minlength="5" maxlength="1000" :error="form.errors.reason" />
            <TButton type="submit" :disabled="!candidates.length" :loading="form.processing">Registrar solicitud</TButton>
        </form>
        <div class="grid min-w-0 gap-5">
            <section v-if="reviews.length" class="ds-panel">
                <h2 class="ds-title">Revisiones por cambio de organización</h2>
                <div v-for="user in reviews" :key="user.id" class="mt-3 flex flex-wrap items-center justify-between gap-3">
                    <button class="text-left font-semibold text-brand" @click="filter = user.id">{{ user.name }} · {{ dateTime(user.review_due_since) }} UTC</button>
                    <TButton v-if="approver && !bootstrap" variant="secondary" size="sm" @click="choose('review' + user.id, '/organizacion/cuentas/' + user.id + '/revisar')">Registrar revisión</TButton>
                    <form v-if="selected === 'review' + user.id" class="grid w-full gap-3" @submit.prevent="commit">
                        <TField v-model="decision.reason" label="Conclusión de la revisión" required minlength="5" maxlength="1000" />
                        <TButton type="submit" :loading="decision.processing">Confirmar revisión</TButton>
                    </form>
                </div>
            </section>
            <section class="ds-panel">
                <header class="mb-4 flex flex-wrap items-end justify-between gap-3">
                    <h2 class="ds-title">Solicitudes · {{ visible.length }}</h2>
                    <SelectEntry v-if="admin" v-model="filter" label="Filtrar por cuenta" :options="users" empty="Todas" />
                </header>
                <p v-if="!visible.length" class="ds-description">No hay solicitudes registradas para esta consulta.</p>
                <article v-for="item in visible" :key="item.id" class="grid gap-2 border-t border-line py-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="font-bold">#{{ item.id }} · {{ nameOf(users, item.user_id) }}</h3>
                        <TStatus :tone="status(item) === 'granted' ? 'success' : ['verification','pending'].includes(status(item)) ? 'warning' : 'neutral'">{{ names[status(item)] }}</TStatus>
                    </div>
                    <p>{{ names[item.action] }} · {{ names[item.resource] }} {{ item.resource_id ? '#' + item.resource_id : '' }} · {{ item.company_id ? nameOf(companies, item.company_id) : 'Todo el grupo' }}</p>
                    <p class="text-xs text-muted">{{ interval(item) }}</p>
                    <p class="break-words">{{ item.reason }}</p>
                    <a v-if="item.slack_url" :href="item.slack_url" target="_blank" rel="noopener noreferrer" class="font-medium text-brand">Ver aprobación en Slack</a>
                    <p v-if="item.committee_id" class="text-xs text-muted">Asunto del comité #{{ item.committee_id }}</p>
                    <p v-else-if="item.decided_by && admin" class="text-xs text-muted">Decisión de {{ nameOf(users, item.decided_by) }}</p>
                    <div class="flex flex-wrap gap-2">
                        <TButton v-for="action in available(item)" :key="action" size="sm" :variant="['rechazar','revocar'].includes(action) ? 'secondary' : 'primary'"
                            @click="choose('grant' + item.id, '/accesos/' + item.id + '/' + action)">{{ names[action] }}</TButton>
                    </div>
                    <form v-if="selected === 'grant' + item.id" class="grid gap-3 rounded-xl bg-soft p-4" @submit.prevent="commit">
                        <TField v-model="decision.reason" label="Fundamento de la decisión" :required="/verificar|revocar/.test(endpoint)" minlength="5" maxlength="1000" />
                        <div class="flex flex-wrap gap-2">
                            <TButton type="submit" :loading="decision.processing">Confirmar decisión</TButton>
                            <TButton variant="secondary" @click="choose('', '')">Cancelar</TButton>
                        </div>
                    </form>
                </article>
            </section>
        </div>
    </div>
</template>
