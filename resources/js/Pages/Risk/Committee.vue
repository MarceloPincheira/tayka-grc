<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { CalendarDays, ClipboardList, Landmark, Plus, Search, UsersRound } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TField from '../../Design/TField.vue'
import TStatus from '../../Design/TStatus.vue'
import TProgress from '../../Design/TProgress.vue'
import TaskForm from './Actions/TaskForm.vue'
import TaskDialog from './Shared/TaskDialog.vue'
import Session from './Committee/Session.vue'
import Delegations from './Committee/Delegations.vue'
import { date, descriptions, origins as labels, normalizeSearch, title } from './models'
import { committeeRule, committeeSection, type Committee } from './Committee/committee'

const props = defineProps<Committee>()
const primary = 'inline-flex min-h-10 items-center rounded-lg bg-brand px-4 py-2 font-semibold text-on-brand hover:bg-brand-hover'
const url = new URL(usePage().url, location.origin)
const origin = url.searchParams.get('origin_type') || 'risk'
const type = ref(Object.hasOwn(props.origins, origin) ? origin : 'risk')
const initial = ref(Number(url.searchParams.get('origin_id')))
const chosenRule = ref('risk')
const available = computed(() => props.meetings.filter(m => !props.minutes.some(v => v.meeting_id === m.id)))
const pending = computed(() => props.topics.filter(t => !t.resolved_at))
const resolved = computed(() => props.topics.filter(t => t.resolved_at))
const tabs = computed(() => [
    { key: 'agenda', label: 'Agenda', icon: ClipboardList, count: pending.value.length },
    { key: 'decisiones', label: 'Decisiones', icon: Landmark, count: resolved.value.length },
    { key: 'sesiones', label: 'Sesiones y actas', icon: CalendarDays },
    { key: 'suplencias', label: 'Suplencias', icon: UsersRound },
])
const tab = ref(committeeSection(url.hash || location.hash, props.topics))
const search = ref('')
const list = computed(() => tab.value === 'agenda' ? pending.value : resolved.value)
const shown = computed(() => list.value.filter(item =>
    normalizeSearch(['#' + item.id, item.title, item.details, labels[item.origin_type], descriptions[item.status]].join(' ')).includes(normalizeSearch(search.value))))
const proposal = ref<HTMLDetailsElement>()
const proposalVersion = ref(0)
const lastVote = ref<number>()
const voting = ref<number>()
watch(() => props.topics, topics => {
    const id = voting.value
    if (!id || topics.find(t => t.id === id)?.can_vote !== false) return
    voting.value = undefined
    lastVote.value = id
    const hash = '#asunto-' + id
    if (location.hash === hash) void navigate()
    else location.hash = hash
}, { flush: 'post' })
function resetSearch() {
    search.value = ''
    document.getElementById('buscar-asunto')?.focus()
}
async function navigate() {
    const hash = location.hash
    if (hash === '#contenido') return
    tab.value = committeeSection(hash, props.topics)
    search.value = ''
    await nextTick()
    if (hash.startsWith('#asunto-') || hash === '#informes') {
        const target = document.getElementById(hash.slice(1))
        target?.focus({ preventScroll: true })
        target?.scrollIntoView({ block: 'start' })
    } else {
        window.scrollTo(0, 0)
    }
}
async function added() {
    initial.value = 0
    proposalVersion.value++
    search.value = ''
    if (proposal.value) proposal.value.open = false
    router.replace({ url: '/comite', preserveState: true, preserveScroll: true })
    await nextTick()
    document.getElementById('agenda')?.focus()
}
onMounted(() => {
    window.addEventListener('hashchange', navigate)
    if (location.hash) void navigate()
    else if (initial.value) document.getElementById('acuerdo-propuesto')?.focus()
})
onUnmounted(() => window.removeEventListener('hashchange', navigate))
</script>

<template>
    <Head title="Comité" />
    <div class="grid min-w-0 gap-5 [overflow-wrap:anywhere]">
        <header>
            <h1 class="text-[32px] leading-10 font-extrabold">Comité de seguridad</h1>
            <nav class="mt-3 grid grid-cols-2 gap-x-2 border-b border-line sm:flex sm:flex-wrap sm:gap-x-5" aria-label="Secciones del comité">
                <a v-for="item in tabs" :key="item.key" :href="'#' + item.key" :aria-current="tab === item.key ? 'page' : undefined"
                    class="flex items-center gap-1.5 border-b-2 py-3 font-semibold"
                    :class="tab === item.key ? 'border-brand text-brand' : 'border-transparent text-muted hover:text-ink'">
                    <component :is="item.icon" :size="16" class="shrink-0" aria-hidden="true" />{{ item.label }}
                    <span v-if="item.count !== undefined" class="rounded-full bg-white px-2 py-0.5 text-xs tabular-nums">{{ item.count }}</span>
                </a>
            </nav>
        </header>
        <section v-if="tab === 'agenda' && (officer || member)" class="flex flex-wrap items-center gap-x-5 gap-y-3">
            <details v-if="officer" ref="proposal" class="group min-w-0 open:w-full" name="editar-comite" :open="!!initial">
                <summary class="inline-flex min-h-10 list-none items-center gap-2 rounded-lg bg-brand px-4 py-2 font-semibold text-on-brand hover:bg-brand-hover">
                    <Plus :size="16" aria-hidden="true" class="group-open:rotate-45" />
                    <span class="group-open:hidden">Añadir asunto</span><span class="hidden group-open:inline">Cerrar formulario</span>
                </summary>
                <TaskForm class="ds-panel mt-4" action="/comite/asuntos" submit="Incorporar a la agenda" @saved="added" :key="proposalVersion">
                    <label class="grid gap-1.5 font-medium">Origen
                        <select name="origin_type" v-model="type" class="ds-input">
                            <option v-for="(_, key) in origins" :key="key" :value="key">{{ labels[key] }}</option>
                        </select>
                    </label>
                    <label class="grid gap-1.5 font-medium">Registro
                        <select name="origin_id" class="ds-input min-w-0" :value="type === origin && initial ? initial : ''" required :key="type">
                            <option value="">{{ origins[type]?.length ? 'Selecciona un registro' : 'Sin registros disponibles' }}</option>
                            <option v-for="o in origins[type]" :key="o.id" :value="o.id">#{{ o.id }} · {{ o.name }}</option>
                        </select>
                    </label>
                    <label class="grid gap-1.5 font-medium sm:col-span-2">Acuerdo propuesto
                        <input id="acuerdo-propuesto" name="title" class="ds-input" required maxlength="255" />
                    </label>
                </TaskForm>
            </details>
            <details name="editar-comite" class="min-w-0 open:w-full" v-if="officer && origins.action?.length">
                <summary class="font-semibold text-brand">Propuestas para seguimiento · {{ origins.action.length }}</summary>
                <div class="ds-panel mt-3 max-h-80 overflow-y-auto">
                    <div v-for="a in origins.action" :key="a.id" class="flex flex-wrap items-center gap-3 border-t border-line py-3 first:border-t-0 first:pt-0">
                        <Link :href="'/acciones?id=' + a.id" class="font-medium text-brand">{{ a.name }}</Link>
                        <span>{{ a.owner }}</span>
                        <TProgress :value="a.progress" class="w-28" :label="a.name" />
                        <span>{{ date(a.due_on) }}</span>
                        <TStatus v-if="a.due_on < currentTime.slice(0, 10)" tone="danger">Vencida</TStatus>
                        <TaskForm compact action="/comite/asuntos" submit="Añadir a la agenda" @saved="search = ''">
                            <input type="hidden" name="origin_type" value="action" /><input type="hidden" name="origin_id" :value="a.id" />
                            <input type="hidden" name="title" :value="('Seguimiento · ' + a.name).slice(0,255)" />
                        </TaskForm>
                    </div>
                </div>
            </details>
            <details name="editar-comite" class="min-w-0 open:w-full" v-if="member">
                <summary class="font-semibold text-brand">Configurar quórum y mayoría por tipo</summary>
                <p class="ds-description">Las reglas afectan las próximas votaciones. Las suplencias de emergencia exigen unanimidad.</p>
                <TaskForm class="ds-panel mt-4" action="/comite/reglas" submit="Guardar regla">
                    <label class="grid gap-1.5 font-medium sm:col-span-2">Tipo de acuerdo
                        <select class="ds-input" name="origin_type" v-model="chosenRule">
                            <option v-for="key in types" :key="key" :value="key">{{ labels[key] }}</option>
                        </select>
                    </label>
                    <label class="grid gap-1.5 font-medium">Quórum
                        <input :key="chosenRule" type="number" class="ds-input" name="quorum" min="1" :max="members.length" :value="rules[chosenRule]?.quorum" required />
                    </label>
                    <label class="grid gap-1.5 font-medium">Mayoría (% de votos emitidos)
                        <input :key="chosenRule" type="number" class="ds-input" name="majority" min="51" max="100" :value="rules[chosenRule]?.majority" required />
                    </label>
                </TaskForm>
            </details>
        </section>
        <template v-if="tab === 'agenda' || tab === 'decisiones'">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 :id="tab" tabindex="-1" class="font-display text-2xl font-bold">{{ tab === 'agenda' ? 'Agenda y votaciones' : 'Decisiones y seguimiento' }}</h2>
                <div v-if="list.length" class="flex w-full flex-wrap items-end gap-2 sm:w-auto">
                    <div class="min-w-0 grow sm:w-72">
                        <TField id="buscar-asunto" v-model="search" label="Buscar asunto" placeholder="Título, número, origen o estado">
                            <template #icon><Search /></template>
                        </TField>
                    </div>
                    <TButton v-if="search" variant="ghost" @click="resetSearch">Limpiar</TButton>
                </div>
            </div>
            <p v-if="!list.length" class="ds-panel text-muted">{{ tab === 'agenda' ? 'No hay asuntos pendientes de decisión.' : 'Aquí aparecerán los resultados de las votaciones y las acciones vinculadas.' }}</p>
            <p v-if="search" role="status" class="text-muted">{{ shown.length ? shown.length + ' de ' + list.length + ' asuntos' : 'Sin coincidencias. Prueba otro término o limpia la búsqueda.' }}</p>
            <article v-for="t in shown" :key="t.id" :id="'asunto-' + t.id" tabindex="-1" class="ds-panel grid scroll-mt-4 gap-3 target:ring-2 target:ring-brand">
                <div class="flex flex-wrap items-center gap-3">
                    <TStatus :tone="t.status === 'aprobado' ? 'success' : ['rechazado', 'no_activada'].includes(t.status) ? 'danger' : t.status === 'pendiente_criterio' ? 'warning' : 'info'">
                        {{ descriptions[t.status] }}
                    </TStatus>
                    <span class="text-xs text-muted">Asunto #{{ t.id }} · {{ labels[t.origin_type] }} #{{ t.origin_id }}</span>
                    <strong v-if="t.urgent">Urgente</strong>
                    <span v-if="t.meeting_id">{{ title(meetings,t.meeting_id) }}</span>
                </div>
                <h3 class="ds-title">{{ t.title }}</h3>
                <p v-if="t.details" class="whitespace-pre-wrap text-muted">{{ t.details }}</p>
                <p v-if="t.status === 'pendiente_criterio'" class="rounded-lg bg-warning-soft p-3 text-warning">La persona propuesta integra el comité. Queda pendiente decidir cómo computar su voto. Se mantiene la unanimidad y la suplencia sigue sin activarse.</p>
                <p v-if="t.status === 'no_activada'" class="text-danger">Se conserva la votación. Al resolverla, la designación, las cuentas o el período ya no cumplían los requisitos de la suplencia.</p>
                <p v-if="t.deadline && !t.resolved_at"><strong>Plazo {{ date(t.deadline) }} UTC</strong> · Quórum {{ t.quorum }} de {{ t.electorate?.length }} · Mayoría {{ t.majority }} %</p>
                <div v-if="(officer && ['agenda', 'postergado'].includes(t.status)) || (t.status === 'agenda' && committeeRule(t.origin_type) === 'privilege')"
                    class="flex flex-wrap items-center gap-x-5 gap-y-3 border-t border-line pt-3">
                    <details name="editar-comite" class="min-w-0 open:w-full" v-if="t.status === 'agenda'">
                        <summary :class="primary">Preparar votación</summary>
                        <TaskForm class="mt-3" :action="'/comite/asuntos/' + t.id + '/abrir'" submit="Abrir votación y avisar">
                            <label class="grid gap-1.5 font-medium">Sesión
                                <select class="ds-input min-w-0" name="meeting_id" :value="t.meeting_id ?? ''">
                                    <option value="">Urgente fuera de sesión</option>
                                    <option v-for="m in available" :key="m.id" :value="m.id">{{ m.name }}</option>
                                </select>
                            </label>
                            <label class="grid gap-1.5 font-medium">Plazo de votación (UTC)
                                <input class="ds-input min-w-0" required type="datetime-local" name="deadline" />
                            </label>
                            <p v-if="rules[committeeRule(t.origin_type)]" class="sm:col-span-2">Quórum {{ rules[committeeRule(t.origin_type)].quorum }} · Mayoría {{ rules[committeeRule(t.origin_type)].majority }} %</p>
                            <template v-else>
                                <label class="grid gap-1.5 font-medium">Quórum de {{ members.length }} integrantes
                                    <input name="quorum" class="ds-input" type="number" required min="1" :max="members.length" />
                                </label>
                                <label class="grid gap-1.5 font-medium">Mayoría (% de votos emitidos)
                                    <input name="majority" class="ds-input" type="number" required min="51" max="100" />
                                </label>
                            </template>
                        </TaskForm>
                    </details>
                    <TaskDialog v-if="officer && committeeRule(t.origin_type) !== 'privilege'" :primary="t.status === 'postergado'" title="Editar asunto o asignar sesión" v-slot="{ saved }">
                        <TaskForm :action="'/comite/asuntos/' + t.id + '/editar'" submit="Guardar en agenda" @saved="saved">
                            <label class="grid gap-1.5 font-medium">Acuerdo
                                <input name="title" class="ds-input" :value="t.title" maxlength="255" required />
                            </label>
                            <label class="grid gap-1.5 font-medium">Sesión
                                <select class="ds-input min-w-0" name="meeting_id" :value="t.meeting_id ?? ''">
                                    <option value="">Próxima agenda</option>
                                    <option v-for="m in available" :key="m.id" :value="m.id">{{ m.name }}</option>
                                </select>
                            </label>
                        </TaskForm>
                    </TaskDialog>
                    <TaskForm v-if="officer && t.status === 'agenda'" class="sm:ml-auto" compact :action="'/comite/asuntos/' + t.id + '/postergar'" submit="Postergar" />
                </div>
                <details v-if="t.can_vote" name="editar-comite">
                    <summary :class="primary">Emitir mi voto</summary>
                    <TaskForm class="mt-3" :action="'/comite/asuntos/' + t.id + '/votar'" submit="Registrar voto definitivo" @busy="voting = $event ? t.id : undefined">
                        <label class="grid gap-1.5 font-medium">Mi voto
                            <select class="ds-input" name="vote" required>
                                <option value="">Selecciona una opción</option><option value="si">A favor</option><option value="no">En contra</option><option value="abstencion">Abstención</option>
                            </select>
                        </label>
                    </TaskForm>
                </details>
                <p v-if="lastVote === t.id" role="status" class="font-medium text-success">
                    Voto registrado. {{ t.resolved_at ? 'La votación ha terminado.' : 'La votación sigue abierta.' }}
                </p>
                <template v-if="t.resolved_at">
                    <p>Decisión del {{ date(t.resolved_at) }} UTC</p>
                    <p v-if="t.snapshot" class="tabular-nums">Residual al decidir · {{ t.snapshot.residual?.score ?? 'Sin evaluar' }} ({{ date(t.snapshot.residual?.assessed_on) }}) · Actual {{ t.current?.residual?.score ?? 'Sin evaluar' }} ({{ date(t.current?.residual?.assessed_on) }})</p>
                    <p v-if="t.current?.owner">Cargo propietario al decidir · {{ t.snapshot?.owner ?? 'Sin registro histórico' }} · Actual · {{ t.current.owner }}</p>
                    <div v-for="a in t.actions" :key="a.id" class="flex flex-wrap items-center gap-3">
                        <Link :href="'/acciones?id=' + a.id" class="font-semibold text-brand hover:underline">{{ a.name }}</Link> {{ a.owner }} · {{ date(a.due_on) }} <TProgress class="w-32" :value="a.progress" :label="a.name" />
                    </div>
                    <Link v-if="officer && t.status === 'aprobado'" :class="[primary, 'justify-self-start']" :href="'/acciones?origin_type=topic&origin_id=' + t.id">Crear acción del acuerdo</Link>
                    <details class="border-t border-line pt-3">
                        <summary class="font-semibold text-brand">Votos registrados · {{ t.votes?.length ?? 0 }}</summary>
                        <p v-if="t.deadline" class="mt-3">Plazo {{ date(t.deadline) }} UTC · Quórum {{ t.quorum }} de {{ t.electorate?.length }} · Mayoría {{ t.majority }} %</p>
                        <ul class="mt-3 grid gap-1 rounded-lg bg-soft p-3">
                            <li v-for="v in t.votes" :key="v.user_id">{{ title(users, v.user_id) }} · {{ descriptions[v.vote] }} · {{ date(v.created_at) }}</li>
                            <li v-if="!t.votes?.length">Sin votos registrados.</li>
                        </ul>
                    </details>
                </template>
            </article>
        </template>
        <template v-else-if="tab === 'sesiones'">
            <h2 class="text-2xl font-bold" id="sesiones">Sesiones y actas</h2>
            <details v-if="officer" :key="meetings.length" name="editar-comite" class="ds-panel">
                <summary class="font-semibold text-brand">Crear sesión</summary>
                <p class="ds-description">Se añadirán los asuntos en agenda o postergados que todavía no tengan sesión.</p>
                <TaskForm class="mt-4" action="/comite/sesiones" submit="Crear sesión con pendientes">
                    <label class="grid gap-1.5 font-medium">Nombre de la sesión<input class="ds-input" name="name" required maxlength="255" /></label>
                    <label class="grid gap-1.5 font-medium">Inicio (UTC)<input class="ds-input min-w-0" required type="datetime-local" name="starts_at" /></label>
                </TaskForm>
            </details>
            <p v-if="!meetings.length" class="ds-panel text-muted">Todavía no hay sesiones. Cada sesión reunirá sus asuntos y las versiones del acta.</p>
            <Session v-for="m in meetings" :key="m.id" :meeting="m" :minutes="minutes.filter(v => v.meeting_id === m.id)" :committee="props" />
        </template>
        <Delegations v-else :committee="props" />
    </div>
</template>
