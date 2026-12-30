<script setup lang="ts">
import { computed, nextTick, onMounted, onScopeDispose, ref, shallowRef, useTemplateRef, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import type { JSONContent } from '@tiptap/core'
import { Download, FilePenLine, FileText, Plus } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import MarkdownPreview from '../Editor/MarkdownPreview.vue'
import RichEditor from '../Editor/RichEditor.vue'
import DocumentHashes from './DocumentHashes.vue'
import DocumentViewport from './DocumentViewport.vue'
import TemplatePage from '../Templates/TemplatePage.vue'
import { cloneDocument } from '../Templates/template'
import MarkdownDownloads from './MarkdownDownloads.vue'
import { rowsWithHashes, type DocumentHashes as Hashes } from './documentHashes'
import type { TranscribedDraft } from './libraryContent'
import { correctionPayload, editableBody, type TranscriptionResult } from './transcription'

const props = withDefaults(defineProps<{
    id: number
    transcribed: boolean
    readOnly?: boolean
    generate?: boolean
    startExpanded?: boolean
    allowDraft?: boolean
    allowDownload?: boolean
}>(), { allowDownload: true })
const emit = defineEmits<{
    dirty: [value: boolean]
    draft: [value: TranscribedDraft]
}>()
const url = computed(() => '/evidencias/versiones/' + props.id + '/transcripciones')
const opened = ref(false)
const generated = ref(false)
const available = computed(() => props.transcribed || generated.value)
const pending = ref(false)
const error = ref('')
const result = shallowRef<TranscriptionResult>()
const current = computed(() => result.value?.current)
const sheet = computed(() => result.value?.sheet)
const hashes = shallowRef<Hashes>()
const rows = computed(() => rowsWithHashes(sheet.value?.version_rows ?? [], hashes.value))
const fields = computed(() => ({
    ...sheet.value?.fields,
    'documento.titulo': sheet.value?.title ?? '',
    'pagina.actual': '…',
    'pagina.total': '…',
}))

const saved = computed(() => current.value ? editableBody(current.value) : null)
const body = shallowRef<JSONContent | null>(null)
const editing = defineModel<boolean>('editing', { default: false })
const processingImage = ref(false)
const dirty = computed(() => editing.value && JSON.stringify(body.value) !== JSON.stringify(saved.value))
const canManage = computed(() => !props.readOnly && result.value?.can_manage && !!body.value)
const canEdit = computed(() => canManage.value && current.value?.revision === result.value?.history[0]?.revision)
const canCreate = computed(() => canManage.value && props.allowDraft && !!sheet.value?.template)
const paper = useTemplateRef('paper')
let request: AbortController | undefined
onScopeDispose(() => request?.abort())
watch(dirty, value => emit('dirty', value), { flush: 'sync' })
onMounted(() => { if (props.transcribed || (props.generate && !props.readOnly)) open() })

function open() {
    opened.value = true
    void load(available.value ? 'read' : 'generate')
}

function clear() {
    result.value = undefined
    body.value = null
    editing.value = false
}

async function edit() {
    editing.value = true
    await nextTick()
    paper.value?.querySelector('.rich-editor')?.scrollIntoView({ block: 'start' })
}

function cancel() {
    if (dirty.value && !window.confirm('¿Quieres descartar los cambios de la transcripción?')) return
    body.value = saved.value
    error.value = ''
    editing.value = false
}

function draft() {
    if (!canCreate.value || !sheet.value?.template || !saved.value || pending.value || editing.value) return
    emit('draft', { body: cloneDocument(saved.value), revisionId: sheet.value.template.revision_id })
}

async function failure(response: Response) {
    if (response.status === 422) {
        const { errors } = await response.json()
        return errors?.file?.[0] ?? errors?.editor_json?.[0] ?? errors?.markdown?.[0] ?? 'Revisa el contenido y vuelve a intentarlo.'
    }
    if (response.status === 409) return 'No se pudo verificar el original o hay una revisión más reciente. Actualiza la ficha antes de continuar.'
    if (response.status === 429) return 'Espera un minuto para volver a intentarlo.'
    if ([401, 403, 404, 419].includes(response.status)) {
        clear()
        return 'No se pudo abrir la transcripción. Comprueba tu acceso a esta versión.'
    }
    return 'No se pudo completar la operación. Vuelve a intentarlo.'
}

async function load(action: 'read' | 'generate' | 'correct', revision?: number) {
    if (pending.value) return
    const correction = action === 'correct'
    const payload = correction && current.value && body.value ? correctionPayload(current.value.revision, body.value) : undefined
    if (correction && (!payload || !dirty.value || !canEdit.value || processingImage.value)) return
    const suffix = correction ? '/correcciones' : revision ? '/' + revision : ''
    const token = document.cookie.split('; ').find(c => c.startsWith('XSRF-TOKEN='))?.slice('XSRF-TOKEN='.length)
    request = new AbortController()
    const { signal } = request
    pending.value = true
    error.value = ''
    try {
        const response = await fetch(url.value + suffix, {
            signal, cache: 'no-store', redirect: 'error',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(token ?? '') },
            method: action === 'read' ? 'GET' : 'POST',
            body: JSON.stringify(payload),
        })
        if (signal.aborted) return
        if (!response.ok) {
            error.value = await failure(response)
            return
        }
        const data: TranscriptionResult = await response.json()
        if (signal.aborted) return
        if (!data.current) {
            error.value = 'No hay transcripción disponible.'
            return
        }
        result.value = data
        body.value = saved.value
        editing.value = false
        if (action === 'generate') {
            generated.value = true
            router.reload({ only: ['versions', 'readings'] })
        }
    } catch {
        if (!signal.aborted) error.value = 'No se completó la consulta. Revisa tu conexión y vuelve a intentarlo.'
    } finally {
        if (!signal.aborted) pending.value = false
    }
}
</script>

<template>
    <DocumentHashes :id @loaded="hashes=$event"/>
    <div v-if="!opened && !readOnly" class="grid justify-items-start gap-2">
        <TButton variant="secondary" size="sm" @click="open">
            <template #icon><FileText/></template>Generar transcripción
        </TButton>
        <p class="text-xs text-muted">Crea una copia para revisar con el original. Conserva la versión, su vigencia y su aprobación.</p>
    </div>
    <section v-if="opened" aria-label="Transcripción" class="grid min-w-0 grid-cols-1 gap-4">
        <p v-if="pending" role="status">{{ editing ? 'Guardando corrección…' : available ? 'Consultando revisión…' : 'Generando transcripción…' }}</p>
        <p v-if="error" role="alert" class="text-danger">{{ error }}</p>
        <template v-if="current && result && sheet">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-semibold">Transcripción · {{ current.automatic ? 'Extracción automática' : 'Corrección manual' }} · Revisión {{ current.revision }}</p>
                    <p class="mt-1 text-xs text-muted">{{ current.author }} · {{ current.date.slice(0,10) }} · {{ sheet.template?.name ?? 'Sin plantilla' }}</p>
                </div>
                <div v-if="!editing" class="flex flex-wrap items-end gap-2">
                    <label v-if="result.history.length > 1" class="grid gap-1 text-xs">Historial de transcripción
                        <select :value="current.revision" :disabled="pending" @change="load('read', Number(($event.target as HTMLSelectElement).value))">
                            <option v-for="item in result.history" :key="item.revision" :value="item.revision">
                                Revisión {{ item.revision }} · {{ item.date.slice(0,10) }}
                            </option>
                        </select>
                    </label>
                    <TButton v-if="canEdit" variant="secondary" :disabled="pending" @click="edit">
                        <template #icon><FilePenLine/></template>Corregir texto
                    </TButton>
                    <TButton v-if="canCreate" :disabled="pending" @click="draft">
                        <template #icon><Plus/></template>Usar en nueva versión
                    </TButton>
                </div>
            </div>
            <div v-if="allowDownload" class="flex flex-wrap items-start gap-x-5 gap-y-2 text-sm">
                <a class="inline-flex items-center gap-1.5 font-semibold text-brand hover:underline" :href="'/evidencias/versiones/' + id">
                    <Download :size="16" aria-hidden="true"/>Descargar original
                </a>
                <MarkdownDownloads v-if="!editing && !pending" :url="url + '/' + current.revision + '/descarga'" :logo="result.logo_available" transcription/>
            </div>
            <details class="rounded-lg border border-line bg-soft px-4 py-3 text-sm">
                <summary class="cursor-pointer font-semibold">Cotejar con el original</summary>
                <p class="mt-2">{{ current.notice }}</p>
                <p class="mt-1 text-muted">Esta copia de consulta no sustituye el original.</p>
                <dl class="grid min-w-0 gap-2 whitespace-pre-wrap wrap-anywhere">
                    <template v-if="current.header"><dt class="mt-2 font-semibold">Encabezado original</dt><dd>{{ current.header }}</dd></template>
                    <template v-if="current.footer"><dt class="mt-2 font-semibold">Pie original</dt><dd>{{ current.footer }}</dd></template>
                </dl>
            </details>
            <p v-if="!current.editor_json || !body" class="text-sm text-muted">
                {{ body ? 'Se recuperó el formato disponible en el texto. Comprueba las tablas y listas con el original.' : 'El formato supera los límites del editor. Puedes consultar el texto.' }}
            </p>
            <form v-if="body" ref="paper" class="grid min-w-0 grid-cols-1 gap-3" :inert="pending" @submit.prevent="load('correct')">
                <DocumentViewport :collapsible="!readOnly && !editing" :start-expanded>
                    <TemplatePage v-if="sheet.template" :key="editing ? 'edit' : current.revision"
                        v-model="body" v-model:processing-image="processingImage" :layout="sheet.template.layout"
                        :logo="sheet.logo_url" :fields :version-rows="rows" confirmed transcription
                        label="Texto de la transcripción" :read-only="!editing"/>
                    <article v-else class="mx-auto w-full max-w-3xl rounded-lg bg-[#fff] p-4 text-[#102f3c] sm:p-8">
                        <RichEditor :key="editing ? 'edit' : current.revision" v-model="body" v-model:processing-image="processingImage"
                            literal label="Texto de la transcripción" :read-only="!editing"/>
                    </article>
                </DocumentViewport>
                <div v-if="editing" class="sticky bottom-0 flex flex-wrap items-center justify-end gap-2 border-t border-line bg-white py-3">
                    <TButton variant="ghost" :disabled="pending || processingImage" @click="cancel">Cancelar</TButton>
                    <TButton type="submit" :loading="pending" :disabled="!dirty || processingImage">Guardar corrección</TButton>
                </div>
            </form>
            <DocumentViewport v-else :collapsible="!readOnly" :start-expanded padded>
                <MarkdownPreview :source="current.markdown"/>
            </DocumentViewport>
        </template>
        <TButton v-else-if="!pending" variant="secondary" class="justify-self-start" @click="open">Reintentar</TButton>
    </section>
</template>
