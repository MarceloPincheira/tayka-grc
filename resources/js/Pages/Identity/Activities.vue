<script setup lang="ts">
import { computed, ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import TButton from '../../Design/TButton.vue'
import TField from '../../Design/TField.vue'
import TStatus from '../../Design/TStatus.vue'
import SelectEntry from './SelectEntry.vue'
import { interval, nameOf, type Activity, type Directory, type Kind } from './organization'

const props = defineProps<{ data: Directory }>()
const kinds: Record<Kind, string> = { assets: 'Activo', suppliers: 'Proveedor', clients: 'Cliente' }
const roles = { responsible_id: 'R · Ejecuta', accountable_id: 'A · Responde por el resultado', consulted_id: 'C · Se consulta', informed_id: 'I · Se informa' }
const people = computed(() => props.data.people.filter(person => !person.terminated_at))
const form = useForm({
    type: 'assets' as Kind, resource_id: null as number | null, activity: '',
    responsible_id: null as number | null, accountable_id: null as number | null,
    consulted_id: null as number | null, informed_id: null as number | null,
})
const records = computed(() => props.data.resources[form.type].map(item => ({
    id: item.id, name: item.name + (item.company_id ? ' · ' + nameOf(props.data.companies, item.company_id) : ''),
})))
function describe(type: Kind, id: number) {
    const item = props.data.resources[type].find(entry => entry.id === id)
    return nameOf(props.data.resources[type], id) + (item?.company_id ? ' · ' + nameOf(props.data.companies, item.company_id) : '')
}
const panel = ref<HTMLFormElement>()
function revise(item: Activity) {
    form.clearErrors()
    form.type = item.type
    form.resource_id = item.resource_id
    form.activity = item.activity
    for (const role of Object.keys(roles) as (keyof typeof roles)[]) {
        form[role] = people.value.some(person => person.id === item[role]) ? item[role] : null
    }
    panel.value?.querySelector('select')?.focus()
}
const query = ref('')
const history = ref(false)
const visible = computed(() => props.data.raci.filter(row => (history.value || !row.ends_at) &&
    [row.activity, describe(row.type, row.resource_id)].some(text => text.toLowerCase().includes(query.value.trim().toLowerCase()))))
</script>

<template>
    <div class="grid gap-5">
        <form ref="panel" class="ds-panel grid gap-5" @submit.prevent="form.post('/organizacion/raci', { onSuccess: () => form.reset() })">
            <header>
                <h2 class="ds-title">Responsabilidades por actividad</h2>
                <p class="ds-description">Al registrar la misma actividad para el mismo elemento, se conserva el reparto anterior en el historial.</p>
            </header>
            <div class="grid gap-5 md:grid-cols-3">
                <label class="grid gap-1.5 font-medium">Inventario
                    <select v-model="form.type" class="ds-input" @change="form.resource_id = null">
                        <option v-for="(label, key) in kinds" :key="key" :value="key">{{ label }}</option>
                    </select>
                </label>
                <SelectEntry v-model="form.resource_id" label="Elemento" :options="records" />
                <TField v-model="form.activity" label="Actividad" required maxlength="255" />
            </div>
            <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-4">
                <SelectEntry v-for="(label, key) in roles" :key="key" v-model="form[key]" :label="label" :options="people" />
            </div>
            <p v-if="!records.length || !people.length" class="text-muted">Registra el elemento en Inventario y las personas en el directorio para asignar responsabilidades.</p>
            <TButton type="submit" class="justify-self-start" :loading="form.processing" :disabled="!records.length || !people.length">Guardar responsabilidades</TButton>
        </form>
        <section class="ds-panel">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-4">
                <TField v-model="query" label="Buscar por actividad o elemento" />
                <label class="flex items-center gap-2"><input v-model="history" type="checkbox" class="size-4 accent-brand">Incluir historial</label>
            </div>
            <p v-if="!visible.length" class="ds-description">No hay actividades para mostrar.</p>
            <article v-for="item in visible" :key="item.id" class="border-t border-line py-4">
                <h2 class="ds-title wrap-anywhere">#{{ item.id }} · {{ item.activity }}</h2>
                <p>{{ kinds[item.type] }} · {{ describe(item.type, item.resource_id) }}</p>
                <p class="mt-1 text-xs text-muted">{{ interval(item) }}</p>
                <dl class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div v-for="(label, key) in roles" :key="key">
                        <dt class="ds-label">{{ label }}</dt>
                        <dd class="mt-1 font-medium">{{ nameOf(data.people, item[key]) }}
                            <TStatus v-if="!item.ends_at && !people.some(person => person.id === item[key])" tone="warning">Reasignar</TStatus>
                        </dd>
                    </div>
                </dl>
                <TButton v-if="!item.ends_at" variant="secondary" class="mt-4" size="sm" @click="revise(item)">Cambiar responsables</TButton>
            </article>
        </section>
    </div>
</template>
