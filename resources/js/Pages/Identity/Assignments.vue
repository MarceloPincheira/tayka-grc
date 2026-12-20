<script setup lang="ts">
import { computed, ref } from 'vue'
import { useForm, usePage } from '@inertiajs/vue3'
import TButton from '../../Design/TButton.vue'
import TField from '../../Design/TField.vue'
import TStatus from '../../Design/TStatus.vue'
import SelectEntry from './SelectEntry.vue'
import { interval, nameOf, period, type Assignment, type Catalog, type Directory } from './organization'

const props = defineProps<{ data: Directory }>()
const kinds: Record<Catalog, string> = { areas: 'Área', positions: 'Cargo', functions: 'Función' }
const requested = new URL(usePage().url, 'https://tayka.local').searchParams.get('catalog')
const initial: Catalog = requested === 'positions' ? 'positions' : 'areas'
const entry = useForm<{ type: Catalog; name: string }>({ type: initial, name: '' })
const form = useForm({
    company_id: null as number | null, area_id: null as number | null, position_id: null as number | null,
    function_id: null as number | null, person_id: null as number | null, replaces_id: null as number | null,
    starts_at: '', ends_at: '',
})
const scope = ref<number | null>(null)
const closing = ref<number>()
const finish = useForm({})
const visible = computed(() => props.data.assignments.filter(item => !scope.value || item.company_id === scope.value))
const previous = computed(() => props.data.assignments.find(item => item.id === form.replaces_id))
const panel = ref<HTMLFormElement>()
function replace(item: Assignment) {
    closing.value = undefined
    form.reset()
    form.company_id = item.company_id
    form.area_id = item.area_id
    form.position_id = item.position_id
    form.function_id = item.function_id
    form.replaces_id = item.id
    panel.value?.scrollIntoView({ block: 'center' })
}
</script>

<template>
    <div class="grid gap-5">
        <section class="ds-panel">
            <h2 class="ds-title">Catálogos del grupo</h2>
            <form class="mt-4 grid items-end gap-5 md:grid-cols-[1fr_2fr_auto]"
                @submit.prevent="entry.post('/organizacion/catalogos', { onSuccess: () => entry.reset('name'), preserveScroll: true })">
                <label class="grid gap-1.5 font-medium">Catálogo
                    <select v-model="entry.type" class="ds-input"><option v-for="(name, key) in kinds" :key="key" :value="key">{{ name }}</option></select>
                </label>
                <TField v-model="entry.name" label="Nombre" required maxlength="255" :error="entry.errors.name" />
                <TButton type="submit" :loading="entry.processing">Añadir al catálogo</TButton>
            </form>
            <p class="mt-3 text-xs text-muted">{{ data.catalogs[entry.type].map(item => item.name).join(' · ') || 'Aún no hay registros en este catálogo.' }}</p>
        </section>
        <form ref="panel" class="ds-panel grid gap-5" @submit.prevent="form.post('/organizacion/asignaciones', { onSuccess: () => form.reset() })">
            <header>
                <h2 class="ds-title">{{ previous ? 'Sustituir a ' + nameOf(data.people, previous.person_id) : 'Asignar titular' }}</h2>
                <p class="ds-description">La empresa indica dónde se ejerce el cargo. El titular puede trabajar para varias sociedades del grupo, incluso sin empresa contratante registrada.</p>
            </header>
            <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-4">
                <SelectEntry v-model="form.company_id" label="Empresa" :options="data.companies" :disabled="!!previous" />
                <SelectEntry v-model="form.area_id" label="Área" :options="data.catalogs.areas" :disabled="!!previous" />
                <SelectEntry v-model="form.position_id" label="Cargo" :options="data.catalogs.positions" :disabled="!!previous" />
                <SelectEntry v-model="form.function_id" label="Función" :options="data.catalogs.functions" :disabled="!!previous" />
                <SelectEntry v-model="form.person_id" label="Persona" :options="data.people.filter(p => !p.terminated_at && p.id !== previous?.person_id)" />
                <label class="grid gap-1.5 font-medium">Inicio UTC · por defecto ahora<input v-model="form.starts_at" class="ds-input w-full min-w-0 font-normal" type="datetime-local"></label>
                <label class="grid gap-1.5 font-medium">Fin UTC · opcional<input v-model="form.ends_at" class="ds-input w-full min-w-0 font-normal" type="datetime-local"></label>
            </div>
            <div class="flex flex-wrap gap-3">
                <TButton type="submit" :loading="form.processing">{{ previous ? 'Confirmar cambio' : 'Guardar asignación' }}</TButton>
                <TButton v-if="previous" variant="secondary" @click="form.reset()">Cancelar</TButton>
            </div>
        </form>
        <section class="ds-panel">
            <header class="mb-3 flex flex-wrap items-center justify-between gap-3">
                <h2 class="ds-title">Historial de asignaciones</h2>
                <SelectEntry v-model="scope" label="Filtrar por empresa" :options="data.companies" empty="Todas las empresas" />
            </header>
            <p v-if="!visible.length" class="ds-description">Sin asignaciones para este filtro.</p>
            <ul class="divide-y divide-line">
                <li v-for="item in visible" :key="item.id" class="flex flex-wrap items-center justify-between gap-3 py-4">
                    <div class="grid gap-1">
                        <strong>{{ nameOf(data.people, item.person_id) }} · {{ nameOf(data.companies, item.company_id) }}</strong>
                        <p>{{ nameOf(data.catalogs.areas, item.area_id) }} · {{ nameOf(data.catalogs.positions, item.position_id) }} · {{ nameOf(data.catalogs.functions, item.function_id) }}</p>
                        <p class="text-xs text-muted">{{ interval(item) }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <TStatus :tone="period(item) === 'Vigente' ? 'success' : 'neutral'">{{ period(item) }}</TStatus>
                        <TButton v-if="period(item) === 'Vigente' && item.company_id" size="sm" variant="secondary" @click="replace(item)">Cambiar titular</TButton>
                        <TButton v-if="['Vigente','Programada'].includes(period(item)) && closing !== item.id" size="sm" variant="secondary"
                            @click="closing=item.id; form.reset()">{{ period(item) === 'Programada' ? 'Cancelar asignación' : 'Finalizar asignación' }}</TButton>
                    </div>
                    <form v-if="closing === item.id" class="grid w-full gap-3 rounded-lg bg-soft p-4"
                        @submit.prevent="finish.post('/organizacion/asignaciones/' + item.id + '/finalizar', { preserveScroll: true, onSuccess: () => { closing = undefined } })">
                        <p>Se cerrará esta asignación y se solicitará revisar los permisos de la cuenta. Se mantienen las otras asignaciones.</p>
                        <div class="flex flex-wrap gap-3">
                            <TButton variant="secondary" @click="closing=undefined">Cancelar</TButton>
                            <TButton type="submit" variant="danger" :loading="finish.processing">Confirmar cierre</TButton>
                        </div>
                    </form>
                </li>
            </ul>
        </section>
    </div>
</template>
