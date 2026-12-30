<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link, router, useForm } from '@inertiajs/vue3'
import { ArrowLeft, FileDown, FolderUp, RotateCw } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TStatus from '../../Design/TStatus.vue'
import TField from '../../Design/TField.vue'
import PageTitle from '../Workspace/Shared/PageTitle.vue'
import { fragmentUrl, parseColumns } from './helpers'

type Named = { id: number; name: string }
type Source = {
    id: number
    path: string
    format: string
    status: string
    duplicate: boolean
    code?: string
    version?: string
    conflicts?: { version: string; dates: string[] }[]
    resolution?: { actor: number; choice: string; reason: string }
    sheets?: string[]
    sha256: string
    count?: number
    pages?: {
        page: number
        method: string
        text: string
        dates: string[]
        revisions: {
            line: number
            value: string
            version?: string
            date?: string
            owner?: string
            warning?: string
        }[]
    }[]
}
type Range = { module: string; sheet: string; header: number; range: string; columns: string }
type Location = {
    source: number
    cell: string
    sheet: string
    support?: { source: number; page: number; fragment: string }[]
}
type Row = {
    state: string
    module: string
    line?: number
    source: number
    error: string | null
    blocked?: boolean
    record?: number
    fields: Record<string, string>
    values?: Record<string, string | number | number[]>
    before?: Record<string, string | number>
    origin: Record<string, Location & { related?: Location[] }>
    choices?: Named[]
    changes?: { user: number; field: string; before: string; reason: string }[]
    duplicate_of?: number
}
type Suggestion = { id: number; source: number; state: string; revision: string; text: string }
const props = defineProps<{
    companies: Named[]
    batches: { id: number; company_id: number; created_at: string }[]
    batch?: { id: number; company_id: number }
    sources?: Source[]
    templates?: Named[]
    modules?: Record<string, string[]>
    plan?: { rows: Row[]; revision: string; totals: Record<string, number> }
    suggestions?: Suggestion[]
}>()
const labels: Record<string, string> = {
    queued: 'En cola',
    ready: 'Extraída',
    unreadable: 'Sin lectura',
    partial: 'Extracción parcial',
    container: 'Contenedor',
    ocr: 'OCR local',
    native: 'Texto nativo',
    create: 'Alta',
    update: 'Modificación',
    pending: 'Por completar',
    restricted: 'Acceso retirado',
    applied: 'Aplicada',
    conflict: 'Reversión en conflicto',
    reverted: 'Revertida',
    omitted: 'Omitida',
    assets: 'Activos',
    suppliers: 'Proveedores',
    clients: 'Clientes',
    positions: 'Cargos responsables',
    risks: 'Riesgos',
    processes: 'Procesos',
    controls: 'Controles',
    legal_obligations: 'Obligaciones',
    supplier_services: 'Servicios de proveedor',
    integrations: 'Integraciones de clientes',
    owner_position_id: 'Cargo responsable',
    custodian_position_id: 'Cargo custodio',
    name: 'Nombre',
    corporate_code: 'Código corporativo',
    target_id: 'ID de destino',
}
const upload = useForm({ company: 0, files: [] as File[], paths: [] as string[] })
const route = '/incorporacion'
const base = computed(() => route + '/' + props.batch?.id)
const active = ref<number | null>(null)
const selected = ref<number[]>([])
const reverting = ref(false)
const waiting = ref(false)
const feedback = ref('')
const onlyPending = ref(false)
const resolution = useForm({ source: 0, sha256: '', choice: '', reason: '' })
const correction = useForm({
    revision: '',
    row: -1,
    field: '',
    value: '',
    reason: '',
    source: null as number | null,
    page: null as number | null,
    fragment: '',
})
const preview = computed(() => props.sources?.find((item) => item.id === active.value))
const mapping = useForm({ source: 0, ranges: [] as Range[], template_name: '', template: null as number | null })
const candidates = computed(
    () =>
        props.plan?.rows.map((row, i) => ({ row, i })).filter(({ row }) => !onlyPending.value || row.state === 'pending') ??
        []
)
const suggestedText = ref<Record<number, string>>({})
function suggestionsInput(id: number, event: Event) {
    suggestedText.value[id] = (event.target as HTMLTextAreaElement).value
}
const support = computed(() => props.sources?.filter((s) => s.pages?.length) ?? [])
const rangeValid = computed(() => mapping.ranges.every((item) => parseColumns(item.columns)))
function choose(event: Event) {
    upload.files = Array.from((event.target as HTMLInputElement).files ?? [])
    upload.paths = upload.files.map((file) => file.webkitRelativePath || file.name)
}
function addRange() {
    mapping.ranges.push({
        module: Object.keys(props.modules ?? {})[0] ?? '',
        sheet: preview.value?.sheets?.[0] ?? '',
        header: 1,
        range: '',
        columns: '',
    })
}
function inspect(source: Source) {
    active.value = source.id
    resolution.reset()
    resolution.source = source.id
    resolution.sha256 = source.sha256
    mapping.reset()
    mapping.source = source.id
    if (source.format === 'xlsx') addRange()
}
function map() {
    mapping
        .transform((data) =>
            data.template
                ? { source: data.source, template: data.template }
                : {
                      ...data,
                      ranges: data.ranges.map((item) => ({ ...item, columns: parseColumns(item.columns) })),
                  }
        )
        .post(base.value + '/mapear', {
            preserveScroll: true,
            onSuccess: () => {
                selected.value = []
                feedback.value = 'Simulación actualizada.'
            },
        })
}
function handleConflict() {
    feedback.value = 'La simulación cambió o se retiró el permiso. Actualiza el lote y vuelve a revisar la selección.'
    return false
}
function apply() {
    waiting.value = true
    router.post(
        base.value + (reverting.value ? '/revertir' : '/aplicar'),
        { revision: props.plan?.revision, rows: selected.value },
        {
            preserveScroll: true,
            onFinish: () => (waiting.value = false),
            onSuccess: () => {
                selected.value = []
                feedback.value = 'Selección procesada. Revisa el estado de las filas.'
            },
            onError: (errors) => {
                feedback.value = Object.values(errors).join(' ')
            },
            onHttpException: handleConflict,
        }
    )
}
function begin(i: number, row: Row) {
    correction.reset()
    correction.revision = props.plan!.revision
    correction.row = i
    correction.field = Object.keys(row.fields)[0] ?? 'target_id'
}
function correct() {
    correction.post(base.value + '/corregir', {
        preserveScroll: true,
        onHttpException: handleConflict,
        onSuccess: () => {
            correction.reset()
            selected.value = []
        },
    })
}
function decide(s: Suggestion, action: string) {
    router.post(
        '/asistencia-local/propuestas/' + s.id,
        { action, revision: s.revision, ...(action === 'edit' ? { text: suggestedText.value[s.id] ?? s.text } : {}) },
        { preserveScroll: true }
    )
}
</script>

<template>
    <PageTitle
        :title="batch ? 'Lote #' + batch.id : 'Incorporación del SGSI'"
        :description="
            batch
                ? companies.find((c) => c.id === batch?.company_id)?.name
                : 'Reúne los originales, contrasta los datos y confirma solo los cambios revisados.'
        "
    >
        <Link v-if="batch" :href="route" class="inline-flex items-center gap-2 font-semibold text-brand">
            <ArrowLeft :size="18" aria-hidden="true" />
            Todos los lotes
        </Link>
        <Link v-else href="/asistencia-local" class="font-semibold text-brand">Asistencia opcional</Link>
    </PageTitle>
    <div class="grid min-w-0 gap-5 wrap-anywhere">
        <template v-if="!batch">
            <form class="ds-panel grid gap-4" @submit.prevent="upload.post(route, { preserveState: false })">
                <h2 class="ds-title">Preparar una carga privada</h2>
                <label class="grid max-w-lg gap-1.5">
                    Empresa del lote
                    <select v-model="upload.company" class="ds-input">
                        <option disabled :value="0">Selecciona una empresa</option>
                        <option v-for="item in companies" :key="item.id" :value="item.id">{{ item.name }}</option>
                    </select>
                </label>
                <div class="grid gap-4 md:grid-cols-2">
                    <label class="grid min-w-0 gap-2 rounded-xl border border-dashed border-line bg-soft p-4 font-semibold">
                        Archivos o ZIP
                        <input type="file" multiple class="w-full font-normal" @change="choose" />
                    </label>
                    <label class="grid min-w-0 gap-2 rounded-xl border border-dashed border-line bg-soft p-4 font-semibold">
                        Carpeta con subcarpetas
                        <input type="file" webkitdirectory multiple class="w-full font-normal" @change="choose" />
                    </label>
                </div>
                <p class="ds-description">
                    Carga hasta 20 archivos o utiliza un ZIP de hasta 10 MB. Los originales se conservan sin publicar. Usa
                    XLSX para mapear columnas.
                </p>
                <ul v-if="upload.paths.length" class="max-h-40 overflow-auto text-muted">
                    <li v-for="path in upload.paths" :key="path">{{ path }}</li>
                </ul>
                <p v-if="upload.hasErrors" role="alert" class="text-danger">{{ Object.values(upload.errors).join(' ') }}</p>
                <TButton
                    type="submit"
                    class="justify-self-start"
                    :loading="upload.processing"
                    :disabled="!upload.company || !upload.files.length || upload.files.length > 20"
                >
                    <template #icon><FolderUp /></template>
                    Crear lote
                </TButton>
            </form>
            <section class="ds-panel grid gap-3">
                <h2 class="ds-title">Mis lotes</h2>
                <p v-if="!batches.length" class="ds-description">
                    Crea un lote para consultar aquí su inventario y sus cambios.
                </p>
                <Link
                    v-for="item in batches"
                    :key="item.id"
                    :href="route + '/' + item.id"
                    class="flex flex-wrap justify-between gap-2 border-t border-line pt-3 font-semibold text-brand"
                >
                    <span>Lote #{{ item.id }} · {{ companies.find((c) => c.id === item.company_id)?.name }}</span>
                    <time class="text-muted">{{ item.created_at.slice(0, 10) }}</time>
                </Link>
            </section>
        </template>
        <template v-else>
            <section class="ds-panel grid gap-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="ds-title">Inventario de fuentes · {{ sources?.length }}</h2>
                    <TButton variant="secondary" size="sm" @click="router.reload()">
                        <template #icon><RotateCw /></template>
                        Actualizar lote
                    </TButton>
                </div>
                <p v-if="sources?.some((s) => s.status === 'queued')" role="status">
                    Hay archivos en proceso. Actualiza el lote para consultar el resultado.
                </p>
                <div
                    v-for="source in sources"
                    :key="source.id"
                    class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-3"
                >
                    <div class="grid min-w-0 gap-1">
                        <strong>#{{ source.id }} · {{ source.path }}</strong>
                        <p class="text-muted">
                            {{ source.format.toUpperCase() }} · {{ source.code || 'Sin código' }} ·
                            {{ source.version ? 'Versión ' + source.version : 'Sin versión' }}
                        </p>
                        <div class="flex flex-wrap gap-2">
                            <TStatus :tone="source.status === 'ready' ? 'success' : 'neutral'">
                                {{ labels[source.status] }}
                            </TStatus>
                            <TStatus v-if="source.duplicate" tone="warning">Contenido duplicado</TStatus>
                        </div>
                    </div>
                    <TButton variant="secondary" size="sm" :aria-pressed="active === source.id" @click="inspect(source)">
                        Consultar fuente
                    </TButton>
                </div>
            </section>
            <section v-if="preview" class="ds-panel grid min-w-0 gap-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="ds-title">{{ preview.path }}</h2>
                    <a
                        :href="route + '/fuentes/' + preview.id"
                        class="inline-flex items-center gap-2 font-semibold text-brand"
                    >
                        <FileDown :size="18" aria-hidden="true" />
                        Descargar original
                    </a>
                </div>
                <p class="text-xs text-muted">SHA-256 · {{ preview.sha256 }}</p>
                <p v-if="preview.status === 'partial'" role="alert">
                    La extracción requiere revisión manual. Comprueba las páginas pendientes en el original de
                    {{ preview.count }} páginas.
                </p>
                <div v-if="preview.conflicts?.length" class="grid gap-2 rounded-xl bg-soft p-4">
                    <h3 class="font-semibold">
                        Por completar · Fechas distintas para la versión {{ preview.conflicts[0].version }}
                    </h3>
                    <p>{{ preview.conflicts[0].dates.join(' · ') }}</p>
                    <p v-if="preview.resolution">
                        Cuenta #{{ preview.resolution.actor }} · {{ preview.resolution.choice }} ·
                        {{ preview.resolution.reason }}
                    </p>
                    <form
                        v-else
                        class="grid gap-3"
                        @submit.prevent="resolution.post(base + '/fechas', { preserveScroll: true })"
                    >
                        <label class="grid gap-1">
                            Fecha cotejada
                            <select class="ds-input" v-model="resolution.choice" required>
                                <option disabled value="">Selecciona una fecha</option>
                                <option v-for="date in preview.conflicts[0].dates" :key="date">{{ date }}</option>
                            </select>
                        </label>
                        <TField v-model="resolution.reason" required label="Justificación de la fecha" />
                        <TButton type="submit" class="justify-self-start">Registrar sin publicar</TButton>
                    </form>
                </div>
                <article v-for="page in preview.pages" :key="page.page" class="grid gap-2">
                    <h3 class="font-bold">Página {{ page.page }} · {{ labels[page.method] }}</h3>
                    <pre class="max-h-64 overflow-auto rounded-lg bg-soft p-4 font-sans whitespace-pre-wrap">{{
                        page.text || 'Sin texto reconocido'
                    }}</pre>
                    <details v-if="page.revisions.length">
                        <summary class="cursor-pointer font-semibold text-brand">
                            Cotejar fechas, revisiones y responsables
                        </summary>
                        <div v-for="line in page.revisions" :key="line.line" class="border-b border-line py-2">
                            <p>Línea {{ line.line }} · {{ line.value }}</p>
                            <p v-if="line.version" class="text-muted">
                                Revisión {{ line.version }} · Fecha {{ line.date }} · Responsable {{ line.owner || 'pendiente' }}
                            </p>
                            <p v-if="line.warning" class="font-semibold">Por completar · {{ line.warning }}</p>
                        </div>
                    </details>
                </article>
                <a v-if="preview.pages?.length" :href="fragmentUrl('source', preview.id)" target="_blank" rel="noopener"
                    class="font-semibold text-brand hover:underline">
                    Revisar envío opcional del archivo #{{ preview.id }} en otra pestaña
                </a>
                <form v-if="preview.sheets?.length" class="grid gap-4" @submit.prevent="map">
                    <label class="grid gap-1">
                        Plantilla de la empresa
                        <select v-model="mapping.template" class="ds-input">
                            <option :value="null">Configurar rangos</option>
                            <option v-for="template in templates" :key="template.id" :value="template.id">
                                {{ template.name }}
                            </option>
                        </select>
                    </label>
                    <template v-if="!mapping.template">
                        <fieldset
                            v-for="(item, i) in mapping.ranges"
                            :key="i"
                            class="grid gap-3 rounded-xl border border-line p-4"
                        >
                            <legend class="font-bold">Tabla {{ i + 1 }}</legend>
                            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                <label class="grid gap-1">
                                    Hoja
                                    <select v-model="item.sheet" class="ds-input">
                                        <option v-for="sheet in preview.sheets" :key="sheet">{{ sheet }}</option>
                                    </select>
                                </label>
                                <TField v-model="item.range" required label="Rango" placeholder="A2:C20" />
                                <label class="grid gap-1">
                                    Fila de encabezados
                                    <input v-model.number="item.header" type="number" required class="ds-input" min="1" />
                                </label>
                                <label class="grid gap-1">
                                    Destino
                                    <select v-model="item.module" class="ds-input">
                                        <option v-for="(_, key) in modules" :key="key" :value="key">
                                            {{ labels[key] }}
                                        </option>
                                    </select>
                                </label>
                            </div>
                            <p class="text-muted">
                                Campos disponibles · {{ modules?.[item.module]?.join(', ') }}, target_id, corporate_code
                            </p>
                            <TField
                                v-model="item.columns"
                                label="Asignación por columna"
                                required
                                placeholder="A=name, B=owner_position_id"
                                hint="Separa las asignaciones con comas. Usa los identificadores del catálogo para las referencias."
                                :error="
                                    item.columns && !parseColumns(item.columns)
                                        ? 'Revisa el formato y elimina asignaciones repetidas.'
                                        : ''
                                "
                            />
                            <TButton
                                v-if="mapping.ranges.length > 1"
                                size="sm"
                                variant="ghost"
                                class="justify-self-start"
                                @click="mapping.ranges.splice(i, 1)"
                            >
                                Quitar rango
                            </TButton>
                        </fieldset>
                        <TButton class="justify-self-start" variant="secondary" @click="addRange">Añadir otro rango</TButton>
                        <TField
                            v-model="mapping.template_name"
                            label="Guardar como plantilla de la empresa"
                            placeholder="Nombre opcional"
                        />
                    </template>
                    <p v-if="mapping.hasErrors" role="alert" class="text-danger">
                        {{ Object.values(mapping.errors).join(' ') }}
                    </p>
                    <TButton
                        class="justify-self-start"
                        type="submit"
                        :disabled="!mapping.template && !rangeValid"
                        :loading="mapping.processing"
                    >
                        Simular carga
                    </TButton>
                </form>
            </section>
            <section v-if="suggestions?.length" class="ds-panel grid gap-4">
                <h2 class="ds-title">Interpretaciones sugeridas</h2>
                <p>Estas notas se mantienen separadas de los valores incorporados y de las decisiones de cumplimiento.</p>
                <article v-for="s in suggestions" :key="s.id" class="grid gap-2">
                    <label class="grid gap-2">
                        Fuente #{{ s.source }} · {{ s.state === 'reviewed' ? 'Revisada' : 'Pendiente' }}
                        <textarea class="ds-input" :value="s.text" @input="suggestionsInput(s.id, $event)" />
                    </label>
                    <div class="flex gap-2">
                        <TButton size="sm" @click="decide(s, 'edit')">Guardar revisión</TButton>
                        <TButton size="sm" variant="ghost" @click="decide(s, 'discard')">Descartar</TButton>
                    </div>
                </article>
            </section>
            <section v-if="plan?.rows.length" class="ds-panel grid gap-4">
                <h2 class="ds-title">Simulación y procedencia</h2>
                <div class="flex flex-wrap gap-2">
                    <TStatus v-for="(count, state) in plan.totals" :key="state" tone="neutral">
                        {{ labels[state] }} · {{ count }}
                    </TStatus>
                </div>
                <p v-if="feedback" role="status" class="font-semibold">{{ feedback }}</p>
                <div class="flex flex-wrap gap-4">
                    <label class="flex items-center gap-2">
                        <input type="checkbox" v-model="onlyPending" @change="selected = []" />
                        Por completar
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="checkbox" v-model="reverting" @change="selected = []" />
                        Revisar reversión
                    </label>
                </div>
                <p v-if="reverting" class="text-muted">
                    Se revertirán las altas y modificaciones seleccionadas que sigan intactas. Los registros con cambios o
                    vínculos posteriores se conservarán.
                </p>
                <p v-if="!candidates.length">No hay filas por completar. Desmarca el filtro para ver todas.</p>
                <article v-for="{ row, i } in candidates" :key="i" class="grid gap-3 border-t border-line pt-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="flex items-center gap-2 font-bold">
                            <input
                                v-model="selected"
                                :value="i"
                                type="checkbox"
                                :disabled="!(reverting ? ['applied', 'conflict'] : ['create', 'update']).includes(row.state)"
                            />
                            {{ i + 1 }} · {{ labels[row.module] }} · Fuente #{{ row.source }} · Fila {{ row.line }}
                        </label>
                        <TStatus :tone="row.error ? 'warning' : 'info'">
                            {{ labels[row.state] }} {{ row.record ? '#' + row.record : '' }}
                        </TStatus>
                    </div>
                    <p v-if="row.error" class="text-danger">{{ row.error }}</p>
                    <p v-if="row.duplicate_of !== undefined">Coincide con la entrada {{ row.duplicate_of + 1 }}.</p>
                    <p v-else-if="row.state === 'omitted'">Esta fila ya se incorporó o coincide con el destino.</p>
                    <p v-for="choice in row.choices" :key="choice.id">
                        Posible destino #{{ choice.id }} · {{ choice.name }}
                    </p>
                    <dl class="grid gap-2 rounded-xl bg-soft p-3">
                        <div v-for="(value, key) in row.fields" :key="key" class="grid gap-1 sm:grid-cols-3">
                            <dt class="font-semibold">
                                {{ labels[key] ?? key }}
                                <span v-if="row.origin[key]?.cell" class="text-xs font-normal">
                                    {{ row.origin[key].sheet }} · {{ row.origin[key].cell }}
                                </span>
                            </dt>
                            <dd class="text-muted">Anterior · {{ row.before?.[key] ?? 'Sin dato' }}</dd>
                            <dd>Propuesto · {{ row.values?.[key] ?? (value || 'Pendiente') }}</dd>
                            <dd v-for="support in row.origin[key]?.support" :key="support.source" class="sm:col-span-3">
                                Fuente #{{ support.source }} · Página {{ support.page }} · {{ support.fragment }}
                            </dd>
                            <dd v-for="(cell, n) in row.origin[key]?.related" :key="n" class="sm:col-span-3">
                                También en fuente #{{ cell.source }} · {{ cell.sheet }} · {{ cell.cell }}
                                <p v-for="support in cell.support" :key="support.source">
                                    Fuente #{{ support.source }} · Página {{ support.page }} · {{ support.fragment }}
                                </p>
                            </dd>
                        </div>
                    </dl>
                    <p v-for="(change, n) in row.changes" :key="n" class="text-muted">
                        Corrección de {{ change.field }} · Cuenta #{{ change.user }} · {{ change.reason }}
                    </p>
                    <TButton
                        v-if="
                            !row.blocked &&
                            ['pending', 'create', 'update', 'omitted'].includes(row.state) &&
                            correction.row !== i
                        "
                        class="justify-self-start"
                        size="sm"
                        variant="secondary"
                        @click="begin(i, row)"
                    >
                        Corregir o vincular
                    </TButton>
                    <form v-if="correction.row === i" class="grid gap-3" @submit.prevent="correct">
                        <label class="grid gap-1">
                            Campo
                            <select v-model="correction.field" class="ds-input">
                                <option
                                    v-for="key in [...(modules?.[row.module] ?? []), 'target_id', 'corporate_code']"
                                    :key="key"
                                    :value="key"
                                >
                                    {{ labels[key] ?? key }}
                                </option>
                            </select>
                        </label>
                        <TField v-model="correction.value" label="Valor corregido" required />
                        <TField v-model="correction.reason" label="Motivo de la elección" required />
                        <label v-if="support.length" class="grid gap-1">
                            Respaldo adicional
                            <select v-model="correction.source" class="ds-input">
                                <option :value="null">Mantener solo el origen de la fila</option>
                                <option v-for="source in support" :key="source.id" :value="source.id">
                                    #{{ source.id }} · {{ source.path }}
                                </option>
                            </select>
                        </label>
                        <template v-if="correction.source">
                            <label class="grid gap-1">
                                Página
                                <input type="number" v-model.number="correction.page" min="1" required class="ds-input" />
                            </label>
                            <TField v-model="correction.fragment" label="Fragmento exacto" required />
                        </template>
                        <p v-if="correction.hasErrors" role="alert">{{ Object.values(correction.errors).join(' ') }}</p>
                        <div class="flex flex-wrap gap-3">
                            <TButton type="submit">Volver a validar</TButton>
                            <TButton variant="secondary" @click="correction.reset()">Cancelar</TButton>
                        </div>
                    </form>
                </article>
                <TButton
                    class="justify-self-start"
                    :variant="reverting ? 'danger' : 'primary'"
                    :disabled="!selected.length"
                    :loading="waiting"
                    @click="apply"
                >
                    {{ reverting ? 'Confirmar reversión' : 'Confirmar selección' }} · {{ selected.length }}
                </TButton>
            </section>
        </template>
    </div>
</template>
