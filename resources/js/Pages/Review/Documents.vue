<script setup lang="ts">
import HashValue from '../Compliance/Documents/HashValue.vue'
import LibraryTabs from '../Compliance/Documents/LibraryTabs.vue'
import { documentPeriod, libraryUrl } from '../Compliance/Documents/libraryContent'
import { documentKinds } from '../Compliance/types'
import { computed, nextTick, onMounted, onUnmounted, reactive, ref } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import TButton from '../../Design/TButton.vue'
import PageTitle from '../Workspace/Shared/PageTitle.vue'
import Suggestions from '../../Review/Suggestions.vue'
import { compareLines, useReview, type Named, type Suggestion } from '../../Review/review'
import { matchesReview, reviewDestination } from './reviewDestination'

type Version = {
    id: number
    title: string
    number: number
    kind: keyof typeof documentKinds
    status: string
    document_id: number
    company_id: number
    sgsi_group_name: string | null
    valid_from: string
    valid_until: string | null
    reading_days: number | null
    confirmation: boolean
    organization_wide: boolean
    target_company_id: number | null
    area_id: number | null
    position_id: number | null
}
type Entry = {
    id: number
    author_id: number
    created_at: string
    text: string
    fragment: string
    line: number
    resolved_at: string | null
    resolved_by: number | null
}
type Draft = { markdown: string; revision: number; saved_at: string | null }
type Detail = {
    version: Version
    manage: boolean
    text: string
    draft: Draft | null
    owners: Named[]
    recipients: { id: number; name: string; due: string | null }[]
    confirmedRecipients: number[]
    files: {
        id: number
        origin: string
        format: string
        sha256: string
        author_id: number
        created_at: string
        signer: string | null
        signed_on: string | null
    }[]
    issues: { id: number; format: string; issued_by: number; issued_at: string; sha256: string }[]
    threads: (Entry & { replies: Entry[] })[]
    changes: (Entry & { replacement: string | null; accepted: boolean | null })[]
    votes: { user_id: number; created_at: string; required: number }[]
    rule: { count: number; independent: boolean } | null
    rule_company?: string
    schedule: { owner_id: number; due_on: string; days: number } | null
    reviews: Entry[]
    references: Record<string, { label: string; url: string; version: number }>
    impacts: (Entry & { owner_id: number; ref: string; required: boolean })[]
    suggestions: Suggestion[]
}
type Source = { text: string; number: number; format: string }
type Extraction = { text: string; images: string[]; notice: string }
const props = defineProps<{ versions: Version[]; officer: boolean; actorId: number }>()
const { request, run, error, status, busy } = useReview()
const page = usePage<{ auth: { nav: string[] } }>()
const initialUrl = page.url
const destination = reviewDestination(new URL(initialUrl, window.location.origin), props.versions)
const search = ref<HTMLInputElement>()
const alert = ref<HTMLElement>()
const current = ref<Detail>(),
    query = ref(''),
    focus = ref<HTMLElement>(),
    local = ref(''),
    saving = ref(false),
    conflict = ref(false)
const draft = ref<Draft>(),
    comparison = ref<{ left: Source; right: Source }>(),
    target = ref<number>(),
    transcription = ref<Extraction>()
const comment = ref(''),
    replacement = ref(''),
    reply = reactive<Record<number, string>>({})
const line = ref(0),
    draftLine = ref(0),
    conclusion = ref('')
const rule = reactive({ count: 1, independent: false }),
    schedule = reactive({ owner_id: 0, due_on: '', days: 90 })
const impact = reactive({ ref: '', owner_id: 0, text: '', required: true })
const origins: Record<string, string> = {
    source: 'Fuente inicial',
    original: 'Original',
    transcription: 'Transcripción',
    copy: 'Copia emitida',
}
const url = (id?: number) => '/revision-documental/' + (id ?? current.value?.version.id)
const filtered = computed(() => props.versions.filter((v) => matchesReview(v, query.value)))
const lines = computed(() => current.value?.text.split('\n') ?? [])
const changes = computed(() =>
    comparison.value ? compareLines(comparison.value.left.text, comparison.value.right.text) : []
)
const dirty = computed(() => !!draft.value && local.value !== draft.value.markdown)
let timer: ReturnType<typeof setTimeout>
let trigger: string | undefined
onMounted(async () => {
    if (!destination) return
    if (destination.id !== null) return open(destination.id, true)
    error.value = 'Esta versión no está disponible para revisión o ya no tienes acceso.'
    clearDestination()
    await nextTick()
    alert.value?.focus()
})
onUnmounted(() => clearTimeout(timer))
function clearDestination() {
    if (destination && page.url === initialUrl) {
        router.replace({ url: destination.closeUrl, preserveState: true, preserveScroll: true })
    }
}
async function load(id: number, reset = false) {
    const detail = await request<Detail>(url(id))
    current.value = detail
    if (reset || (!dirty.value && !saving.value)) {
        draft.value = detail.draft ?? undefined
        local.value = draft.value?.markdown ?? ''
        conflict.value = false
    }
    Object.assign(schedule, detail.schedule ?? { owner_id: 0, due_on: '', days: 90 })
    Object.assign(rule, detail.rule ?? { count: 1, independent: false })
}
async function open(id: number, direct = false) {
    trigger = direct ? undefined : 'review-version-' + id
    await run(() => load(id, true))
    if (error.value && direct) clearDestination()
    await nextTick()
    const heading = error.value ? alert.value : focus.value
    heading?.focus()
}
function canLeave() {
    return !saving.value && (!dirty.value || confirm('Hay cambios locales pendientes. ¿Descartarlos y cerrar?'))
}
function switchView(view: string) {
    if (!canLeave()) return
    clearTimeout(timer)
    router.visit('/evidencias?view=' + view, { onCancel: autosave, onError: autosave })
}
async function close() {
    if (!canLeave()) return
    clearTimeout(timer)
    current.value = undefined
    comparison.value = transcription.value = target.value = undefined
    draft.value = undefined
    comment.value = replacement.value = conclusion.value = local.value = error.value = status.value = ''
    line.value = draftLine.value = 0
    Object.assign(impact, { ref: '', owner_id: 0, text: '', required: true })
    clearDestination()
    await nextTick()
    const returnTo = (trigger && document.getElementById(trigger)) || search.value
    returnTo?.focus()
}
function attach(event: Event) {
    save('adjuntar', new FormData(event.target as HTMLFormElement))
}
function save(op: string, fields: object) {
    run(async () => {
        await request(url() + '/' + op, fields)
        await load(current.value!.version.id)
        status.value = 'Cambios registrados.'
        comment.value = replacement.value = conclusion.value = ''
    })
}
function autosave() {
    clearTimeout(timer)
    if (saving.value || conflict.value || !dirty.value) return
    timer = setTimeout(async () => {
        if (!draft.value || !dirty.value) return
        saving.value = true
        const markdown = local.value
        try {
            const saved = await request<Draft>(url() + '/guardar', { revision: draft.value.revision, markdown })
            draft.value = { ...saved, markdown }
        } catch (e) {
            conflict.value = true
            error.value = e instanceof Error ? e.message : 'No se pudo guardar.'
        } finally {
            saving.value = false
            autosave()
        }
    }, 700)
}
function compare() {
    run(async () => {
        comparison.value = await request(url() + '/comparar/' + target.value)
    })
}
function transcribe(id: number) {
    run(async () => {
        transcription.value = await request(url() + '/transcribir', { file_id: id })
    })
}
function createVersion() {
    const v = current.value!.version
    const input = {
        document_id: v.document_id,
        base_version_id: v.id,
        company_id: v.company_id,
        kind: v.kind,
        title: v.title,
        valid_from: v.valid_from,
        valid_until: v.valid_until,
        markdown: local.value,
        confirmation: v.confirmation,
        reading_days: v.reading_days,
        target_company_id: v.target_company_id,
        area_id: v.area_id,
        position_id: v.position_id,
        ...(v.kind === 'procedure' ? {} : { organization_wide: v.organization_wide }),
    }
    router.post('/evidencias/documentos', input, {
        onSuccess: () => {
            close()
            status.value = 'Nueva versión en borrador. Continúa el circuito desde Documentos.'
        },
        onError: (errors) => {
            error.value = Object.values(errors).join(' ')
        },
    })
}
</script>
<template>
    <PageTitle title="Biblioteca documental" description="Compara versiones y conserva las observaciones junto a sus fuentes.">
        <a v-if="current && page.props.auth.nav.includes('/evidencias')" class="font-semibold text-brand underline" :href="libraryUrl('documentos', current.version.id)" target="_blank" rel="noopener">
            Ver esta versión en Biblioteca en otra pestaña
        </a>
    </PageTitle>
    <LibraryTabs active="revision" :saving class="mb-5" @select="switchView"/>
    <p v-if="error" ref="alert" tabindex="-1" role="alert" class="ds-panel mb-3 text-danger">{{ error }}</p>
    <p v-if="busy && !current" role="status" class="ds-panel mb-3">Abriendo la revisión…</p>
    <p v-if="status" role="status" class="ds-panel mb-3">{{ status }}</p>
    <section v-if="!current" class="ds-panel min-w-0 space-y-4">
        <h2 class="font-display text-xl font-bold">Revisión documental</h2>
        <label class="ds-label min-w-0 max-w-full grid gap-2">
            Buscar por título o código de documento
            <input ref="search" placeholder="Ej. DOC-12" class="ds-input block w-full min-w-0 max-w-full" v-model="query" type="search" />
        </label>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p role="status" class="ds-description">
                <template v-if="!versions.length">No hay versiones disponibles para revisar.</template>
                <template v-else-if="!filtered.length">Sin coincidencias. Prueba otro título o código.</template>
                <template v-else>{{ filtered.length === 1 ? '1 versión' : filtered.length + ' versiones' }}</template>
            </p>
            <TButton v-if="query" variant="ghost" size="sm" @click="query = ''; search?.focus()">Limpiar búsqueda</TButton>
        </div>
        <article
            v-for="v in filtered"
            :key="v.id"
            class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-4"
        >
            <div class="min-w-0 break-words">
                <h2 class="font-semibold">{{ v.title }}</h2>
                <p class="ds-description wrap-anywhere">
                    DOC-{{ v.document_id }} · Versión {{ v.number }}
                    <template v-if="v.sgsi_group_name"> · {{ v.sgsi_group_name }}</template>
                    · {{ documentPeriod(v.valid_from, v.valid_until) }}
                </p>
            </div>
            <TButton :id="'review-version-' + v.id" variant="secondary" :disabled="busy" @click="open(v.id)">Revisar versión</TButton>
        </article>
    </section>
    <div
        v-else
        class="grid min-w-0 grid-cols-1 gap-5 [overflow-wrap:anywhere] [&_form>*]:min-w-0 [&_textarea]:resize-y [&_button]:max-w-full"
    >
        <header class="flex flex-wrap items-center justify-between gap-2">
            <div class="min-w-0">
                <h2 tabindex="-1" ref="focus" class="ds-title">
                    {{ current.version.title }} · Versión {{ current.version.number }}
                </h2>
                <p v-if="current.version.sgsi_group_name" class="ds-description">{{ current.version.sgsi_group_name }}</p>
            </div>
            <TButton :disabled="busy || saving" variant="secondary" @click="close">Cerrar revisión</TButton>
        </header>
        <section class="ds-panel min-w-0 space-y-4">
            <h2 class="ds-title">Fuentes de la versión</h2>
            <article v-for="file in current.files" :key="file.id" class="grid min-w-0 gap-1 border-t border-slate-200 pt-3">
                <a
                    class="font-semibold text-brand underline"
                    :href="file.id ? url() + '/archivos/' + file.id : '/evidencias/versiones/' + current.version.id"
                >
                    {{ origins[file.origin] }} · {{ file.format.toUpperCase() }}
                </a>
                <p>Autor #{{ file.author_id }} · {{ file.created_at }}</p>
                <p v-if="file.signer">
                    Firma declarada de {{ file.signer }} · {{ file.signed_on }} · Sin validación externa
                </p>
                <HashValue :label="file.id ? 'Hash del adjunto' : 'Hash del contenido'" :value="file.sha256" :detail="'SHA-256 · '+file.format.toUpperCase()"/>
                <TButton
                    v-if="['docx', 'pdf'].includes(file.format)"
                    class="justify-self-start"
                    variant="secondary"
                    @click="transcribe(file.id)"
                >
                    Transcribir en local
                </TButton>
            </article>
            <article v-for="i in current.issues" :key="i.id">
                <a class="font-semibold text-brand underline" :href="url() + '/emisiones/' + i.id">
                    Copia {{ i.format }} · {{ i.issued_at }} · Autor #{{ i.issued_by }}
                </a>
                <HashValue label="Hash del archivo emitido" :value="i.sha256" :detail="'SHA-256 · '+i.format.toUpperCase()+' · #'+i.id"/>
            </article>
            <form v-if="current.manage" @submit.prevent="attach" class="grid min-w-0 grid-cols-1 gap-3 md:grid-cols-2">
                <label class="ds-label min-w-0 max-w-full">
                    Archivo
                    <input
                        class="ds-input block w-full min-w-0 max-w-full"
                        type="file"
                        name="file"
                        required
                        accept=".pdf,.docx,.md"
                    />
                </label>
                <label class="ds-label min-w-0 max-w-full">
                    Formato
                    <select class="ds-input block w-full min-w-0 max-w-full" name="format">
                        <option value="pdf">PDF</option>
                        <option value="docx">Word</option>
                        <option value="md">Markdown</option>
                    </select>
                </label>
                <label class="ds-label min-w-0 max-w-full">
                    Procedencia
                    <select class="ds-input block w-full min-w-0 max-w-full" name="origin">
                        <option value="original">Original</option>
                        <option value="copy">Copia emitida</option>
                        <option value="transcription">Transcripción</option>
                    </select>
                </label>
                <label class="ds-label min-w-0 max-w-full">
                    Firmante declarado del PDF
                    <input class="ds-input block w-full min-w-0 max-w-full" name="signer" />
                </label>
                <label class="ds-label min-w-0 max-w-full">
                    Fecha de firma
                    <input class="ds-input block w-full min-w-0 max-w-full" type="date" name="signed_on" />
                </label>
                <TButton type="submit" class="self-end" :loading="busy">Asociar archivo</TButton>
            </form>
            <div v-if="transcription" class="space-y-2">
                <p>{{ transcription.notice }}</p>
                <template v-for="(part, i) in transcription.text.split(/\[Imagen (\d+)\]/)" :key="i">
                    <img
                        v-if="i % 2 && transcription.images[Number(part) - 1]"
                        class="max-w-full"
                        :src="transcription.images[Number(part) - 1]"
                        :alt="'Imagen ' + part"
                    />
                    <pre v-else class="whitespace-pre-wrap break-words text-sm">{{ part }}</pre>
                </template>
                <TButton
                    v-if="draft"
                    variant="secondary"
                    @click="local = transcription.text; autosave()"
                >
                    Usar esta transcripción en el borrador
                </TButton>
            </div>
            <div class="flex flex-wrap items-end gap-3">
                <label class="ds-label min-w-0 max-w-full">
                    Comparar con
                    <select class="ds-input block w-full min-w-0 max-w-full" v-model="target">
                        <option
                            v-for="v in versions.filter(
                                (v) => v.document_id === current?.version.document_id && v.id !== current.version.id
                            )"
                            :key="v.id"
                            :value="v.id"
                        >
                            Versión {{ v.number }}
                        </option>
                    </select>
                </label>
                <TButton :disabled="!target" @click="compare">Comparar versiones</TButton>
            </div>
            <div v-if="comparison">
                <p>
                    Versión {{ comparison.left.number }} ({{ comparison.left.format }}) → {{ comparison.right.number }} ({{
                        comparison.right.format
                    }})
                </p>
                <p v-if="!changes.length">Sin diferencias de texto.</p>
                <article v-for="(row, i) in changes" :key="i" class="mt-2 rounded-lg bg-soft p-3">
                    <strong>{{ row.section }}</strong>
                    <p v-if="row.before != null">
                        Antes · {{ row.oldLine }} ·
                        <del>{{ row.before }}</del>
                    </p>
                    <p v-if="row.after != null">
                        Ahora · {{ row.newLine }} ·
                        <ins>{{ row.after }}</ins>
                    </p>
                </article>
            </div>
        </section>
        <section class="ds-panel min-w-0 space-y-3">
            <h2 class="ds-title">Observaciones de esta versión</h2>
            <pre class="max-h-64 overflow-auto whitespace-pre-wrap text-sm">{{ current.text }}</pre>
            <label class="ds-label min-w-0 max-w-full grid gap-1">
                Fragmento del original
                <select class="ds-input block w-full min-w-0 max-w-full" v-model="line">
                    <option v-for="(text, i) in lines" :key="i" :value="i" :disabled="!text">
                        {{ i + 1 }} · {{ text.slice(0, 110) }}
                    </option>
                </select>
            </label>
            <label class="ds-label min-w-0 max-w-full grid gap-1">
                Comentario
                <textarea class="ds-input block w-full min-w-0 max-w-full" v-model="comment" />
            </label>
            <TButton
                :disabled="!comment || !lines[line]"
                @click="save('comentar', { line, fragment: lines[line], text: comment })"
            >
                Comentar
            </TButton>
            <article v-for="t in current.threads" :key="t.id" class="space-y-2 rounded-lg bg-soft p-4">
                <blockquote>{{ t.fragment }}</blockquote>
                <p v-for="n in [t, ...t.replies]" :key="n.id">#{{ n.author_id }} · {{ n.created_at }} · {{ n.text }}</p>
                <p v-if="t.resolved_at">Resuelto por #{{ t.resolved_by }} · {{ t.resolved_at }}</p>
                <template v-else>
                    <label class="ds-label min-w-0 max-w-full grid">
                        Respuesta
                        <input class="ds-input block w-full min-w-0 max-w-full" v-model="reply[t.id]" />
                    </label>
                    <TButton
                        variant="secondary"
                        @click="save('responder', { thread: t.id, text: reply[t.id], resolve: false })"
                    >
                        Responder
                    </TButton>
                    <TButton @click="save('responder', { thread: t.id, text: reply[t.id], resolve: true })">
                        Responder y resolver
                    </TButton>
                </template>
            </article>
        </section>
        <section v-if="draft" class="ds-panel min-w-0 space-y-3">
            <h2 class="ds-title">Borrador de trabajo</h2>
            <p class="ds-description">Lo comparten los gestores. La versión confirmada se conserva íntegra.</p>
            <label class="ds-label min-w-0 max-w-full grid">
                Texto en Markdown
                <textarea
                    class="ds-input block w-full min-w-0 max-w-full min-h-48"
                    v-model="local"
                    @input="nextTick(autosave)"
                />
            </label>
            <p role="status">
                {{
                    conflict
                        ? 'Conservamos tu texto en esta ventana. Cópialo antes de recuperar el estado del servidor.'
                        : saving
                          ? 'Guardando…'
                          : dirty
                            ? 'Cambios pendientes'
                            : draft.saved_at
                              ? 'Guardado · ' + draft.saved_at
                              : 'Sin ediciones'
                }}
            </p>
            <TButton v-if="conflict" variant="secondary" @click="run(() => load(current!.version.id, true))">
                Recuperar borrador del servidor
            </TButton>
            <TButton :disabled="dirty || saving || !draft.revision" @click="createVersion">
                Crear nueva versión en borrador
            </TButton>
            <label class="ds-label min-w-0 max-w-full grid">
                Línea del borrador
                <select v-model="draftLine" class="ds-input block w-full min-w-0 max-w-full">
                    <option v-for="(s, i) in local.split('\n')" :key="i" :value="i" :disabled="!s">
                        {{ i + 1 }} · {{ s.slice(0, 110) }}
                    </option>
                </select>
            </label>
            <label class="ds-label min-w-0 max-w-full grid">
                Sustitución propuesta · Dejar en blanco para eliminar
                <textarea class="ds-input block w-full min-w-0 max-w-full" v-model="replacement" />
            </label>
            <TButton
                variant="secondary"
                :disabled="dirty || saving"
                @click="save('proponer', { line: draftLine, fragment: local.split('\n')[draftLine], replacement })"
            >
                Proponer cambio
            </TButton>
            <article v-for="c in current.changes" :key="c.id" class="space-y-1 rounded-lg bg-soft p-3">
                <p>
                    #{{ c.author_id }} · {{ c.created_at }} ·
                    <del>{{ c.fragment }}</del>
                    →
                    <ins>{{ c.replacement || 'Eliminar' }}</ins>
                </p>
                <p v-if="c.resolved_at">
                    {{ c.accepted ? 'Aceptado' : 'Rechazado' }} por #{{ c.resolved_by }} · {{ c.resolved_at }}
                </p>
                <template v-else>
                    <TButton :disabled="dirty || saving" @click="save('decidir', { change: c.id, accept: true })">
                        Aceptar
                    </TButton>
                    <TButton variant="secondary" @click="save('decidir', { change: c.id, accept: false })">Rechazar</TButton>
                </template>
            </article>
        </section>
        <section class="ds-panel space-y-3">
            <h2 class="ds-title">Aprobaciones y revisión periódica</h2>
            <div v-if="officer && current.recipients?.length" class="space-y-2">
                <h3 class="font-semibold">Distribución dirigida</h3>
                <p class="ds-description">
                    Seleccionamos las personas habilitadas según la empresa, área y cargo de la versión. El aviso general de
                    aprobación se conserva.
                </p>
                <p v-for="r in current.recipients" :key="r.id">
                    {{ r.name }} · {{ r.due ? 'Leer antes del ' + r.due : 'Pendiente de publicación y vigencia' }} ·
                    {{ current.confirmedRecipients.includes(r.id) ? 'Confirmada' : 'Por confirmar' }}
                </p>
                <TButton
                    variant="secondary"
                    @click="save('distribuir', { recipients: current.recipients.map((r) => r.id) })"
                >
                    Confirmar destinatarios
                </TButton>
            </div>
            <p>
                {{ current.votes.length }} de {{ current.votes[0]?.required ?? current.rule?.count ?? 1 }} aprobaciones. Las
                decisiones se registran desde Documentos.
            </p>
            <p v-for="v in current.votes" :key="v.user_id">#{{ v.user_id }} · {{ v.created_at }}</p>
            <form v-if="officer && current.rule_company" aria-labelledby="review-rule" class="flex flex-wrap items-end gap-3 rounded-lg bg-soft p-4" @submit.prevent="save('regla', rule)">
                <div class="min-w-0 basis-full">
                    <h3 id="review-rule" class="font-semibold">Regla de aprobación</h3>
                    <p class="mt-1 text-sm text-muted wrap-anywhere">
                        Se aplica a todos los documentos de tipo <strong>{{ documentKinds[current.version.kind] }}</strong>
                        que administra <strong>{{ current.rule_company }}</strong>.
                    </p>
                </div>
                <label class="ds-label min-w-0 max-w-full">
                    Aprobaciones requeridas
                    <input
                        class="ds-input block w-full min-w-0 max-w-full"
                        type="number"
                        v-model.number="rule.count"
                        min="1"
                        max="10"
                    />
                </label>
                <label>
                    <input type="checkbox" v-model="rule.independent" />
                    Excluir al autor
                </label>
                <TButton type="submit" variant="secondary">Guardar regla</TButton>
            </form>
            <form
                v-if="current.manage"
                class="grid min-w-0 grid-cols-1 gap-2 sm:grid-cols-2"
                @submit.prevent="save('programar', schedule)"
            >
                <label class="ds-label min-w-0 max-w-full">
                    Responsable
                    <select class="ds-input block w-full min-w-0 max-w-full" v-model="schedule.owner_id">
                        <option v-for="o in current.owners" :key="o.id" :value="o.id">{{ o.name }}</option>
                    </select>
                </label>
                <label class="ds-label min-w-0 max-w-full">
                    Próxima revisión
                    <input class="ds-input block w-full min-w-0 max-w-full" type="date" v-model="schedule.due_on" required />
                </label>
                <label class="ds-label min-w-0 max-w-full">
                    Intervalo en días
                    <input
                        class="ds-input block w-full min-w-0 max-w-full"
                        type="number"
                        v-model.number="schedule.days"
                        min="1"
                        required
                    />
                </label>
                <TButton class="self-end" type="submit">Programar revisión</TButton>
            </form>
            <div v-if="current.schedule?.owner_id === actorId">
                <label class="ds-label min-w-0 max-w-full grid">
                    Conclusión
                    <textarea class="ds-input block w-full min-w-0 max-w-full" v-model="conclusion" />
                </label>
                <TButton variant="secondary" @click="save('ratificar', { text: conclusion })">
                    Ratificar y programar siguiente
                </TButton>
            </div>
            <p v-for="r in current.reviews" :key="r.id">#{{ r.author_id }} · {{ r.created_at }} · {{ r.text }}</p>
        </section>
        <section class="ds-panel space-y-3">
            <h2 class="ds-title">Impacto de la modificación</h2>
            <a v-for="(r, key) in current.references" :key="key" class="block text-brand underline" :href="r.url">
                {{ r.label }} · Fuente #{{ r.version }}
            </a>
            <p v-if="!Object.keys(current.references).length">
                Sin referencias visibles. Consulta los vínculos desde Controles.
            </p>
            <form
                v-else-if="current.manage"
                class="grid min-w-0 grid-cols-1 gap-3"
                @submit.prevent="save('impacto', impact)"
            >
                <label class="ds-label min-w-0 max-w-full">
                    Referencia
                    <select class="ds-input block w-full min-w-0 max-w-full" v-model="impact.ref">
                        <option v-for="(r, key) in current.references" :key="key" :value="key">{{ r.label }}</option>
                    </select>
                </label>
                <label class="ds-label min-w-0 max-w-full">
                    Responsable
                    <select class="ds-input block w-full min-w-0 max-w-full" v-model="impact.owner_id">
                        <option v-for="o in current.owners" :key="o.id" :value="o.id">{{ o.name }}</option>
                    </select>
                </label>
                <label>
                    <input type="checkbox" v-model="impact.required" />
                    Requiere revisión
                </label>
                <label class="ds-label min-w-0 max-w-full">
                    Motivo
                    <input class="ds-input block w-full min-w-0 max-w-full" v-model="impact.text" required />
                </label>
                <TButton type="submit">Registrar impacto</TButton>
            </form>
            <p v-for="r in current.impacts" :key="r.id">
                {{ current.references[r.ref].label }} · {{ r.required ? 'Revisar' : 'Sin revisión' }} · Responsable #{{
                    r.owner_id
                }}
                · {{ r.text }}
            </p>
        </section>
        <Suggestions :suggestions="current.suggestions" @decide="save('dictamen', $event)" />
    </div>
</template>
