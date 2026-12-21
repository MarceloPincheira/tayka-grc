<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import { ArrowLeft, ChevronRight, Plus, Search } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TField from '../../Design/TField.vue'
import TStatus from '../../Design/TStatus.vue'
import TaskForm from './Actions/TaskForm.vue'
import { date, methods, normalizeSearch } from './models'

type Method = keyof typeof methods
type Option = { id: number; name: string; company_id: number; company: string; method: Method }
type Cycle = Omit<Option, 'company_id'> & { starts_on: string; ends_on: string; review_on: string; closed_at: string | null; risks_count: number }
const props = defineProps<{
    cycles: Cycle[]
    options: Option[]
    template: { company_id: number; method: Method; threshold: number; criteria: string; risk_ids: number[] } | null
    today: string
}>()
const creating = ref(!!props.template)
const company = ref(props.template?.company_id ?? props.options[0]?.company_id)
const method = ref<Method>(props.template?.method ?? props.options[0]?.method)
const selected = ref<number[]>(props.template?.risk_ids ?? [])
const search = ref('')
const start = ref('')
const end = ref('')
const threshold = ref(props.template?.threshold ?? '')
const criteria = ref(props.template?.criteria ?? '')
const companies = computed(() => new Map(props.options.map(item => [item.company_id, item.company])))
const choices = computed(() => props.options.filter(item => item.company_id === company.value))
const availableMethods = computed(() => [...new Set(choices.value.map(item => item.method))])
const scenarios = computed(() => choices.value.filter(item => item.method === method.value))
const matching = computed(() => new Set(scenarios.value
    .filter(item => normalizeSearch('#' + item.id + ' ' + item.name).includes(normalizeSearch(search.value))).map(item => item.id)))
function resetScenarios() {
    if (!availableMethods.value.includes(method.value)) method.value = availableMethods.value[0]
    selected.value = []
    search.value = ''
}
function addMatches() {
    selected.value = [...new Set([...selected.value, ...matching.value])]
}
</script>

<template>
    <Head title="Ciclos de evaluación" />
    <div class="grid min-w-0 gap-5 [overflow-wrap:anywhere]">
        <Link href="/riesgos" class="inline-flex items-center gap-2 justify-self-start font-medium text-brand hover:underline">
            <ArrowLeft :size="16" aria-hidden="true" /> Matriz de riesgos
        </Link>
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-[32px] leading-10 font-extrabold">Ciclos de evaluación</h1>
                <p class="ds-description">Selecciona escenarios, revisa su tratamiento y conserva el resultado de cada período.</p>
            </div>
            <TButton v-if="options.length && !creating" @click="creating = true">
                <template #icon><Plus /></template>Nuevo ciclo
            </TButton>
            <Link v-if="creating && template" href="/riesgos/ciclos" class="font-semibold text-brand hover:underline">Cancelar</Link>
            <TButton v-else-if="creating" variant="secondary" @click="creating = false">Cancelar</TButton>
        </header>

        <section v-if="creating" class="ds-panel">
            <h2 class="ds-title">{{ template ? 'Siguiente ciclo' : 'Nuevo ciclo' }}</h2>
            <p v-if="template" class="ds-description">Se mantienen los escenarios y el criterio. Define el nuevo período para consultar sus evaluaciones.</p>
            <TaskForm class="mt-5" action="/riesgos/ciclos" submit="Crear ciclo" :disabled="!selected.length || selected.length > 500">
                <label class="grid gap-1.5 font-medium sm:col-span-2">Nombre del ciclo
                    <input class="ds-input" name="name" maxlength="255" required />
                </label>
                <label class="grid gap-1.5 font-medium">Empresa
                    <select class="ds-input" name="company_id" v-model="company" @change="resetScenarios" required>
                        <option v-for="[id, name] in companies" :key="id" :value="id">{{ name }}</option>
                    </select>
                </label>
                <label class="grid gap-1.5 font-medium">Método
                    <select class="ds-input" name="method" v-model="method" @change="resetScenarios" required>
                        <option v-for="entry in availableMethods" :key="entry" :value="entry">{{ methods[entry] }}</option>
                    </select>
                </label>
                <label class="grid gap-1.5 font-medium">Inicio del período
                    <input class="ds-input" type="date" name="starts_on" v-model="start" required />
                </label>
                <label class="grid gap-1.5 font-medium">Fin del período
                    <input class="ds-input" type="date" name="ends_on" v-model="end" :min="start" required />
                </label>
                <label class="grid content-start gap-1.5 font-medium">Próxima revisión
                    <input class="ds-input" type="date" name="review_on" :min="end" required />
                    <span class="text-xs font-normal text-muted">Elige una fecha posterior al fin del período.</span>
                </label>
                <label class="grid content-start gap-1.5 font-medium">Umbral de apetito (%)
                    <input class="ds-input" type="number" name="threshold" v-model="threshold" min="0" max="100" required />
                    <span class="text-xs font-normal text-muted">Se señalan los residuales que superen este porcentaje del máximo de su escala.</span>
                </label>
                <label class="grid gap-1.5 font-medium sm:col-span-2">Criterio de tratamiento
                    <textarea class="ds-input" name="criteria" maxlength="5000" v-model="criteria" required />
                </label>
                <fieldset class="grid min-w-0 gap-3 border-t border-line pt-4 sm:col-span-2">
                    <legend class="pr-3 font-semibold" aria-live="polite">Escenarios seleccionados · {{ selected.length }} de {{ scenarios.length }}</legend>
                    <div class="flex flex-wrap items-end gap-2">
                        <div class="w-full max-w-sm"><TField type="search" label="Buscar escenario" v-model="search" placeholder="Número o nombre"><Search /></TField></div>
                        <TButton variant="secondary" :disabled="!matching.size" @click="addMatches">Seleccionar visibles ({{ matching.size }})</TButton>
                        <TButton variant="ghost" :disabled="!selected.length" @click="selected = []">Limpiar selección</TButton>
                    </div>
                    <p v-if="selected.length > 500" class="text-danger" role="alert">Selecciona hasta 500 escenarios por ciclo.</p>
                    <ul class="max-h-64 overflow-y-auto rounded-lg border border-line">
                        <li v-for="item in scenarios" v-show="matching.has(item.id)" :key="item.id">
                            <label class="flex cursor-pointer items-center gap-3 px-3 py-2.5 hover:bg-soft">
                                <input type="checkbox" name="risk_ids[]" v-model="selected" :value="item.id" class="size-4 shrink-0 accent-brand" />
                                <span class="text-xs text-muted">#{{ item.id }}</span>{{ item.name }}
                            </label>
                        </li>
                        <li v-if="!matching.size" class="p-3 text-muted">No hay escenarios con ese nombre o número.</li>
                    </ul>
                </fieldset>
            </TaskForm>
        </section>

        <section v-else class="ds-panel">
            <h2 class="ds-title">Seguimiento</h2>
            <p v-if="!cycles.length" class="ds-description">No hay ciclos en tu alcance. {{ options.length ? 'Crea uno con los escenarios de la matriz.' : 'Para crear uno necesitas escenarios y permiso de gestión en la empresa.' }}</p>
            <Link v-for="cycle in cycles" :key="cycle.id" :href="'/riesgos/ciclos/' + cycle.id"
                class="mt-4 grid min-w-0 grid-cols-[1fr_auto] items-center gap-3 border-t border-line pt-4 md:grid-cols-[1fr_13rem_12rem_auto]">
                <div>
                    <h3 class="font-semibold text-brand hover:underline">{{ cycle.name }}</h3>
                    <p class="mt-1 text-sm text-muted">{{ cycle.company }} · {{ methods[cycle.method] }} · {{ cycle.risks_count }} {{ cycle.risks_count === 1 ? 'escenario' : 'escenarios' }}</p>
                </div>
                <p class="col-start-1 text-sm md:col-start-auto">{{ date(cycle.starts_on) }} – {{ date(cycle.ends_on) }}</p>
                <div class="col-start-1 md:col-start-auto">
                    <TStatus :tone="cycle.closed_at ? 'success' : 'info'">{{ cycle.closed_at ? 'Cerrado' : 'Abierto' }}</TStatus>
                    <p class="mt-1 text-xs" :class="cycle.review_on <= today ? 'font-semibold text-warning' : 'text-muted'">
                        {{ cycle.review_on <= today ? 'Revisión pendiente' : 'Próxima revisión' }} · {{ date(cycle.review_on) }}
                    </p>
                </div>
                <ChevronRight :size="18" class="col-start-2 row-start-1 text-brand md:col-start-auto md:row-start-auto" aria-hidden="true" />
            </Link>
        </section>
    </div>
</template>
