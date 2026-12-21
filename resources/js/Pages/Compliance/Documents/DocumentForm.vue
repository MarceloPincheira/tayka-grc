<script setup lang="ts">
import { computed, defineAsyncComponent, onBeforeUnmount, onMounted, ref, shallowRef, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { FilePenLine, Paperclip } from 'lucide-vue-next'
import TField from '../../../Design/TField.vue'
import TButton from '../../../Design/TButton.vue'
import UploadField from '../Shared/UploadField.vue'
import PostForm from '../Evidence/PostForm.vue'
import WorkDialog from '../Shared/WorkDialog.vue'
import DocumentLink from './DocumentLink.vue'
import type { JSONContent } from '@tiptap/core'
import { cloneDocument, meaningful, pageOverrides, sampleFields, templateRequest, withLayout, type Catalogue, type Template } from '../Templates/template'
import type { PageSections } from '../Templates/pageSections'
import { useDocumentText } from './documentText'
import { classifications, draftVersionRows, type Classification } from './versionRows'
import { matches, type DocumentVersion, type Evidence } from '../types'

const TemplatePage = defineAsyncComponent(() => import('../Templates/TemplatePage.vue'))
const MarkdownEditor = defineAsyncComponent(() => import('../Editor/MarkdownEditor.vue'))
const props = defineProps<{ data: Evidence; prior?: DocumentVersion; initialTemplate?: Template }>()
defineEmits<{ saved: []; close: [] }>()
const kind = ref(props.prior?.kind ?? props.initialTemplate?.kind ?? (props.data.officer ? 'policy' : 'procedure'))
const from = ref(props.data.today)
const until = ref(props.prior && props.prior.valid_until >= props.data.today ? props.prior.valid_until : '')
const confirmation = ref(props.prior?.confirmation === false ? '0' : '1')
const audience = ref(props.prior?.organization_wide ? '1' : '0')
const readingDays = ref<number|''>(props.prior?.reading_days ?? 10)
const readerSearch = ref('')
const editing = ref(true)
const processingImage = ref(false)
const changed = ref(false)
const body = ref('')
const loadBase = computed(() => props.prior?.mime === 'text/markdown' && !props.prior.damaged_at ? props.prior.id : undefined)
const { value: original, preview, failed, pending, retry } = useDocumentText(() => loadBase.value, true)
const page = usePage<{ auth: { name: string } }>()
const classification = ref<Classification>('')
const nextNumber = computed(() => (props.prior?.number ?? 0) + 1)
const versionRows = computed(() => draftVersionRows(
    nextNumber.value, page.props.auth.name, classification.value, preview.value?.version_rows,
))
const title = ref(props.prior?.title ?? '')
const catalogue = shallowRef<Catalogue>()
const unavailable = ref(false)
const selected = shallowRef(props.initialTemplate)
const sections = shallowRef<PageSections>({})
const rich = shallowRef<JSONContent>(cloneDocument(props.initialTemplate?.body ?? {type:'doc'}))
const options = computed(() => withLayout(catalogue.value?.templates ?? [], preview.value?.template ?? props.initialTemplate)
    .filter(item => item.kind === kind.value))
const fields = computed(() => ({
    ...sampleFields(title.value || 'Título del documento', catalogue.value?.group_name),
    'documento.codigo': props.prior ? 'DOC-' + props.prior.document_id : 'Código por asignar',
    'documento.version': String(nextNumber.value),
    'documento.vigencia': from.value && until.value ? from.value + ' al ' + until.value : 'Por definir',
    'documento.historial': 'Historial al guardar',
}))
const controller = new AbortController()
onBeforeUnmount(() => controller.abort())
void templateRequest<Catalogue>('',undefined,controller.signal)
    .then(result => { catalogue.value = result })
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
    if (item) rich.value = buffer?.body ?? cloneDocument(preview.value?.editor_json ?? item.body)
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
                <p class="col-span-full text-muted">Partes de la v{{prior.number}}. Guardar crea un borrador independiente y conserva la versión vigente.</p>
            </template>
            <div v-else class="col-span-full grid min-w-0 gap-4 md:grid-cols-[2fr_1fr_1fr]">
                <TField v-model="title" name="title" label="Título" required maxlength="255"/>
                <label>Empresa de registro<select required name="company_id"><option v-for="c in data.companies" :key="c.id" :value="c.id">{{c.name}}</option></select></label>
                <label>Tipo de documento<select v-model="kind" name="kind" :disabled="processingImage">
                    <option v-if="data.officer" value="policy">Política</option>
                    <option value="procedure">Procedimiento</option>
                    <option v-if="data.officer" value="annex">Anexo</option>
                </select></label>
            </div>
            <div class="col-span-full flex flex-wrap items-center gap-2" role="group" aria-label="Contenido de la versión">
                <TButton size="sm" :variant="editing?'primary':'secondary'" :aria-pressed="editing" @click="editing=true">
                    <template #icon><FilePenLine/></template>Editor visual
                </TButton>
                <TButton size="sm" :variant="editing?'secondary':'primary'" :aria-pressed="!editing" :disabled="processingImage" @click="editing=false">
                    <template #icon><Paperclip/></template>Adjuntar archivo
                </TButton>
                <DocumentLink v-if="prior && !prior.damaged_at" class="ml-auto" :id="prior.id" :previewable="prior.previewable">
                    {{prior.previewable?'Consultar':'Descargar'}} original · v{{prior.number}}
                </DocumentLink>
            </div>
            <template v-if="editing">
                <p v-if="pending" role="status" class="col-span-full">Abriendo versión…</p>
                <div v-else-if="failed" role="alert" class="col-span-full text-danger">
                    No se pudo cargar la versión de partida.
                    <TButton size="sm" variant="ghost" @click="retry">Reintentar</TButton>
                </div>
                <div v-else class="col-span-full min-w-0">
                    <p v-if="prior && !loadBase" class="mb-3 rounded-lg bg-soft p-3">El archivo original se conserva. Copia aquí el texto que quieras revisar o importa un archivo Markdown.</p>
                    <div v-if="selected || options.length || unavailable" class="mb-4 flex flex-wrap items-end gap-3">
                        <label class="min-w-0 grow basis-64 sm:max-w-sm">Plantilla
                            <select :disabled="processingImage" :value="selected?.revision_id ?? 0" @change="selectTemplate(Number(($event.target as HTMLSelectElement).value))">
                                <option value="0">Sin plantilla · Markdown</option>
                                <option v-for="item in options" :key="item.revision_id" :value="item.revision_id">{{item.name}} · Rev. {{item.revision}}</option>
                            </select>
                        </label>
                        <label v-if="selected" class="min-w-0 grow basis-60 sm:max-w-xs">Clasificación de la información
                            <select v-model="classification" name="classification" @change="changed=true">
                                <option v-for="(label, code) in classifications" :key="code" :value="code">{{ label }}</option>
                            </select>
                        </label>
                        <p v-if="unavailable" role="status" class="text-sm text-muted">No se pudieron consultar las plantillas.</p>
                        <p v-else-if="selected || buffers.size" class="max-w-md text-sm text-muted">Solo se guardará el contenido del diseño seleccionado. Puedes volver al anterior mientras editas.</p>
                    </div>
                    <template v-if="selected">
                        <input type="hidden" name="template_revision_id" :value="selected.revision_id">
                        <input type="hidden" name="editor_json" :value="JSON.stringify(rich)">
                        <input v-if="Object.keys(sections).length" type="hidden" name="page_sections" :value="JSON.stringify(sections)">
                        <TemplatePage :key="selected.revision_id" v-model="rich" v-model:processing-image="processingImage" :layout="{...selected.layout, ...sections}" :fields
                            :original="selected.layout" :version-rows @change="changeSection"
                            :logo="catalogue?.logo_url ?? preview?.logo_url" label="Contenido del documento" @update:model-value="changed=true"/>
                    </template>
                    <MarkdownEditor v-else v-model="body" :baseline="loadBase?original:undefined"/>
                </div>
            </template>
            <template v-else>
                <p v-if="body!==original || selected" class="col-span-full rounded-lg bg-warning-soft p-3">Solo se guardará el adjunto. Vuelve al editor para guardar el texto que escribiste.</p>
                <UploadField/>
            </template>
            <label class="col-span-full">Origen o cambios de esta versión (opcional)
                <textarea name="source_note" rows="2" maxlength="500" placeholder="Indica qué cambió o con qué original contrastaste esta versión."/>
                <span class="ds-label">Nota interna para gestión y revisión. Se excluye de la biblioteca y de las exportaciones.</span>
            </label>
            <label>Vigente desde<input v-model="from" type="date" name="valid_from" required></label>
            <label>Vigente hasta<input v-model="until" type="date" name="valid_until" :min="from>data.today?from:data.today" required></label>
            <template v-if="kind!=='procedure'">
                <div class="col-span-full border-t border-line pt-4">
                    <h3>Distribución y lectura</h3>
                    <p class="ds-description">El acceso determina quién puede leer. La confirmación indica quién debe dejar constancia.</p>
                </div>
                <label>Acceso al publicar
                    <select v-model="audience" name="organization_wide">
                        <option value="0">Solo cuentas con permiso de lectura</option>
                        <option value="1">Toda la organización</option>
                    </select>
                </label>
                <label>Exigencia de esta versión<select v-model="confirmation" name="confirmation"><option value="1">Requerir confirmación</option><option value="0">Solo avisar</option></select></label>
                <p v-if="confirmation==='0'" class="text-muted">Todos los lectores recibirán el aviso de aprobación sin tener que confirmar la lectura.</p>
                <p v-if="audience==='1'" class="col-span-full rounded-lg bg-soft p-3">
                    La biblioteca incluirá esta versión para el personal de todas las sociedades con una cuenta habilitada y un contrato o asignación vigente.
                </p>
                <template v-if="confirmation==='1'">
                    <label>Plazo en días<input v-model="readingDays" type="number" name="reading_days" required min="1" max="3650"></label>
                    <p class="col-span-full text-muted">Todos los lectores recibirán un aviso al aprobar la versión. Solo deben confirmar quienes cumplan estos filtros.</p>
                    <label>Empresa de los destinatarios<select name="target_company_id"><option value="">Todas</option><option v-for="c in data.companies" :key="c.id" :value="c.id" :selected="c.id===prior?.target_company_id">{{c.name}}</option></select></label>
                    <label>Área<select name="area_id"><option value="">Todas</option><option v-for="c in data.areas" :key="c.id" :value="c.id" :selected="c.id===prior?.area_id">{{c.name}}</option></select></label>
                    <label>Cargo<select name="position_id"><option value="">Todos</option><option v-for="c in data.positions" :key="c.id" :value="c.id" :selected="c.id===prior?.position_id">{{c.name}}</option></select></label>
                </template>
                <input v-else type="hidden" name="reading_days" :value="prior?.reading_days??10">
            </template>
            <details v-if="!prior && data.users.length" class="col-span-full">
                <summary>Conceder acceso de lectura individual</summary>
                <TField v-if="data.users.length>5" v-model="readerSearch" type="search" label="Buscar lectores" @keydown.enter.prevent/>
                <fieldset class="mt-2 max-h-48 overflow-y-auto rounded-lg border border-line p-3">
                    <legend class="sr-only">Personas con acceso al documento</legend>
                    <p v-if="readerSearch && !data.users.some(u=>matches(u.name,readerSearch))" class="text-muted" role="status">Sin coincidencias. La selección se conserva.</p>
                    <label v-for="u in data.users" v-show="matches(u.name,readerSearch)" :key="u.id"><input type="checkbox" name="reader_ids[]" :value="u.id">{{u.name}}</label>
                </fieldset>
            </details>
        </PostForm>
    </WorkDialog>
</template>
