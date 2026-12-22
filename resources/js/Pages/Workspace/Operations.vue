<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { ArrowRight, ArrowUpRight } from 'lucide-vue-next'
import PageTitle from './Shared/PageTitle.vue'
import TButton from '../../Design/TButton.vue'
import { operationTabs as tabs } from './Operations/navigation'
import { impact } from './Operations/impact'
import type { Operations } from './Operations/types'
import Reviews from './Operations/Reviews.vue'
import RecordForm from './Operations/RecordForm.vue'
import Correction from './Operations/Correction.vue'
import { searchText } from './types'

const props = defineProps<Operations>()
const page = usePage()
const params = new URL(page.url, location.origin).searchParams
const active = ref(params.get('tab') && Object.hasOwn(tabs, params.get('tab')!) ? params.get('tab')! : 'mapa')
const company = ref(Number(params.get('company')) || 0)
const requested = params.get('origin') ?? ''
const term = ref('')
const origin = ref('')
const lessonFilter = ref('')
const labels: Record<string, string> = {
    assets: 'Activo',
    services: 'Servicio',
    processes: 'Proceso',
    suppliers: 'Proveedor',
    supplier_services: 'Servicio del proveedor',
    clients: 'Cliente',
    contracts: 'Contrato',
    integrations: 'Integración',
    risks: 'Riesgo',
    controls: 'Control',
    actions: 'Acción',
    evidence: 'Evidencia',
    incidents: 'Incidente',
    audits: 'Auditoría',
    decision: 'Aplicación',
}
const typeOf = (key: string) => key.split(':')[0]
const scope = computed(() =>
    Object.keys(props.nodes).filter(
        (k) => !company.value || !props.nodes[k].company_id || props.nodes[k].company_id === company.value
    )
)
const selected = ref(scope.value.includes(requested) ? requested : '')
const filtered = computed(() =>
    scope.value.filter((k) => searchText(labels[typeOf(k)] + ' ' + props.nodes[k].name).includes(searchText(term.value)))
)
const results = computed(() => impact(selected.value, props.edges, scope.value))
const current = computed(() => props.nodes[selected.value])
const actions = computed(() =>
    Object.entries(props.nodes)
        .filter(([k]) => k.startsWith('actions:'))
        .map(([k, n]) => ({ id: Number(k.split(':')[1]), name: n.name, company: n.company_id }))
)
const origins = computed(() =>
    Object.keys(props.nodes).filter(
        (k) => ['actions', 'incidents', 'audits'].includes(typeOf(k)) && props.nodes[k].canManage
    )
)
const foundLessons = computed(() =>
    props.lessons.filter((l) =>
        searchText(l.cause + ' ' + l.recommendation + ' ' + l.result).includes(searchText(lessonFilter.value))
    )
)
watch(company, () => {
    selected.value = ''
})
watch([active, company, selected], () => {
    const query = new URLSearchParams()
    if (active.value !== 'mapa') query.set('tab', active.value)
    if (company.value) query.set('company', String(company.value))
    if (selected.value && scope.value.includes(selected.value)) query.set('origin', selected.value)
    const url = '/operaciones' + (query.size ? '?' + query : '')
    if (url !== page.url) router.replace({ url, preserveState: true, preserveScroll: true })
})
</script>
<template>
    <PageTitle
        title="Relaciones y eficacia"
        description="Explora el impacto de un cambio y comprueba las medidas adoptadas."
    />
    <nav aria-label="Seguimiento" class="mb-5 flex flex-wrap gap-2 border-b border-line">
        <button
            v-for="(label, key) in tabs"
            :key="key"
            :aria-pressed="active === key"
            @click="active = key"
            class="border-b-2 border-transparent px-3 py-3 font-semibold text-muted aria-pressed:border-brand aria-pressed:text-brand"
        >
            {{ label }}
        </button>
    </nav>
    <div class="grid min-w-0 gap-4 wrap-anywhere">
        <div v-if="active === 'mapa'" class="grid min-w-0 gap-4 lg:grid-cols-[minmax(16rem,32%)_minmax(0,1fr)]">
            <section class="ds-panel min-w-0">
                <label class="grid gap-1">
                    Empresa
                    <select class="ds-input w-full min-w-0" v-model="company">
                        <option :value="0">Grupo · alcance visible</option>
                        <option v-for="c in companies" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                </label>
                <label class="my-3 grid gap-1">
                    Buscar origen
                    <input v-model="term" type="search" class="ds-input w-full min-w-0" placeholder="Proveedor, activo o control" />
                </label>
                <p class="mb-2 text-muted">{{ filtered.length }} registros visibles</p>
                <button
                    v-if="!filtered.length && (company || term)"
                    class="text-brand underline"
                    @click="company = 0; term = ''"
                >
                    Limpiar filtros
                </button>
                <div class="max-h-[45vh] overflow-y-auto">
                    <button
                        v-for="k in filtered"
                        :key="k"
                        @click="selected = k"
                        :aria-pressed="selected === k"
                        class="grid w-full gap-1 rounded-lg p-3 text-left hover:bg-soft aria-pressed:bg-soft"
                    >
                        <span class="text-xs text-muted">
                            {{ labels[typeOf(k)] }} · {{ companies.find((c) => c.id === nodes[k].company_id)?.name }}
                        </span>
                        <strong class="text-brand">{{ nodes[k].name }}</strong>
                    </button>
                </div>
            </section>
            <section class="ds-panel min-w-0">
                <template v-if="current && scope.includes(selected)">
                    <Link class="inline-flex items-center gap-2 text-brand" :href="current.url">
                        Abrir ficha
                        <ArrowUpRight :size="16" />
                    </Link>
                    <h2 class="ds-title mt-2">{{ current.name }}</h2>
                    <p class="text-muted">{{ current.owner }} {{ current.due }}</p>
                    <p v-if="current.expired" class="my-3 rounded-lg bg-soft p-3">
                        Una versión venció el {{ current.expired }}. El control conserva la verificación si cuenta con otro
                        respaldo suficiente.
                    </p>
                    <p v-if="current.verified !== undefined" class="my-3 rounded-lg bg-soft p-3">
                        Empresa · {{ current.verified ? 'Verificada' : 'Verificación pendiente' }} · Grupo ·
                        {{
                            current.group == null
                                ? 'Alcance parcial'
                                : current.group
                                  ? 'Verificado'
                                  : 'Verificación pendiente'
                        }}
                    </p>
                    <p class="my-3">{{ results.length }} relaciones directas e indirectas</p>
                    <article v-for="result in results" :key="result.id" class="grid gap-2 border-t border-line py-3">
                        <div class="flex flex-wrap items-center gap-2 text-xs text-muted">
                            <template v-for="node in result.path.slice(0, -1)" :key="node">
                                {{ nodes[node].name }}
                                <ArrowRight :size="14" />
                            </template>
                            {{ result.reason }}
                            <span v-if="nodes[result.id].expired">Versión vencida el {{ nodes[result.id].expired }}</span>
                        </div>
                        <button class="text-left font-semibold text-brand" @click="selected = result.id">
                            {{ labels[typeOf(result.id)] }} · {{ nodes[result.id].name }}
                        </button>
                        <p class="text-muted">
                            {{ companies.find((c) => c.id === nodes[result.id].company_id)?.name }} ·
                            {{ nodes[result.id].owner }} {{ nodes[result.id].due }}
                        </p>
                    </article>
                </template>
                <template v-else>
                    <h2 class="ds-title">Impacto de una dependencia</h2>
                    <p class="ds-description">
                        Elige un origen. Cada ruta explica el vínculo y permite continuar desde otro registro visible.
                    </p>
                </template>
            </section>
        </div>
        <template v-if="active === 'correcciones'">
            <p v-if="!failures.length" class="ds-panel">No hay pruebas aprobadas con pasos incumplidos en tu alcance.</p>
            <Correction
                v-for="item in failures"
                :key="item.id"
                :item
                :positions
                :proofs="proofs[item.company_id] ?? []"
                :actions="actions.filter((a) => a.company === item.company_id)"
            />
        </template>
        <Reviews
            v-if="active === 'revisiones'"
            :services
            :exceptions
            :overdue
            :recipients
            :decisions
            :campaigns
            :officer
            :companies
            :proofs
            :actions
        />
        <template v-if="active === 'lecciones'">
            <section class="ds-panel grid gap-3">
                <h2 class="ds-title">Lecciones aprendidas</h2>
                <label>
                    Buscar lección
                    <input class="ds-input" type="search" v-model="lessonFilter" />
                </label>
                <article v-for="lesson in foundLessons" :key="lesson.id" class="border-t border-line pt-3">
                    <Link class="font-semibold text-brand" :href="nodes[lesson.origin].url">
                        {{ nodes[lesson.origin].name }}
                    </Link>
                    <p>{{ lesson.cause }} · {{ lesson.result }}</p>
                    <p>{{ lesson.recommendation }} · {{ lesson.author }}</p>
                    <p class="text-sm text-muted">Cargo responsable al registrar la mejora · {{ lesson.responsible || 'Sin cargo consignado' }}</p>
                    <Link class="text-brand" :href="'/acciones?id=' + lesson.action">Acción #{{ lesson.action }}</Link>
                    <span v-if="lesson.prior">· Lección previa #{{ lesson.prior }}</span>
                </article>
                <p v-if="!foundLessons.length" class="text-muted">Sin lecciones coincidentes en tu alcance.</p>
                <label v-if="origins.length">
                    Registrar en un incidente, auditoría o corrección
                    <select class="ds-input" v-model="origin">
                        <option value="">Seleccionar origen</option>
                        <option v-for="k in origins" :key="k" :value="k">
                            {{ labels[typeOf(k)] }} · {{ nodes[k].name }}
                        </option>
                    </select>
                </label>
                <RecordForm
                    v-if="origin && nodes[origin]"
                    :key="origin"
                    :path="'leccion/' + origin.split(':')[1]"
                    label="Guardar lección"
                >
                    <input type="hidden" name="origin" :value="typeOf(origin)" />
                    <label>
                        Causa
                        <textarea class="ds-input" name="cause" required />
                    </label>
                    <label>
                        Resultado
                        <textarea class="ds-input" name="result" required />
                    </label>
                    <label>
                        Recomendación
                        <textarea class="ds-input" name="recommendation" required />
                    </label>
                    <label>
                        Acción de mejora
                        <select class="ds-input" name="action" required>
                            <option
                                v-for="a in actions.filter((a) => a.company === nodes[origin].company_id)"
                                :key="a.id"
                                :value="a.id"
                            >
                                {{ a.name }}
                            </option>
                        </select>
                    </label>
                    <label>
                        Lección previa
                        <select class="ds-input" name="prior">
                            <option value="">Ninguna</option>
                            <option
                                v-for="l in lessons.filter((l) => l.company === nodes[origin].company_id)"
                                :key="l.id"
                                :value="l.id"
                            >
                                #{{ l.id }} · {{ l.recommendation }}
                            </option>
                        </select>
                    </label>
                </RecordForm>
            </section>
        </template>
        <section v-if="active === 'asistencia'" class="ds-panel grid gap-3">
            <h2 class="ds-title">Sugerencias del asistente local</h2>
            <p class="text-muted">
                Solo aparecen borradores con respaldo vigente. Puedes seguir respondiendo manualmente en
                <Link href="/terceros" class="text-brand underline">Debida diligencia</Link>
                .
            </p>
            <article v-for="s in suggestions" :key="s.id" class="grid gap-3">
                <h3 class="font-semibold">{{ s.question }}</h3>
                <p v-for="source in s.sources" :key="source.type + source.id">
                    {{ source.type === 'answer' ? 'Respuesta' : 'Evidencia' }} #{{ source.id }} · {{ source.version }}
                </p>
                <RecordForm :path="'propuesta/' + s.id" label="Actualizar borrador">
                    <label class="sm:col-span-2">
                        Propuesta
                        <textarea class="ds-input" :value="s.text" name="text" required />
                    </label>
                </RecordForm>
                <RecordForm :path="'propuesta/' + s.id" label="Descartar">
                    <input type="hidden" name="text" value="" />
                </RecordForm>
                <Link :href="'/terceros?id=' + s.form" class="text-brand underline">Revisar cuestionario</Link>
            </article>
        </section>
    </div>
</template>
