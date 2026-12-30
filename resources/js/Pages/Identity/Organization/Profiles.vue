<script setup lang="ts">
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import { ArrowUpRight, Pencil, Search } from 'lucide-vue-next'
import RecordSummary from '../../../Design/RecordSummary.vue'
import TButton from '../../../Design/TButton.vue'
import TField from '../../../Design/TField.vue'
import TStatus from '../../../Design/TStatus.vue'
import IdentityDialog from '../Shared/IdentityDialog.vue'
import SelectEntry from '../Shared/SelectEntry.vue'
import { dateTime, interval, nameOf, roles, rosterLabels, rosterProfile, searchAfterRename, searchRoster, type Company, type Employment, type Entry, type HeldPosition, type Person, type User } from './organization'

const props = defineProps<{
    canManageAccess: boolean, selectedPerson?: number, people: Person[], companies: Company[], users: User[], employments: Employment[],
    holdings?: Map<number, HeldPosition[]>, positions?: Entry[],
}>()
const emit = defineEmits<{ select: [id: number], assign: [id: number] }>()
const search = ref('')
const selected = ref(props.selectedPerson)
const detail = ref<HTMLElement>()
onMounted(() => {
    if (props.selectedPerson) requestAnimationFrame(() => detail.value?.focus())
})
async function select(id: number) {
    selected.value = id
    if (id !== props.selectedPerson) emit('select', id)
    await nextTick()
    detail.value?.focus()
}
watch(() => props.selectedPerson, id => {
    if (id === selected.value) return
    search.value = ''
    if (id) void select(id)
})
const action = ref('')
const editingId = ref<number>()
const correction = useForm({ name: '', contact: '', revision: '' })
function edit(person: Person) {
    editingId.value = person.id
    correction.clearErrors()
    correction.name = person.name
    correction.contact = person.contact ?? ''
    correction.revision = person.revision
}
function save() {
    const id = editingId.value
    if (!id) return
    correction.patch('/organizacion/personas/' + id, {
        preserveScroll: true,
        onSuccess() {
            editingId.value = undefined
            search.value = searchAfterRename(search.value, correction.name)
            void select(id)
        },
    })
}
const account = useForm({ email: '', password: '' }).dontRemember('password')
const transfer = useForm({ company_id: null as number | null })
const decision = useForm({ reason: '' })
const labels = computed(() => rosterLabels(props.holdings, props.companies, props.positions))
const filtered = computed(() => searchRoster(props.people, search.value, labels.value))
const profile = computed(() => rosterProfile(filtered.value, selected.value))
const user = computed(() => props.users.find(item => item.person_id === profile.value?.id))
const history = computed(() => props.employments.filter(item => item.person_id === profile.value?.id))
const current = computed(() => history.value.find(item => !item.ends_at)?.company_id)
const held = computed(() => profile.value ? labels.value.get(profile.value.id) ?? [] : [])
const facts = computed(() => [
    { label: 'Empresa contratante', value: current.value ? nameOf(props.companies, current.value) : 'Sin empresa contratante' },
    { label: 'Cuenta', value: user.value?.email ?? 'Sin cuenta' },
    ...(props.canManageAccess && user.value ? [{
        label: 'Roles de la cuenta', value: user.value.roles.map(role => roles[role] ?? role).join(' · ') || 'Sin roles organizacionales',
    }] : []),
])
const url = computed(() => '/organizacion/personas/' + profile.value?.id)
watch(() => profile.value?.id, () => { action.value = '' })
watch(action, () => { account.resetAndClearErrors(); transfer.resetAndClearErrors(); decision.resetAndClearErrors() })
function complete() { action.value = '' }
function apply() {
    const target = action.value === 'baja' ? url.value + '/baja' : '/organizacion/cuentas/' + user.value?.id + '/restablecer'
    decision.post(target, { preserveScroll: true, onSuccess: complete })
}
</script>

<template>
    <div class="grid min-w-0 grid-cols-1 items-start gap-5 wrap-anywhere lg:grid-cols-[2fr_3fr]">
        <section class="ds-panel">
            <TField v-model="search" type="search" :label="positions ? 'Buscar por nombre, cargo o empresa de ejercicio' : 'Buscar por nombre'" autocomplete="off">
                <template #icon><Search /></template>
            </TField>
            <div v-if="!filtered.length" role="status" class="mt-4 flex flex-wrap items-center gap-2 text-muted">
                Sin coincidencias. <TButton size="sm" variant="ghost" @click="search = ''">Limpiar búsqueda</TButton>
            </div>
            <ul class="mt-4 max-h-72 space-y-1 overflow-y-auto p-1 lg:max-h-[55vh]">
                <li v-for="person in filtered" :key="person.id">
                    <button class="flex w-full flex-wrap items-center justify-between gap-2 rounded-lg px-3 py-3 text-left hover:bg-soft"
                        :class="profile?.id === person.id && 'bg-teal-50 text-brand'" :aria-pressed="profile?.id === person.id"
                        @click="select(person.id)">
                        <span class="font-semibold">{{ person.name }}</span>
                        <TStatus v-if="person.terminated_at" tone="neutral">Baja</TStatus>
                        <span v-else class="text-xs text-muted">{{ users.some(item => item.person_id === person.id) ? 'Con cuenta' : 'Sin cuenta' }}</span>
                        <span v-if="positions && !person.terminated_at" class="w-full text-xs leading-5 text-muted">
                            {{ labels.get(person.id)?.join(' / ') || 'Sin cargo vigente' }}
                        </span>
                    </button>
                </li>
            </ul>
        </section>
        <article v-if="profile" :key="profile.id" class="ds-panel grid min-w-0 gap-5">
            <header class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="ds-label">Ficha #{{ profile.id }}</p>
                    <h3 ref="detail" tabindex="-1" class="mt-1 scroll-mt-28 text-2xl font-bold">{{ profile.name }}</h3>
                    <p v-if="profile.contact" class="ds-description break-all">{{ profile.contact }}</p>
                </div>
                <TButton v-if="!profile.terminated_at" variant="secondary" size="sm" aria-haspopup="dialog" @click="edit(profile)">
                    <template #icon><Pencil /></template>Editar ficha
                </TButton>
            </header>
            <RecordSummary :facts>
                <template #status>
                    <TStatus v-if="profile.terminated_at" tone="neutral">Baja el {{ dateTime(profile.terminated_at) }} UTC</TStatus>
                    <TStatus v-else tone="success">Persona activa</TStatus>
                    <TStatus v-if="user" :tone="!user.active ? 'neutral' : user.confirmed ? 'success' : 'warning'">
                        {{ !user.active ? 'Cuenta inactiva' : user.confirmed ? 'TOTP activo' : 'TOTP pendiente' }}
                    </TStatus>
                </template>
                <TButton v-if="!profile.terminated_at && !user" aria-haspopup="dialog" @click="action = 'cuenta'">Crear cuenta</TButton>
                <Link v-else-if="canManageAccess && user?.active" :href="'/accesos?cuenta=' + user.id + '&desde=ficha'"
                    class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-on-brand hover:bg-brand-hover">
                    {{ user.review_due_since ? 'Revisar permisos pendientes' : 'Ver solicitudes de acceso' }}
                    <ArrowUpRight :size="16" aria-hidden="true" />
                </Link>
            </RecordSummary>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="max-w-sm flex-1 text-sm leading-5 text-muted">La empresa contratante puede ser distinta de la empresa donde se ejerce el cargo.</p>
                <TButton v-if="!profile.terminated_at && companies.some(c => c.id !== current)" variant="secondary" size="sm"
                    aria-haspopup="dialog" @click="action = 'trasladar'">{{ current ? 'Trasladar' : 'Asignar empresa' }}</TButton>
            </div>
            <section v-if="positions && !profile.terminated_at" class="border-t border-line pt-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h4 class="font-semibold">{{ held.length ? 'Cargos vigentes · ' + held.length : 'Sin cargo vigente' }}</h4>
                    <TButton variant="secondary" size="sm" aria-haspopup="dialog" @click="emit('assign', profile.id)">Asignar cargo</TButton>
                </div>
                <p class="ds-description">Los cargos vigentes determinan en qué empresas aparece la persona en Activos y a qué capacitaciones se la puede convocar.</p>
                <ul v-if="held.length" class="mt-2 divide-y divide-line">
                    <li v-for="label in held" :key="label" class="py-2">{{ label }}</li>
                </ul>
                <Link :href="'/organizacion?tab=asignaciones&persona=' + profile.id" class="mt-2 inline-block font-semibold text-brand hover:underline">Ver o cerrar asignaciones</Link>
            </section>
            <details class="border-t border-line pt-4">
                <summary class="cursor-pointer font-semibold">Historia laboral · {{ history.length }}</summary>
                <p v-if="!history.length" class="ds-description">Sin empresa contratante.</p>
                <ul v-else class="mt-2 divide-y divide-line">
                    <li v-for="item in history" :key="item.id" class="grid gap-1 py-2">
                        <span>{{ nameOf(companies, item.company_id) }}</span>
                        <span class="text-xs text-muted">{{ interval(item) }}</span>
                    </li>
                </ul>
            </details>
            <details v-if="!profile.terminated_at && (!user || user.can_reset || user.can_terminate)" class="border-t border-line pt-4">
                <summary class="cursor-pointer font-semibold">Seguridad y baja</summary>
                <div class="mt-3 flex flex-wrap gap-2">
                    <TButton v-if="user?.can_reset" variant="secondary" aria-haspopup="dialog" @click="action = 'restablecer'">Restablecer TOTP</TButton>
                    <TButton v-if="!user || user.can_terminate" variant="danger" aria-haspopup="dialog" @click="action = 'baja'">Dar de baja</TButton>
                </div>
            </details>
            <IdentityDialog v-if="action === 'cuenta'" :title="'Crear cuenta de ' + profile.name" submit="Guardar cuenta"
                :busy="account.processing" :errors="account.errors" @close="complete"
                @save="account.post(url + '/cuenta', { preserveScroll: true, onSuccess: complete, onFinish: () => account.reset('password') })">
                <TField v-model="account.email" type="email" label="Correo de acceso" required autocomplete="off" />
                <TField v-model="account.password" type="password" label="Contraseña inicial" required minlength="14" maxlength="72"
                    hint="Usa al menos 14 caracteres y un máximo de 72 bytes. Entrégala por un canal seguro. La persona deberá cambiarla al entrar." autocomplete="new-password" />
            </IdentityDialog>
            <IdentityDialog v-else-if="action === 'trasladar'" :title="'Empresa contratante de ' + profile.name" submit="Confirmar empresa"
                :busy="transfer.processing" :errors="transfer.errors" @close="complete" @save="transfer.post(url + '/trasladar', { preserveScroll: true, onSuccess: complete })">
                <SelectEntry v-model="transfer.company_id" label="Nueva empresa contratante" :options="companies.filter(c => c.id !== current)" />
                <p class="text-muted">
                    Se mantienen las asignaciones en todas las empresas del grupo.
                    <template v-if="user">La persona conserva su cuenta, sus roles y sus permisos vigentes. El oficial deberá revisar los accesos.</template>
                </p>
            </IdentityDialog>
            <IdentityDialog v-else-if="action" :title="(action === 'baja' ? 'Dar de baja a ' : 'Restablecer TOTP de ') + profile.name"
                :submit="action === 'baja' ? 'Confirmar baja global' : 'Confirmar restablecimiento'" danger
                :busy="decision.processing" :errors="decision.errors" @close="complete" @save="apply">
                <p class="rounded-lg bg-warning-soft p-3 text-warning">
                    {{ action === 'baja' ? 'La baja se aplica a todo el grupo. Cerrará las sesiones y revocará todos los permisos y suplencias.' : 'Se cerrarán las sesiones y se invalidarán el segundo factor y los códigos de recuperación. Al entrar con su contraseña actual, la persona deberá cambiarla y volver a configurar TOTP.' }}
                </p>
                <TField v-model="decision.reason" label="Motivo" required minlength="5" maxlength="1000" />
            </IdentityDialog>
        </article>
        <div v-else-if="filtered.length" role="status" class="ds-panel grid justify-items-start gap-3">
            <p>Selecciona una persona de la lista para ver su ficha.</p>
            <TButton size="sm" variant="secondary" @click="search = ''">Limpiar búsqueda</TButton>
        </div>
        <IdentityDialog v-if="editingId" title="Editar ficha personal" submit="Guardar cambios" :busy="correction.processing"
            :disabled="!!correction.errors.revision" :errors="correction.errors" @save="save" @close="editingId = undefined">
            <TField v-model="correction.name" label="Nombre completo" required maxlength="255" />
            <TField v-model="correction.contact" label="Contacto" maxlength="255" hint="Correo o teléfono de la persona." />
            <p class="text-sm text-muted">Estos datos corresponden a la ficha personal. La cuenta conserva su nombre visible, correo de acceso y permisos.</p>
        </IdentityDialog>
    </div>
</template>
