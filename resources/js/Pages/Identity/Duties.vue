<script setup lang="ts">
import { computed, ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import TButton from '../../Design/TButton.vue'
import TStatus from '../../Design/TStatus.vue'
import SelectEntry from './SelectEntry.vue'
import { instant, interval, nameOf, period, type Directory, type Shift } from './organization'

const props = defineProps<{ data: Directory }>()
const severity: Record<string, string> = { baja: 'Baja', media: 'Media', alta: 'Alta', critica: 'Crítica' }
const roles = { primary_id: 'Titular', substitute_id: 'Suplente', escalation_id: 'Escalamiento' }
const contacts = computed(() => props.data.users.filter(user => props.data.eligibleContacts.includes(user.id)))
const services = computed(() => props.data.resources.services.map(item => ({
    id: item.id, name: item.name + ' · ' + nameOf(props.data.companies, item.company_id!),
})))
const form = useForm({
    service_id: null as number | null, severity: 'alta', starts_at: '', ends_at: '',
    primary_id: null as number | null, substitute_id: null as number | null, escalation_id: null as number | null,
})
const editing = ref<number>()
const replacement = useForm({
    primary_id: null as number | null, substitute_id: null as number | null, escalation_id: null as number | null,
})
function relieve(item: Shift) {
    editing.value = item.id
    replacement.clearErrors()
    for (const role of Object.keys(roles) as (keyof typeof roles)[]) {
        replacement[role] = props.data.eligibleContacts.includes(item[role]) ? item[role] : null
    }
}
const moment = ref('')
const scope = ref<number | null>(null)
const level = ref('')
const visible = computed(() => {
    const time = Date.parse(moment.value + 'Z')
    return props.data.duties.filter(row => (!scope.value || scope.value === row.service_id)
        && (!level.value || level.value === row.severity)
        && (!moment.value || (instant(row.starts_at) <= time && instant(row.ends_at!) > time)))
})
</script>

<template>
    <div class="grid gap-5">
        <form class="ds-panel grid gap-5" @submit.prevent="form.post('/organizacion/guardias', { onSuccess: () => form.reset() })">
            <header>
                <h2 class="ds-title">Registrar guardia</h2>
                <p class="ds-description">Usa la hora UTC. El turno termina en el instante en que comienza el siguiente.</p>
            </header>
            <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-4">
                <SelectEntry v-model="form.service_id" label="Servicio" :options="services" />
                <label class="grid gap-1.5 font-medium">Gravedad<select v-model="form.severity" class="ds-input"><option v-for="(label, key) in severity" :key="key" :value="key">{{ label }}</option></select></label>
                <label class="grid gap-1.5 font-medium">Inicio UTC<input v-model="form.starts_at" type="datetime-local" class="ds-input w-full min-w-0" required></label>
                <label class="grid gap-1.5 font-medium">Fin UTC<input v-model="form.ends_at" type="datetime-local" class="ds-input w-full min-w-0" required></label>
            </div>
            <div class="grid gap-5 md:grid-cols-3">
                <SelectEntry v-for="(label, key) in roles" :key="key" v-model="form[key]" :label="label" :options="contacts" />
            </div>
            <p v-if="!services.length || contacts.length < 3" class="text-muted">Se necesitan un servicio en Inventario y tres cuentas activas.</p>
            <TButton type="submit" class="justify-self-start" :loading="form.processing" :disabled="!services.length || contacts.length < 3">Guardar turno</TButton>
        </form>
        <section class="ds-panel">
            <h2 class="ds-title">Consultar turnos</h2>
            <div class="my-5 grid items-end gap-5 md:grid-cols-3">
                <SelectEntry v-model="scope" label="Filtrar por servicio" :options="services" empty="Todos los servicios" />
                <label class="grid gap-1.5 font-medium">Filtrar por gravedad
                    <select v-model="level" class="ds-input"><option value="">Todas</option><option v-for="(label, key) in severity" :key="key" :value="key">{{ label }}</option></select>
                </label>
                <label class="grid gap-1.5 font-medium">Fecha del incidente en UTC<input v-model="moment" type="datetime-local" class="ds-input w-full min-w-0"></label>
            </div>
            <p v-if="!visible.length" class="ds-description">No hay turnos que coincidan con la consulta.</p>
            <article v-for="item in visible" :key="item.id" class="border-t border-line py-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <strong class="wrap-anywhere">#{{ item.id }} · {{ nameOf(services, item.service_id) }} · {{ severity[item.severity] }}</strong>
                    <TStatus :tone="period(item) === 'Vigente' ? 'success' : 'neutral'">{{ period(item) }}</TStatus>
                </div>
                <p class="mt-2 text-xs text-muted">{{ interval(item) }}</p>
                <dl class="mt-4 grid gap-4 md:grid-cols-3">
                    <div v-for="(label, key) in roles" :key="key">
                        <dt class="ds-label">{{ label }}</dt>
                        <dd>{{ nameOf(data.users, item[key]) }}
                            <TStatus v-if="period(item) !== 'Finalizada' && !contacts.some(user => user.id === item[key])" tone="warning">Relevo pendiente</TStatus>
                        </dd>
                    </div>
                </dl>
                <template v-if="period(item) !== 'Finalizada'">
                    <TButton v-if="editing !== item.id" size="sm" variant="secondary" class="mt-4" @click="relieve(item)">Relevar contactos</TButton>
                    <form v-else class="mt-4 grid gap-4 rounded-xl bg-soft p-4"
                        @submit.prevent="replacement.post('/organizacion/guardias/' + item.id + '/relevar', { preserveScroll: true, onSuccess: () => { editing = undefined } })">
                        <p>{{ period(item) === 'Programada' ? 'El cambio se aplicará desde el inicio de este turno.' : 'El relevo comienza al confirmar y conserva los contactos del período transcurrido.' }}</p>
                        <div class="grid gap-3 md:grid-cols-3">
                            <SelectEntry v-for="(label, key) in roles" :key="key" v-model="replacement[key]" :label="label" :options="contacts" />
                        </div>
                        <p v-if="replacement.errors.primary_id" role="alert" class="text-danger">{{ replacement.errors.primary_id }}</p>
                        <div class="flex flex-wrap gap-2">
                            <TButton type="submit" :loading="replacement.processing">Confirmar relevo</TButton>
                            <TButton variant="secondary" @click="editing=undefined">Cancelar</TButton>
                        </div>
                    </form>
                </template>
            </article>
        </section>
    </div>
</template>
