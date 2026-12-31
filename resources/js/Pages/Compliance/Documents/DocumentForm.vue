<script setup lang="ts">
import { computed, defineAsyncComponent, onBeforeUnmount, onMounted, ref, shallowRef, useId, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { FilePenLine, Paperclip } from 'lucide-vue-next'
import TField from '../../../Design/TField.vue'
import TButton from '../../../Design/TButton.vue'
import UploadField from '../Shared/UploadField.vue'
import PostForm from '../Evidence/PostForm.vue'
import WorkDialog from '../Shared/WorkDialog.vue'
import DocumentLink from './DocumentLink.vue'
import DistributionSettings from './DistributionSettings.vue'
import type { JSONContent } from '@tiptap/core'
import { cloneDocument, meaningful, pageOverrides, sampleFields, templateRequest, withLayout, type Catalogue, type Template } from '../Templates/template'
import type { PageSections } from '../Templates/pageSections'
import { useDocumentText } from './documentText'
import { documentPeriod, type TranscribedDraft } from './libraryContent'
import { rowsWithHashes, useDocumentHashes } from './documentHashes'
import { classifications, draftVersionRows, type Classification } from './versionRows'
import type { DocumentVersion, Evidence } from '../types'

const TemplatePage = defineAsyncComponent(() => import('../Templates/TemplatePage.vue'))
const MarkdownEditor = defineAsyncComponent(() => import('../Editor/MarkdownEditor.vue'))
const props = defineProps<{ data: Evidence; prior?: DocumentVersion; initialTemplate?: Template; fromTranscription?: TranscribedDraft }>()
defineEmits<{ saved: []; close: [] }>()
const kind = ref(props.prior?.kind ?? props.initialTemplate?.kind ?? (props.data.officer ? 'policy' : 'procedure'))
const from = ref(props.data.today)
const priorEnd = props.prior?.valid_until
const until = ref(priorEnd && priorEnd >= props.data.today ? priorEnd : '')
const untilHint = useId()
const editing = ref(true)
const companyId = ref(props.data.creationCompanies[0]?.id)
const scope = computed(() => props.prior ?? props.data.creationCompanies.find(company => company.id === companyId.value))
watch(scope, current => {
    if (!current?.can_upload) editing.value = true
})
const processingImage = ref(false)
const changed = ref(false)
const body = ref('')
const loadBase = computed(() => props.prior?.can_file && props.prior.mime === 'text/markdown' && !props.prior.damaged_at ? props.prior.id : undefined)
const { value: original, preview, failed, pending, retry } = useDocumentText(() => loadBase.value, true)
const { data: hashes } = useDocumentHashes(() => preview.value?.template ? preview.value.id : undefined)
const page = usePage<{ auth: { name: string; sgsiGroup: string | null; corporateName: string | null } }>()
const group = computed(() => page.props.auth.sgsiGroup)
const classification = ref<Classification>('')
const nextNumber = computed(() => (props.prior?.number ?? 0) + 1)
const versionRows = computed(() => draftVersionRows(
    nextNumber.value, page.props.auth.name, classification.value, rowsWithHashes(preview.value?.version_rows ?? [], hashes.value),
))
const title = ref(props.prior?.title ?? '')
const catalogue = shallowRef<Catalogue>()
const unavailable = ref(false)
const selected = shallowRef(props.initialTemplate)
const sections = shallowRef<PageSections>({})
const rich = shallowRef<JSONContent>(cloneDocument(props.fromTranscription?.body ?? props.initialTemplate?.body ?? {type:'doc'}))
const loadingDesign = computed(() => !!props.fromTranscription && !catalogue.value && !unavailable.value)
const options = computed(() => withLayout(catalogue.value?.templates ?? [], preview.value?.template ?? props.initialTemplate)
    .filter(item => item.kind === kind.value))
const fields = computed(() => ({
    ...sampleFields(title.value || 'Título del documento', catalogue.value ? catalogue.value.group_name : page.props.auth.corporateName),
    'documento.codigo': props.prior ? 'DOC-' + props.prior.document_id : 'Código por asignar',
    'documento.version': String(nextNumber.value),
    'documento.vigencia': documentPeriod(from.value, until.value),
    'documento.historial': 'Historial al guardar',
}))
const controller = new AbortController()
onBeforeUnmount(() => controller.abort())
if (props.data.manage) void templateRequest<Catalogue>('',undefined,controller.signal)
    .then(result => {
        catalogue.value = result
        if (props.fromTranscription) {
            selected.value = options.value.find(item => item.revision_id === props.fromTranscription?.revisionId)
        }
    })
    .catch(() => { unavailable.value = true })
watch(preview, file => {
    body.value = file?.content ?? ''
    classification.value = file?.classification ?? ''
    if (file?.template && file.editor_json) {
        selected.value = file.template
        sections.value = file.page_sections ?? {}
        rich.value = cloneDocument(file.editor_json)
    }
})
function changeSection(patch: PageSections) {
    if (!selected.value) return
    sections.value = pageOverrides(selected.value.layout, {...sections.value, ...patch})
    changed.value = true
}
// Cada diseño conserva sus cambios hasta cerrar el formulario.
const buffers = new Map<number, { body: JSONContent; sections: PageSections }>()
function selectTemplate(id: number) {
    if (selected.value) buffers.set(selected.value.revision_id, { body: rich.value, sections: sections.value })
    const item = options.value.find(item => item.revision_id === id)
    selected.value = item
    const buffer = buffers.get(id)
    sections.value = buffer?.sections ?? {}
    if (item && !props.fromTranscription) rich.value = buffer?.body ?? cloneDocument(preview.value?.editor_json ?? item.body)
    changed.value = true
}
watch(kind, () => {
    if (selected.value && selected.value.kind !== kind.value) selectTemplate(0)
})
const dirty = computed(() => changed.value || processingImage.value || body.value !== original.value)
function guard(event: BeforeUnloadEvent) {
    if (dirty.value) event.preventDefault()
}
onMounted(() => window.addEventListener('beforeunload', guard))
onBeforeUnmount(() => window.removeEventListener('beforeunload', guard))
</script>

<template>
    <WorkDialog :title="prior?'Nueva versión de '+prior.title:'Crear documento'" :wide="editing" :dirty @close="$emit('close')"
        cancel-message="¿Quieres cancelar la edición del documento? Se descartarán los cambios sin guardar." v-slot="{cancel}">
        <PostForm sticky-actions action="/evidencias/documentos" submit="Guardar borrador" :disabled="editing && (pending || failed || processingImage || (selected ? !meaningful(rich) : !body.trim()))"
            @saved="$emit('saved')" @input="changed=true">
            <template #secondary="{processing}">
                <TButton variant="secondary" :disabled="processing || processingImage" @click="cancel">Cancelar</TButton>
            </template>
            <template #actions="{processing}">
                <p v-if="!processing" class="text-xs text-muted">
                    Guardar crea un borrador. Para publicarlo, primero debes enviarlo a revisión.
                </p>
            </template>
            <div class="col-span-full">
                <h3>1. Datos del documento</h3>
                <p v-if="prior" class="ds-description">
                    Partes de la versión {{ prior.number }}. La versión vigente se conserva mientras se revisa el nuevo borrador.
                </p>
                <p v-else-if="!group" class="ds-description">Elige un título fácil de buscar y la empresa que registrará el documento.</p>
                <p v-if="group" class="ds-description wrap-anywhere">
                    Esta versión se registrará en el SGSI de <strong>{{ group }}</strong>.
                    <template v-if="prior">Se conserva la empresa de registro del documento.</template>
                    <template v-else-if="kind !== 'procedure'">Más abajo puedes definir quién podrá leerla.</template>
                </p>
            </div>
            <template v-if="prior">
                <input type="hidden" name="title" :value="prior.title">
                <input type="hidden" name="kind" :value="prior.kind">
                <input type="hidden" name="company_id" :value="prior.company_id">
                <input type="hidden" name="document_id" :value="prior.document_id">
                <input type="hidden" name="base_version_id" :value="prior.id">
                <div v-if="prior.status==='observed'" class="col-span-full rounded-lg bg-warning-soft p-3">
                    <h3>Cambios solicitados en la versión {{prior.number}}</h3>
                    <p class="mt-1 whitespace-pre-line">{{prior.comment}}</p>
                </div>
            </template>
            <div v-else class="col-span-full grid min-w-0 gap-4" :class="group ? 'md:grid-cols-[2fr_1fr]' : 'md:grid-cols-[2fr_1fr_1fr]'">
                <TField v-model="title" name="title" label="Título" required maxlength="255"/>
                <label v-if="!group">Empresa de registro
                    <select required name="company_id" v-model="companyId">
                        <option v-for="company in data.creationCompanies" :key="company.id" :value="company.id">{{ company.name }}</option>
                    </select>
                </label>
                <label>Tipo de documento
                    <select v-model="kind" name="kind" :disabled="processingImage">
                        <option v-if="data.officer" value="policy">Política</option>
                        <option value="procedure">Procedimiento</option>
                        <option v-if="data.officer" value="annex">Anexo</option>
                    </select>
                </label>
            </div>
            <div class="col-span-full border-t border-line pt-4">
                <h3>2. Contenido</h3>
                <p class="ds-description">Escribe con el editor visual<template v-if="scope?.can_upload"> o adjunta un archivo. Solo se guardará la opción seleccionada</template>.</p>
            </div>
            <div class="col-span-full flex flex-wrap items-center gap-2" role="group" aria-label="Contenido de la versión">
                <TButton size="sm" :variant="editing?'primary':'secondary'" :aria-pressed="editing" @click="editing=true">
                    <template #icon><FilePenLine/></template>Editor visual
                </TButton>
                <TButton v-if="scope?.can_upload" size="sm" :variant="editing?'secondary':'primary'" :aria-pressed="!editing" :disabled="processingImage" @click="editing=false">
                    <template #icon><Paperclip/></template>Adjuntar archivo
                </TButton>
                <DocumentLink v-if="prior && !prior.damaged_at && ((prior.previewable && prior.can_file) || prior.can_download)" class="ml-auto"
                    :id="prior.id" :previewable="prior.previewable && prior.can_file" :allow-download="prior.can_download" :allow-export="prior.can_export">
                    {{prior.previewable && prior.can_file?'Consultar':'Descargar'}} original · v{{prior.number}}
                </DocumentLink>
            </div>
            <template v-if="editing">
                <p v-if="pending || loadingDesign" role="status" class="col-span-full">Abriendo versión…</p>
                <div v-else-if="failed" role="alert" class="col-span-full text-danger">
                    No se pudo cargar la versión de partida.
                    <TButton size="sm" variant="ghost" @click="retry">Reintentar</TButton>
                </div>
                <div v-else class="col-span-full min-w-0">
                    <p v-if="fromTranscription" class="mb-3 rounded-lg bg-soft p-3">
                        {{ selected ? 'Contenido de la transcripción. Puedes cambiar la plantilla sin perder el texto.' : 'La plantilla cambió. Elige una compatible para usar la transcripción.' }}
                    </p>
                    <p v-else-if="prior && !loadBase" class="mb-3 rounded-lg bg-soft p-3">El archivo original se conserva. Copia aquí el texto que quieras revisar o importa un archivo Markdown.</p>
                    <div v-if="selected || options.length || unavailable" class="mb-4 flex flex-wrap items-end gap-3">
                        <label class="min-w-0 grow basis-64 sm:max-w-sm">Plantilla
                            <select :disabled="processingImage" :value="selected?.revision_id ?? 0" @change="selectTemplate(Number(($event.target as HTMLSelectElement).value))">
                                <option v-if="fromTranscription" value="0" disabled>Selecciona una plantilla</option>
                                <option v-else value="0">Sin plantilla · Markdown</option>
                                <option v-for="item in options" :key="item.revision_id" :value="item.revision_id">{{item.name}} · Rev. {{item.revision}}</option>
                            </select>
                        </label>
                        <label v-if="selected" class="min-w-0 grow basis-60 sm:max-w-xs">Clasificación de la información
                            <select v-model="classification" name="classification" @change="changed=true">
                                <option v-for="(label, code) in classifications" :key="code" :value="code">{{ label }}</option>
                            </select>
                        </label>
                        <p v-if="unavailable" role="status" class="text-sm text-muted">No se pudieron consultar las plantillas.</p>
                        <p v-else-if="!fromTranscription && (selected || buffers.size)" class="max-w-md text-sm text-muted">Solo se guardará el contenido del diseño seleccionado. Puedes volver al anterior mientras editas.</p>
                    </div>
                    <template v-if="selected">
                        <input type="hidden" name="template_revision_id" :value="selected.revision_id">
                        <input type="hidden" name="editor_json" :value="JSON.stringify(rich)">
                        <input v-if="Object.keys(sections).length" type="hidden" name="page_sections" :value="JSON.stringify(sections)">
                        <TemplatePage :key="selected.revision_id" v-model="rich" v-model:processing-image="processingImage" :layout="{...selected.layout, ...sections}" :fields
                            :original="selected.layout" :version-rows @change="changeSection"
                            :logo="catalogue?.logo_url ?? preview?.logo_url" label="Contenido del documento" @update:model-value="changed=true"/>
                    </template>
                    <MarkdownEditor v-else-if="!fromTranscription" v-model="body" :baseline="loadBase?original:undefined"/>
                </div>
            </template>
            <template v-else>
                <p v-if="body!==original || selected" class="col-span-full rounded-lg bg-warning-soft p-3">Solo se guardará el adjunto. Vuelve al editor para guardar el texto que escribiste.</p>
                <UploadField/>
            </template>
            <label class="col-span-full">Origen o cambios de esta versión (opcional)
                <textarea name="source_note" rows="2" maxlength="500" placeholder="Indica qué cambió o con qué original contrastaste esta versión."/>
                <span class="ds-label">Nota interna del historial de cambios. Solo la verán quienes gestionan o revisan el documento. Se omite en las descargas.</span>
            </label>
            <div class="col-span-full border-t border-line pt-4">
                <h3>3. Vigencia</h3>
                <p class="ds-description">Una vez publicada, la versión entra en vigor a partir de la fecha de inicio.</p>
            </div>
            <label>Vigente desde
                <input v-model="from" type="date" name="valid_from" required>
            </label>
            <div>
                <label>Vigente hasta (opcional)
                    <input v-model="until" type="date" name="valid_until" :min="from > data.today ? from : data.today" :aria-describedby="untilHint">
                </label>
                <p :id="untilHint" class="mt-1 text-xs leading-5 text-muted">Déjalo en blanco para guardar sin vencimiento.</p>
            </div>
            <DistributionSettings v-if="scope?.can_readers || kind !== 'procedure'" :data :prior :procedure="kind === 'procedure'"/>
        </PostForm>
    </WorkDialog>
</template>
