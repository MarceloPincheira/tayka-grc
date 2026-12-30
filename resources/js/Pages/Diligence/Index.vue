<script setup lang="ts">
import { computed, nextTick, onMounted, ref } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { ArrowLeft, ClipboardCheck, FileQuestion, Package, Plus, Search } from 'lucide-vue-next'
import { questionnaireStep } from '../../priorities'
import TField from '../../Design/TField.vue'
import TButton from '../../Design/TButton.vue'
import TStatus from '../../Design/TStatus.vue'
import TProgress from '../../Design/TProgress.vue'
import TSortHeader from '../../Design/TSortHeader.vue'
import { useTableSort } from '../../Design/tableSort'
import TaskForm from '../Risk/Actions/TaskForm.vue'
import RenameTitle from '../Risk/Shared/RenameTitle.vue'
import { date, normalizeSearch } from '../Risk/models'
import { directions, questionnaireTarget, type PageData } from './types'
import ResponseEditor from './Components/ResponseEditor.vue'
import Packages from './Components/Packages.vue'

const props = defineProps<PageData>()
const active = computed(() => props.records.find(row => row.id === Number(props.selected)))
const page = usePage()
const current = new URL(page.url, 'https://tayka.local')
const hash = ref(current.hash || location.hash)
const target = computed(() => questionnaireTarget(hash.value, props.answers ?? [], active.value?.reviewed_at ? props.packages : []))
const requested = target.value.anchor !== undefined ? target.value.tab : current.searchParams.get('tab') ?? hash.value.slice(1)
const tab = ref(requested === 'revision' || (requested === 'entregas' && active.value?.reviewed_at) ? requested : 'respuestas')
const tabs = computed(() => [
    { key: 'respuestas', label: 'Respuestas', icon: FileQuestion },
    { key: 'revision', label: 'Revisión', icon: ClipboardCheck },
    ...(active.value?.reviewed_at ? [{ key: 'entregas', label: 'Entregas', icon: Package }] : []),
])
function navigate(key: string) {
    if (!active.value) return
    hash.value = ''
    tab.value = key
    const url = '/terceros?id=' + active.value.id + (key === 'respuestas' ? '' : '&tab=' + key)
    if (page.url !== url) router.replace({ url, preserveState: true, preserveScroll: true })
}
const creating = ref(false)
const busy = ref(false)
const progress = ref('')
const packageId = ref<number | ''>('')
const shipments = computed(() => (props.packages ?? []).filter(p => p.repeatable && p.sent_at)
    .sort((a, b) => Date.parse(b.sent_at!) - Date.parse(a.sent_at!) || b.id - a.id))
const filter = ref('')
const direction = ref('')
const search = ref('')
const filtered = computed(() => props.records.filter(r => (!direction.value || r.direction === direction.value)
    && (!progress.value || !!r.reviewed_at === (progress.value === 'revisado'))
    && normalizeSearch([r.id, r.title, r.recipient, r.company, r.scope].join(' ')).includes(normalizeSearch(search.value))))
const order = useTableSort(() => filtered.value, {
    questionnaire: item => [item.title, item.id],
    recipient: item => [item.recipient, item.company],
    scope: item => [item.scope, item.period_from, item.period_until],
    state: item => !!item.reviewed_at,
})
const answered = computed(() => props.answers?.filter(a => a.answered_at).length ?? 0)
const step = computed(() => active.value ? questionnaireStep(!!active.value.reviewed_at, answered.value, props.answers.length) : null)
function nextStep() {
    if (!step.value) return
    if (step.value.tab === 'respuestas') {
        filter.value = 'pendiente'
        query.value = ''
    }
    navigate(step.value.tab)
    nextTick(() => document.getElementById('tareas-cuestionario')?.focus())
}
const canRepeat = computed(() => props.companies.some(c => c.id === active.value?.company_id))
const query = ref('')
const shown = computed(() => props.answers.filter(a =>
    (!filter.value || a.comparison === filter.value || (filter.value === 'pendiente' && !a.answered_at) || (filter.value === 'revalidar' && a.stale.length))
    && normalizeSearch([a.code, a.question, a.owner, a.area].join(' ')).includes(normalizeSearch(query.value))))
const shownIds = computed(() => new Set(shown.value.map(item => item.id)))
const firstPending = computed(() => query.value || filter.value
    ? shown.value.find(a => a.editable && !a.answered_at)?.id
    : target.value.editor)

function focusTarget() {
    const anchor = target.value.anchor
    if (anchor === undefined || !active.value) return
    const item = document.getElementById(anchor ?? 'destino-no-disponible')
    item?.focus({ preventScroll: true })
    item?.scrollIntoView({ block: 'start' })
}
onMounted(focusTarget)

// Al crear una versión, el formulario conserva el control hasta emitir «saved».
function followLink(deliveryId?: number) {
    filter.value = ''
    query.value = ''
    hash.value = deliveryId ? '#entrega-' + deliveryId : ''
    tab.value = deliveryId && active.value?.reviewed_at ? 'entregas' : 'respuestas'
    creating.value = false
    busy.value = false
    if (deliveryId) void nextTick(focusTarget)
}

async function toggleForm(open: boolean, created = false, source: number | '' = '') {
    if (busy.value && !created) return
    creating.value = open
    packageId.value = source
    if (created) {
        filter.value = ''
        query.value = ''
        hash.value = ''
        tab.value = 'respuestas'
        busy.value = false
    }
    await nextTick()
    document.getElementById(open ? 'titulo-cuestionario' : created ? 'nombre-cuestionario' : 'crear-cuestionario')?.focus()
}
async function resetSearch() {
    search.value = ''
    direction.value = ''
    progress.value = ''
    await nextTick()
    document.getElementById('buscar-cuestionario')?.focus()
}
</script>
<template>
    <Head :title="active?.title ?? 'Debida diligencia'" />
    <div class="grid min-w-0 grid-cols-1 gap-5 wrap-anywhere">
        <Link v-if="active" href="/terceros" preserve-state @success="followLink()" class="inline-flex items-center gap-2 font-semibold text-brand">
            <ArrowLeft :size="16" aria-hidden="true" /> Debida diligencia
        </Link>
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p v-if="active" class="mb-1 font-semibold text-brand">{{ active.company }} · {{ active.recipient }} · #{{ active.id }}</p>
                <h1 id="nombre-cuestionario" tabindex="-1" class="text-[32px] leading-10 font-extrabold">{{ active?.title ?? 'Debida diligencia' }}</h1>
                <p v-if="active" class="ds-description">{{ directions[active.direction] }} · {{ active.scope }} · {{ date(active.period_from) }} – {{ date(active.period_until) }}</p>
                <p v-else class="ds-description">Cuestionarios recibidos, solicitudes a terceros y entregas autorizadas.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <TStatus v-if="active && !creating" :tone="active.reviewed_at?'success':'info'">{{active.reviewed_at?'Revisado':'En preparación'}}</TStatus>
                <RenameTitle v-if="active && !creating && manage && !active.reviewed_at" :key="active.id" :name="active.title" :action="'/terceros/' + active.id + '/titulo'" />
                <TButton v-if="!creating && step && (tab!==step.tab || (tab==='respuestas' && filter!=='pendiente'))" @click="nextStep">{{ step.label }}</TButton>
                <TButton id="crear-cuestionario" :variant="active?'secondary':'primary'" v-if="!creating && (active ? canRepeat : companies.length)" @click="toggleForm(true)">
                <template #icon><Plus /></template>{{ active ? 'Preparar nueva versión' : 'Crear cuestionario' }}
                </TButton>
            </div>
        </header>
        <section v-if="creating" class="ds-panel grid grid-cols-1 gap-4" @keydown.esc="toggleForm(false)">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="ds-title">{{ active ? 'Nueva versión desde el cuestionario #' + active.id : 'Nuevo cuestionario' }}</h2>
                <TButton size="sm" variant="ghost" :disabled="busy" @click="toggleForm(false)">Cancelar</TButton>
            </div>
            <TaskForm action="/terceros" submit="Crear borrador" @busy="busy = $event" @saved="toggleForm(false, true)">
                <input v-if="active" type="hidden" name="previous_id" :value="active.id" />
                <label v-if="active && shipments.length" class="grid min-w-0 gap-1.5 font-medium sm:col-span-2">Origen del borrador
                    <select v-model="packageId" name="package_id" class="ds-input w-full min-w-0">
                        <option value="">Cuestionario completo</option>
                        <option v-for="(p, i) in shipments" :value="p.id" :key="p.id">
                            {{ i === 0 ? 'Última entrega' : 'Entrega' }} #{{ p.id }} · {{ date(p.sent_at) }} UTC · Perfil #{{ p.profile_id }}
                        </option>
                    </select>
                    <span v-if="packageId" class="text-xs font-normal text-muted">Se recuperan las preguntas incluidas, el texto entregado y las referencias autorizadas del paquete. Revisa los respaldos y confirma de nuevo cada respuesta. El borrador no envía archivos.</span>
                </label>
                <label class="grid gap-1.5 font-medium">Título<input id="titulo-cuestionario" class="ds-input" name="title" maxlength="255" required :value="active?.title" /></label>
                <label class="grid gap-1.5 font-medium">Empresa
                    <select class="ds-input min-w-0" name="company_id" required>
                        <option v-for="c in companies.filter(c => !active || c.id === active.company_id)" :value="c.id" :key="c.id">{{ c.name }}</option>
                    </select>
                </label>
                <label class="grid gap-1.5 font-medium">Tipo de cuestionario
                    <select class="ds-input" name="direction" required>
                        <template v-for="(label,key) in directions" :key="key">
                            <option v-if="!active || active.direction === key" :value="key">{{ label }}</option>
                        </template>
                    </select>
                </label>
                <label class="grid gap-1.5 font-medium">Tercero<input class="ds-input" name="recipient" maxlength="255" :value="active?.recipient" :readonly="!!active" required /></label>
                <label class="grid gap-1.5 font-medium sm:col-span-2">Alcance<input class="ds-input" name="scope" maxlength="255" :key="packageId" :readonly="!!packageId" :value="active?.scope" required /></label>
                <label class="grid gap-1.5 font-medium">Inicio del período<input class="ds-input min-w-0" name="period_from" type="date" :value="active?.period_from" required /></label>
                <label class="grid gap-1.5 font-medium">Fin del período<input class="ds-input min-w-0" name="period_until" type="date" :value="active?.period_until" required /></label>
                <label v-show="!packageId" class="grid gap-1.5 font-medium sm:col-span-2">Preguntas · Una por línea
                    <textarea name="questions" class="ds-input h-auto py-2" rows="6" :disabled="!!packageId" :required="!active" maxlength="100000" placeholder="A01 | ¿Qué controles de acceso se aplican?" />
                    <span class="text-xs font-normal text-muted">Usa el mismo código en las versiones siguientes. {{ active ? 'Deja el campo vacío para copiar todas las preguntas y recuperar sus respuestas como borradores.' : 'Separa el código y la pregunta con una barra vertical.' }}</span>
                </label>
            </TaskForm>
        </section>
        <section v-if="!active" v-show="!creating" class="ds-panel @container grid grid-cols-1 gap-4">
            <div v-if="records.length" class="grid min-w-0 grid-cols-1 items-end gap-4 @2xl:grid-cols-[2fr_1.4fr_1fr]">
                <TField id="buscar-cuestionario" label="Buscar" type="search" v-model="search" placeholder="Título, empresa o tercero"><template #icon><Search /></template></TField>
                <label class="grid min-w-0 gap-1.5 font-medium">Tipo de cuestionario
                    <select class="ds-input w-full min-w-0 font-normal" v-model="direction"><option value="">Todos</option>
                        <option v-for="(label,key) in directions" :key="key" :value="key">{{ label }}</option>
                    </select>
                </label>
                <label class="grid min-w-0 gap-1.5 font-medium">Estado
                    <select class="ds-input min-w-0 font-normal" v-model="progress">
                        <option value="">Todos</option><option value="borrador">En preparación</option><option value="revisado">Revisado</option>
                    </select>
                </label>
            </div>
            <div v-if="records.length" class="flex flex-wrap items-center justify-between gap-2">
                <p role="status" class="text-muted">{{ filtered.length }} de {{ records.length }} cuestionarios visibles</p>
                <TButton v-if="direction || search || progress" size="sm" variant="ghost" @click="resetSearch">Limpiar filtros</TButton>
            </div>
            <p v-if="!filtered.length" class="rounded-lg bg-soft p-4 text-muted">
                {{ records.length ? 'Sin coincidencias. Prueba otro término o limpia los filtros.' : 'Aún no hay cuestionarios en tu alcance.' }}
                <span v-if="!records.length && companies.length">Crea un cuestionario para registrar las preguntas recibidas o las que solicitas a un tercero.</span>
            </p>
            <div v-else>
                <div class="flex flex-wrap gap-x-4 gap-y-1 rounded-lg bg-soft px-3 py-2 text-xs font-semibold text-muted @3xl:grid @3xl:grid-cols-[2fr_1.5fr_1.3fr_9rem]">
                    <TSortHeader as="div" :order column="questionnaire" label="Cuestionario" />
                    <TSortHeader as="div" :order column="recipient" label="Tercero y empresa" />
                    <TSortHeader as="div" :order column="scope" label="Alcance y período" />
                    <TSortHeader as="div" :order column="state" label="Estado" class="@3xl:justify-self-end" />
                </div>
                <Link v-for="item in order.rows.value" :key="item.id" :href="'/terceros?id=' + item.id" preserve-state @success="followLink()"
                    class="grid grid-cols-1 items-center gap-2 border-t border-line py-4 wrap-anywhere hover:bg-soft @3xl:grid-cols-[2fr_1.5fr_1.3fr_9rem] @3xl:gap-4 @3xl:px-3">
                    <div>
                        <h2 class="font-bold text-brand">{{ item.title }}</h2>
                        <p class="mt-1 text-xs text-muted">#{{ item.id }} · {{ directions[item.direction] }}</p>
                    </div>
                    <div>
                        <p>{{ item.recipient }}</p>
                        <p class="mt-1 text-xs text-muted">{{ item.company }}</p>
                    </div>
                    <div>
                        <p>{{ item.scope }}</p>
                        <p class="mt-1 text-xs text-muted">{{ date(item.period_from) }} – {{ date(item.period_until) }}</p>
                    </div>
                    <TStatus class="justify-self-start @3xl:justify-self-end" :tone="item.reviewed_at ? 'success' : 'info'">{{ item.reviewed_at ? 'Revisado' : 'En preparación' }}</TStatus>
                </Link>
            </div>
        </section>
        <div v-else v-show="!creating" :key="active.id" class="grid min-w-0 grid-cols-1 gap-4">
            <nav id="tareas-cuestionario" tabindex="-1" class="flex flex-wrap gap-x-4 border-b border-line" aria-label="Cuestionario">
                <button v-for="item in tabs" :key="item.key" :aria-current="tab === item.key ? 'page' : undefined"
                    class="flex items-center gap-1.5 border-b-2 py-3 font-semibold"
                    :class="tab === item.key ? 'border-brand text-brand' : 'border-transparent text-muted hover:text-ink'"
                    @click="navigate(item.key)">
                    <component :is="item.icon" :size="16" aria-hidden="true" />{{ item.label }}
                </button>
            </nav>
            <p v-if="target.anchor === null" id="destino-no-disponible" tabindex="-1" role="status" class="scroll-mt-24 rounded-lg bg-warning-soft p-3 text-warning">
                {{ target.tab === 'entregas' ? 'La entrega' : 'La pregunta' }} del enlace ya no está disponible en este cuestionario.
            </p>
            <section v-if="tab !== 'entregas' || alerts.length || active.previous_id" class="ds-panel grid grid-cols-1 gap-3">
                <div v-if="tab !== 'entregas'" class="flex flex-wrap items-center justify-between gap-4">
                    <h2 class="ds-title">Respuestas confirmadas · {{ answered }} de {{ answers.length }}</h2>
                    <TProgress v-if="answers.length" class="w-52" label="Preguntas respondidas" :value="100 * answered / answers.length" />
                </div>
                <Link v-if="active.previous_id && records.some(r => r.id === active?.previous_id)" :href="'/terceros?id=' + active.previous_id"
                    preserve-state @success="followLink()" class="font-semibold text-brand">
                    Ver versión anterior #{{ active.previous_id }}
                </Link>
                <div v-for="alert in alerts" :key="alert.package_id + '-' + alert.version_id" class="rounded-lg bg-warning-soft p-3 text-warning">
                    Cambió el respaldo #{{ alert.version_id }} que recibió {{ alert.recipient }} el {{ date(alert.sent_at) }}.
                    <Link :href="'/terceros?id=' + alert.questionnaire_id + '&tab=entregas#entrega-' + alert.package_id"
                        preserve-state @success="followLink(alert.package_id)" class="font-semibold underline">Ver entrega #{{ alert.package_id }}</Link>
                </div>
                <div v-if="tab === 'respuestas' && answers.length > 1" class="grid grid-cols-1 items-end gap-4 sm:grid-cols-[2fr_1fr]">
                    <TField v-model="query" type="search" label="Buscar pregunta" placeholder="Código, pregunta, área o cargo"><template #icon><Search /></template></TField>
                    <label class="grid min-w-0 gap-1.5 font-medium">Filtrar preguntas
                        <select class="ds-input min-w-0 font-normal" v-model="filter">
                            <option value="">Todas</option><option value="pendiente">Sin confirmar</option><option value="revalidar">Revalidar respaldo</option>
                            <option value="igual">Iguales</option><option value="nueva">Nuevas</option><option value="modificada">Modificadas</option>
                        </select>
                    </label>
                </div>
                <div v-if="tab === 'respuestas' && (query || filter)" class="flex flex-wrap items-center justify-between gap-2">
                    <p role="status" class="text-muted">{{ shown.length ? shown.length + ' de ' + answers.length + ' preguntas visibles' : 'Sin coincidencias.' }}</p>
                    <TButton variant="ghost" size="sm" @click="query = ''; filter = ''">Limpiar filtros</TButton>
                </div>
            </section>
            <div v-show="tab === 'respuestas'" class="grid min-w-0 grid-cols-1 gap-4">
                <ResponseEditor v-for="a in answers" :key="a.id" v-show="shownIds.has(a.id)" :item="a" :page="props" :record="active" :initial="a.id === firstPending" />
            </div>
            <section v-show="tab === 'revision'" id="revision" class="ds-panel grid gap-4">
                <h2 class="ds-title">Revisión del conjunto</h2>
                <div v-if="!active.reviewed_at && answered < answers.length" class="flex flex-wrap items-center gap-3 text-muted">
                    Pendientes de confirmación · {{ answers.length - answered }}
                    <TButton variant="secondary" @click="query = ''; filter = 'pendiente'; navigate('respuestas')">Ver pendientes</TButton>
                </div>
                <div v-for="(group,i) in discrepancies" :key="i" class="rounded-lg bg-warning-soft p-4 text-warning">
                    <h3 class="font-bold">Diferencias en {{ group[0].metric }}</h3>
                    <p v-for="metric in group" :key="metric.id">Cuestionario #{{ metric.questionnaire_id }} · {{ metric.code }} · {{ metric.value }}</p>
                </div>
                <template v-if="active.reviewed_at">
                    <TStatus class="justify-self-start" tone="success">Revisado el {{ date(active.reviewed_at) }} UTC</TStatus>
                    <p v-if="clarification" class="whitespace-pre-wrap">{{ clarification }}</p>
                </template>
                <TaskForm v-else-if="officer && answers.length && answered === answers.length" :action="'/terceros/' + active.id + '/revisar'" submit="Confirmar revisión y bloquear respuestas">
                    <label class="grid gap-1.5 font-medium sm:col-span-2">Aclaración del oficial
                        <textarea name="clarification" rows="3" class="ds-input h-auto py-2" :required="!!discrepancies.length" maxlength="5000" />
                    </label>
                </TaskForm>
                <p v-else class="text-muted">{{ answers.length && answered === answers.length ? 'Pendiente de revisión por el oficial.' : 'El oficial podrá revisar el conjunto cuando se hayan confirmado todas las respuestas.' }}</p>
            </section>
            <Packages v-if="active.reviewed_at" :key="active.id" v-show="tab === 'entregas'" :page="props" :record="active"
                @repeat="toggleForm(true, false, $event)" />
        </div>
    </div>
</template>
