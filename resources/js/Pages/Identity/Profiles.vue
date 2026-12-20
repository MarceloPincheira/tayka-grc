<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import { Search } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TField from '../../Design/TField.vue'
import TStatus from '../../Design/TStatus.vue'
import SelectEntry from './SelectEntry.vue'
import { dateTime, interval, nameOf, roles, type Company, type Employment, type Person, type User } from './organization'

const props = defineProps<{ people: Person[], companies: Company[], users: User[], employments: Employment[] }>()
const search = ref('')
const selected = ref<number>()
const action = ref('')
const account = useForm({ email: '', password: '' })
const transfer = useForm({ company_id: null as number | null })
const decision = useForm({ reason: '' })
const filtered = computed(() => props.people.filter(item => item.name.toLowerCase().includes(search.value.trim().toLowerCase())))
const profile = computed(() => filtered.value.find(item => item.id === selected.value) ?? filtered.value[0])
const user = computed(() => props.users.find(item => item.person_id === profile.value?.id))
const history = computed(() => props.employments.filter(item => item.person_id === profile.value?.id))
const current = computed(() => history.value.find(item => !item.ends_at)?.company_id)
const url = computed(() => '/organizacion/personas/' + profile.value?.id)
watch(() => profile.value?.id, () => { action.value = '' })
watch(action, () => { account.reset(); transfer.reset(); decision.reset() })
function complete() { action.value = '' }
function apply() {
    const target = action.value === 'baja' ? url.value + '/baja' : '/organizacion/cuentas/' + user.value?.id + '/restablecer'
    decision.post(target, { onSuccess: complete })
}
</script>

<template>
    <div class="grid items-start gap-5 lg:grid-cols-[2fr_3fr]">
        <section class="ds-panel">
            <TField v-model="search" label="Buscar por nombre" autocomplete="off">
                <template #icon><Search /></template>
            </TField>
            <p v-if="!filtered.length" class="ds-description">No hay coincidencias.</p>
            <ul class="mt-4 max-h-72 space-y-1 overflow-y-auto p-1 lg:max-h-[55vh]">
                <li v-for="person in filtered" :key="person.id">
                    <button class="flex w-full flex-wrap items-center justify-between gap-2 rounded-lg px-3 py-3 text-left hover:bg-soft"
                        :class="profile?.id === person.id && 'bg-teal-50 text-brand'" :aria-pressed="profile?.id === person.id"
                        @click="selected = person.id">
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
                <h3 class="mt-1 text-2xl font-bold">{{ profile.name }}</h3>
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
                <Link v-if="user.active" href="/accesos" class="font-semibold text-brand">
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
            <div v-if="!profile.terminated_at && !action" class="flex flex-wrap gap-2">
                <TButton v-if="!user" @click="action = 'cuenta'">Crear cuenta</TButton>
                <TButton v-if="companies.some(c => c.id !== current)" variant="secondary" @click="action = 'trasladar'">{{ current ? 'Trasladar' : 'Asignar empresa' }}</TButton>
                <TButton v-if="user?.can_reset" variant="secondary" @click="action = 'restablecer'">Restablecer TOTP</TButton>
                <TButton v-if="!user || user.can_terminate" variant="danger" @click="action = 'baja'">Dar de baja</TButton>
            </div>
            <form v-if="action === 'cuenta'" class="grid gap-4" @submit.prevent="account.post(url + '/cuenta', { onSuccess: complete, onFinish: () => account.reset('password') })">
                <TField v-model="account.email" type="email" label="Correo de acceso" required autocomplete="off" :error="account.errors.email" />
                <TField v-model="account.password" type="password" label="Contraseña inicial" required minlength="14" maxlength="72"
                    hint="Usa al menos 14 caracteres y un máximo de 72 bytes. Entrégala por un canal seguro. La persona deberá cambiarla al entrar." autocomplete="new-password" :error="account.errors.password" />
                <div class="flex flex-wrap gap-3">
                    <TButton type="submit" :loading="account.processing">Guardar cuenta</TButton>
                    <TButton variant="secondary" @click="complete">Cancelar</TButton>
                </div>
            </form>
            <form v-else-if="action === 'trasladar'" class="grid gap-4" @submit.prevent="transfer.post(url + '/trasladar', { onSuccess: complete })">
                <SelectEntry v-model="transfer.company_id" label="Nueva empresa contratante" :options="companies.filter(c => c.id !== current)" />
                <p v-if="transfer.errors.company_id" role="alert" class="text-xs leading-5 text-red-700">{{ transfer.errors.company_id }}</p>
                <p class="text-muted">
                    Se mantienen las asignaciones en todas las empresas del grupo.
                    <template v-if="user">La persona conserva su cuenta, sus roles y sus permisos vigentes. El oficial deberá revisar los accesos.</template>
                </p>
                <div class="flex flex-wrap gap-3">
                    <TButton type="submit" :loading="transfer.processing">Confirmar empresa</TButton>
                    <TButton variant="secondary" @click="complete">Cancelar</TButton>
                </div>
            </form>
            <form v-else-if="action" class="grid gap-4" @submit.prevent="apply">
                <p class="rounded-lg bg-warning-soft p-3 text-warning">
                    {{ action === 'baja' ? 'La baja se aplica a todo el grupo. Cerrará las sesiones y revocará todos los permisos y suplencias.' : 'Se cerrarán las sesiones y se invalidarán el segundo factor y los códigos de recuperación. Al entrar con su contraseña actual, la persona deberá cambiarla y volver a configurar TOTP.' }}
                </p>
                <TField v-model="decision.reason" label="Motivo" required minlength="5" maxlength="1000" :error="decision.errors.reason" />
                <div class="flex flex-wrap gap-3">
                    <TButton type="submit" variant="danger" :loading="decision.processing">{{ action === 'baja' ? 'Confirmar baja global' : 'Confirmar restablecimiento' }}</TButton>
                    <TButton variant="secondary" @click="complete">Cancelar</TButton>
                </div>
            </form>
        </article>
    </div>
</template>
