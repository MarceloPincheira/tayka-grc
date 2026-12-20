<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import { Search } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TField from '../../Design/TField.vue'
import TStatus from '../../Design/TStatus.vue'
import IdentityDialog from './IdentityDialog.vue'
import SelectEntry from './SelectEntry.vue'
import { dateTime, interval, nameOf, normalize, roles, type Company, type Employment, type Person, type User } from './organization'

const props = defineProps<{ selectedPerson?: number, people: Person[], companies: Company[], users: User[], employments: Employment[] }>()
const emit = defineEmits<{ select: [id: number] }>()
const search = ref('')
const selected = ref(props.selectedPerson)
const detail = ref<HTMLElement>()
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
const account = useForm({ email: '', password: '' }).dontRemember('password')
const transfer = useForm({ company_id: null as number | null })
const decision = useForm({ reason: '' })
const filtered = computed(() => props.people.filter(item => normalize(item.name).includes(normalize(search.value.trim()))))
const profile = computed(() => filtered.value.find(item => item.id === selected.value) ?? filtered.value[0])
const user = computed(() => props.users.find(item => item.person_id === profile.value?.id))
const history = computed(() => props.employments.filter(item => item.person_id === profile.value?.id))
const current = computed(() => history.value.find(item => !item.ends_at)?.company_id)
const url = computed(() => '/organizacion/personas/' + profile.value?.id)
watch(() => profile.value?.id, () => { action.value = '' })
watch(action, () => { account.resetAndClearErrors(); transfer.resetAndClearErrors(); decision.resetAndClearErrors() })
function complete() { action.value = '' }
function apply() {
    const target = action.value === 'baja' ? url.value + '/baja' : '/organizacion/cuentas/' + user.value?.id + '/restablecer'
    decision.post(target, { onSuccess: complete })
}
</script>

<template>
    <div class="grid min-w-0 grid-cols-1 items-start gap-5 wrap-anywhere lg:grid-cols-[2fr_3fr]">
        <section class="ds-panel">
            <TField v-model="search" type="search" label="Buscar por nombre" autocomplete="off">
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
                    </button>
                </li>
            </ul>
        </section>
        <article v-if="profile" class="ds-panel grid gap-5">
            <header>
                <p class="ds-label">Ficha #{{ profile.id }}</p>
                <h3 ref="detail" tabindex="-1" class="mt-1 scroll-mt-28 text-2xl font-bold">{{ profile.name }}</h3>
                <p v-if="profile.contact" class="ds-description break-all">{{ profile.contact }}</p>
                <TStatus v-if="profile.terminated_at" tone="neutral" class="mt-2">Baja el {{ dateTime(profile.terminated_at) }} UTC</TStatus>
            </header>
            <div v-if="user" class="grid gap-2 rounded-xl bg-soft p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <strong class="break-all">{{ user.email }}</strong>
                    <TStatus :tone="!user.active ? 'neutral' : user.confirmed ? 'success' : 'warning'">
                        {{ !user.active ? 'Cuenta inactiva' : user.confirmed ? 'TOTP activo' : 'TOTP pendiente' }}
                    </TStatus>
                </div>
                <p>{{ user.roles.map(role => roles[role]).join(' · ') || 'Sin roles organizacionales' }}</p>
                <Link v-if="user.active" :href="'/accesos?cuenta=' + user.id" class="font-semibold text-brand">
                    {{ user.review_due_since ? 'Revisar permisos pendientes' : 'Ver solicitudes de acceso' }}
                </Link>
            </div>
            <div>
                <h4 class="font-bold">Historia laboral</h4>
                <p class="ds-description">La empresa contratante no limita los cargos que se pueden ejercer en el grupo.</p>
                <p v-if="!history.length" class="ds-description">Sin empresa contratante.</p>
                <ul class="mt-2 divide-y divide-line">
                    <li v-for="item in history" :key="item.id" class="grid gap-1 py-2">
                        <span>{{ nameOf(companies, item.company_id) }}</span>
                        <span class="text-xs text-muted">{{ interval(item) }}</span>
                    </li>
                </ul>
            </div>
            <div v-if="!profile.terminated_at" class="flex flex-wrap gap-2">
                <TButton v-if="!user" @click="action = 'cuenta'">Crear cuenta</TButton>
                <TButton v-if="companies.some(c => c.id !== current)" variant="secondary" @click="action = 'trasladar'">{{ current ? 'Trasladar' : 'Asignar empresa' }}</TButton>
                <TButton v-if="user?.can_reset" variant="secondary" @click="action = 'restablecer'">Restablecer TOTP</TButton>
                <TButton v-if="!user || user.can_terminate" variant="danger" @click="action = 'baja'">Dar de baja</TButton>
            </div>
            <IdentityDialog v-if="action === 'cuenta'" :title="'Crear cuenta de ' + profile.name" submit="Guardar cuenta"
                :busy="account.processing" :errors="account.errors" @close="complete"
                @save="account.post(url + '/cuenta', { onSuccess: complete, onFinish: () => account.reset('password') })">
                <TField v-model="account.email" type="email" label="Correo de acceso" required autocomplete="off" />
                <TField v-model="account.password" type="password" label="Contraseña inicial" required minlength="14" maxlength="72"
                    hint="Usa al menos 14 caracteres y un máximo de 72 bytes. Entrégala por un canal seguro. La persona deberá cambiarla al entrar." autocomplete="new-password" />
            </IdentityDialog>
            <IdentityDialog v-else-if="action === 'trasladar'" :title="'Empresa contratante de ' + profile.name" submit="Confirmar empresa"
                :busy="transfer.processing" :errors="transfer.errors" @close="complete" @save="transfer.post(url + '/trasladar', { onSuccess: complete })">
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
    </div>
</template>
