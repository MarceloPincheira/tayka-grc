<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import TButton from '../../Design/TButton.vue'
import PageTitle from '../Workspace/Shared/PageTitle.vue'
import { useReview } from '../../Review/review'
import type { Audit, Catalog, Checklist, Dossier, Follow, Snapshot } from '../../Review/direction'
import SnapshotPanel from '../../Review/Snapshot.vue'
import Checklists from '../../Review/Checklists.vue'
import Minutes from '../../Review/Minutes.vue'
import Suggestions from '../../Review/Suggestions.vue'

const props = defineProps<{ audits: Audit[]; today: string }>()
const { busy, error, request, run, status } = useReview()
const active = ref<Audit>(),
    catalog = ref<Catalog>(),
    list = ref<Checklist>(),
    follow = ref<Follow>(),
    dossier = ref<Dossier>()
const snapshot = ref<Snapshot>(),
    previous = ref<Snapshot>()
const filter = reactive({ date: props.today, framework: '', scope_id: '' })
const grant = reactive({ reader_id: 0, versions: [] as number[] })
const report = reactive({ template: 'direccion-v1', format: 'docx', conclusions: [] as number[] })
const metricLabels = {
    coverage: 'Cobertura corporativa',
    verified: 'Verificación',
    risks: 'Riesgos vinculados',
    pending: 'Acciones abiertas',
}
const metrics = ref<{ key: string; goal: number | null; threshold: number | null }[]>([])
const country = ref(''),
    society = ref<number>(),
    search = ref('')
const visible = computed(() =>
    props.audits.filter(
        (a) =>
            (!society.value || a.company_id === society.value) &&
            (!country.value || a.country === country.value) &&
            a.name.toLowerCase().includes(search.value.toLowerCase())
    )
)
function endpoint(path: string) {
    return '/revision-direccion/' + active.value?.id + '/' + path
}
async function refresh() {
    if (!active.value?.internal) return
    catalog.value = await request(endpoint('catalogo'))
    follow.value = await request(endpoint('seguimiento'))
}
async function diagnose() {
    snapshot.value = await request(endpoint('diagnostico?' + new URLSearchParams(filter)))
    previous.value = undefined
}
function close() {
    active.value = catalog.value = list.value = follow.value = dossier.value = snapshot.value = previous.value = undefined
    grant.reader_id = 0
    grant.versions = []
    Object.assign(filter, { date: props.today, framework: '', scope_id: '' })
    error.value = status.value = ''
}
function open(a: Audit) {
    run(async () => {
        close()
        active.value = { ...a, dossiers: [...a.dossiers] }
        if (a.internal) {
            await refresh()
            await diagnose()
        }
    })
}
async function loadCut(id: number) {
    report.conclusions = []
    snapshot.value = await request<Snapshot>(endpoint('cortes/' + id))
    previous.value = undefined
    metrics.value = snapshot.value.metrics?.map(({ key, goal, threshold }) => ({ key, goal, threshold })) ?? []
}
async function loadDossier(id: number) {
    dossier.value = undefined
    dossier.value = await request(endpoint('expedientes/' + id))
}
async function loadList(id: number) {
    list.value = await request(endpoint('listas/' + id))
}
function save(operation: string, data: object) {
    run(async () => {
        const saved = await request<{ id: number }>(endpoint(operation), data)
        await refresh()
        if (operation === 'cortes') await loadCut(saved.id)
        if (operation === 'expedientes') {
            await loadDossier(saved.id)
            active.value!.dossiers.push({ id: saved.id, created_at: dossier.value!.created_at })
        }
        if (operation === 'listas') await loadList(saved.id)
        if (operation === 'respuestas' && list.value) await loadList(list.value.id)
        if (['indicadores', 'dictamen'].includes(operation) && snapshot.value?.id) await loadCut(snapshot.value.id)
        status.value = 'Operación registrada · #' + saved.id
    })
}
function move(index: number) {
    if (index > 0) metrics.value.splice(index - 1, 0, ...metrics.value.splice(index, 1))
}
</script>
<template>
    <PageTitle
        title="Auditoría y dirección"
        :description="audits.some((a) => a.internal) ? 'Revisa las brechas del alcance, conserva cortes y formaliza decisiones.' : 'Abre una auditoría para consultar los expedientes autorizados.'"
    >
        <a class="font-semibold text-brand underline" href="/auditorias">Ver auditorías</a>
    </PageTitle>
    <p v-if="error" role="alert" class="ds-panel mb-3 text-danger">{{ error }}</p>
    <p v-if="status" role="status" class="ds-panel mb-3">{{ status }}</p>
    <section v-if="!active" class="ds-panel min-w-0 space-y-4">
        <div class="grid min-w-0 grid-cols-1 gap-3 md:grid-cols-3">
            <label class="ds-label min-w-0 max-w-full">
                Buscar auditoría
                <input v-model="search" type="search" class="ds-input block w-full min-w-0 max-w-full" />
            </label>
            <label class="ds-label min-w-0 max-w-full">
                País
                <select v-model="country" class="ds-input block w-full min-w-0 max-w-full">
                    <option value="">Todos</option>
                    <option v-for="c in new Set(audits.map((a) => a.country))" :key="c">{{ c }}</option>
                </select>
            </label>
            <label class="ds-label min-w-0 max-w-full">
                Sociedad
                <select v-model="society" class="ds-input block w-full min-w-0 max-w-full">
                    <option :value="undefined">Todas</option>
                    <option
                        v-for="[id, name] in new Map(audits.map((a) => [a.company_id, a.company_name]))"
                        :key="id"
                        :value="id"
                    >
                        {{ name }}
                    </option>
                </select>
            </label>
        </div>
        <p v-if="!visible.length">Sin auditorías visibles. Revisa el filtro o solicita acceso al responsable.</p>
        <article
            v-for="a in visible"
            :key="a.id"
            class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 pt-4"
        >
            <div class="min-w-0 break-words">
                <h2 class="font-semibold">{{ a.name }}</h2>
                <p class="ds-description">{{ a.company_name }} · {{ a.starts_on }} a {{ a.ends_on }}</p>
            </div>
            <TButton variant="secondary" :disabled="busy" @click="open(a)">Abrir auditoría</TButton>
        </article>
    </section>
    <div
        v-else
        class="grid min-w-0 grid-cols-1 gap-5 [overflow-wrap:anywhere] [&_form>*]:min-w-0 [&_textarea]:resize-y [&_button]:max-w-full"
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="ds-title">{{ active.name }}</h2>
            <TButton variant="secondary" :disabled="busy" @click="close">Volver a auditorías</TButton>
        </div>
        <p v-if="busy" role="status">Consultando registros autorizados…</p>
        <section v-if="catalog" class="ds-panel space-y-3">
            <div class="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-3">
                <label class="ds-label min-w-0 max-w-full">
                    Fecha de corte
                    <input class="ds-input block w-full min-w-0 max-w-full" type="date" :max="today" v-model="filter.date" />
                </label>
                <label class="ds-label min-w-0 max-w-full">
                    Marco
                    <select class="ds-input block w-full min-w-0 max-w-full" v-model="filter.framework">
                        <option value="">Todos</option>
                        <option v-for="f in catalog.frameworks" :key="f">{{ f }}</option>
                    </select>
                </label>
                <label class="ds-label min-w-0 max-w-full">
                    Alcance
                    <select class="ds-input block w-full min-w-0 max-w-full" v-model="filter.scope_id">
                        <option value="">Todos</option>
                        <option v-for="s in catalog.scopes" :key="s.id" :value="String(s.id)">
                            {{ s.service }} · {{ s.period_from }}
                        </option>
                    </select>
                </label>
            </div>
            <div class="flex flex-wrap gap-2">
                <TButton :disabled="busy" @click="run(diagnose)">Actualizar diagnóstico</TButton>
                <TButton v-if="active.can.snapshot" variant="secondary" :disabled="busy" @click="save('cortes', filter)">
                    Conservar corte
                </TButton>
            </div>
            <label v-if="catalog.cuts.length" class="ds-label min-w-0 max-w-full grid">
                Cortes históricos
                <select
                    class="ds-input block w-full min-w-0 max-w-full"
                    :value="snapshot?.id ?? ''"
                    @change="run(() => loadCut(Number(($event.target as HTMLSelectElement).value)))"
                >
                    <option value="" disabled>Elegir corte</option>
                    <option v-for="c in catalog.cuts" :key="c.id" :value="c.id">
                        #{{ c.id }} · {{ c.date }} · {{ c.created_at }}
                    </option>
                </select>
            </label>
            <div v-if="snapshot?.id" class="flex flex-wrap gap-2">
                <TButton
                    v-for="c in catalog.cuts.filter((c) => c.id !== snapshot?.id)"
                    :key="c.id"
                    size="sm"
                    variant="secondary"
                    @click="
                        run(async () => {
                            previous = await request<Snapshot>(endpoint('cortes/' + c.id))
                        })
                    "
                >
                    Comparar con #{{ c.id }} · {{ c.date }}
                </TButton>
            </div>
        </section>
        <SnapshotPanel v-if="snapshot" :snapshot="snapshot" :previous="previous" />
        <details v-if="previous" class="min-w-0">
            <summary class="cursor-pointer text-brand">Ver desglose del corte anterior</summary>
            <SnapshotPanel :snapshot="previous" />
        </details>
        <section v-if="catalog && snapshot?.id && active.can.report" class="ds-panel min-w-0 space-y-4">
            <h2 class="ds-title">Indicadores e informes</h2>
            <p>Configura los indicadores de esta sociedad. El orden de la lista define su posición.</p>
            <div v-for="(m, i) in metrics" :key="i" class="grid min-w-0 grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-4">
                <label class="ds-label min-w-0 max-w-full">
                    Indicador {{ i + 1 }}
                    <select class="ds-input block w-full min-w-0 max-w-full" v-model="m.key">
                        <option v-for="(label, key) in metricLabels" :value="key">{{ label }}</option>
                    </select>
                </label>
                <label class="ds-label min-w-0 max-w-full">
                    Objetivo
                    <input
                        class="ds-input block w-full min-w-0 max-w-full"
                        type="number"
                        min="0"
                        step="any"
                        v-model.number="m.goal"
                    />
                </label>
                <label class="ds-label min-w-0 max-w-full">
                    Umbral
                    <input
                        class="ds-input block w-full min-w-0 max-w-full"
                        type="number"
                        min="0"
                        step="any"
                        v-model.number="m.threshold"
                    />
                </label>
                <div class="flex flex-wrap gap-2 self-end">
                    <TButton variant="secondary" size="sm" :disabled="!i" @click="move(i)">Subir</TButton>
                    <TButton variant="ghost" size="sm" :disabled="metrics.length === 1" @click="metrics.splice(i, 1)">
                        Quitar
                    </TButton>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <TButton
                    variant="secondary"
                    :disabled="metrics.length >= 4"
                    @click="
                        metrics.push({
                            key: Object.keys(metricLabels).find((k) => !metrics.some((m) => m.key === k)) ?? 'coverage',
                            goal: null,
                            threshold: null,
                        })
                    "
                >
                    Añadir indicador
                </TButton>
                <TButton @click="save('indicadores', { metrics })">Guardar indicadores</TButton>
            </div>
            <form
                v-if="!snapshot.partial"
                class="flex flex-wrap items-end gap-3"
                @submit.prevent="save('informes', { ...report, cut: snapshot.id })"
            >
                <label v-for="s in snapshot.suggestions?.filter((s) => s.accepted)" :key="s.id" class="basis-full">
                    <input type="checkbox" v-model="report.conclusions" :value="s.id" />
                    Incorporar conclusión revisada y su fuente · {{ s.decision }}
                </label>
                <label class="ds-label min-w-0 max-w-full">
                    Plantilla
                    <select class="ds-input block w-full min-w-0 max-w-full" v-model="report.template">
                        <option value="direccion-v1">Dirección · v1</option>
                        <option value="comite-v1">Comité · v1</option>
                        <option value="auditoria-v1">Auditoría · v1</option>
                    </select>
                </label>
                <label class="ds-label min-w-0 max-w-full">
                    Formato
                    <select class="ds-input block w-full min-w-0 max-w-full" v-model="report.format">
                        <option value="docx">Word</option>
                        <option value="pdf">PDF</option>
                    </select>
                </label>
                <TButton :loading="busy" type="submit">Emitir informe</TButton>
            </form>
        </section>
        <section v-if="catalog?.reports.length && active.can.download" class="ds-panel min-w-0 space-y-3">
            <h2 class="ds-title">Informes disponibles</h2>
            <a
                v-for="r in catalog.reports"
                :key="r.id"
                class="block text-brand underline"
                :href="endpoint('informes/' + r.id)"
            >
                {{ r.template }} · Corte #{{ r.cut_id }} · {{ r.created_at }} · {{ r.format.toUpperCase() }}
            </a>
        </section>
        <Suggestions
            v-if="snapshot?.suggestions && active.can.report"
            :suggestions="snapshot.suggestions"
            @decide="save('dictamen', $event)"
        />
        <section class="ds-panel min-w-0 space-y-3">
            <h2 class="ds-title">Expedientes autorizados</h2>
            <p v-if="!active.dossiers.length">Aún no hay expedientes disponibles para tu cuenta.</p>
            <form
                v-if="catalog?.readers.length && active.can.dossier"
                class="grid min-w-0 grid-cols-1 gap-2"
                @submit.prevent="save('expedientes', grant)"
            >
                <label class="ds-label min-w-0 max-w-full">
                    Auditor designado
                    <select class="ds-input block w-full min-w-0 max-w-full" v-model="grant.reader_id">
                        <option :value="0" disabled>Elige una cuenta autorizada</option>
                        <option v-for="r in catalog.readers" :key="r.id" :value="r.id">{{ r.name }} · {{ r.internal ? 'Auditoría interna' : 'Certificación externa' }}</option>
                    </select>
                </label>
                <label v-for="v in catalog.versions" :key="v.id">
                    <input type="checkbox" v-model="grant.versions" :value="v.id" />
                    {{ v.title }} · v{{ v.number }}
                </label>
                <TButton type="submit" :disabled="!grant.versions.length || !grant.reader_id">
                    Autorizar selección y generar expediente
                </TButton>
            </form>
            <TButton v-for="d in active.dossiers" :key="d.id" variant="secondary" @click="run(() => loadDossier(d.id))">
                Ver expediente #{{ d.id }} · {{ d.created_at }}
            </TButton>
            <div v-if="dossier" class="space-y-3">
                <p>Fecha de corte {{ dossier.created_at }}</p>
                <article v-for="entry in dossier.index" :key="entry.id + '-' + entry.decision">
                    <strong>{{ entry.framework }} {{ entry.edition }} · {{ entry.code }} · {{ entry.control }}</strong>
                    <p>{{ entry.service }} · #{{ entry.id }} · {{ entry.title }} v{{ entry.number }}</p>
                    <code class="break-all text-xs">{{ entry.sha256 }}</code>
                </article>
                <a v-if="dossier.downloadable" class="text-brand underline" :href="endpoint('expedientes/' + dossier.id + '/descarga')">
                    Descargar expediente e índice
                </a>
            </div>
        </section>
        <Checklists
            v-if="catalog"
            :can="active.can"
            :catalog="catalog"
            :list="list"
            @save="save"
            @open="run(() => loadList($event))"
        />
        <Minutes
            v-if="catalog && follow"
            :can="active.can"
            :catalog="catalog"
            :follow="follow"
            :cut="!snapshot?.partial ? snapshot?.id : undefined"
            @save="save"
        />
    </div>
</template>
