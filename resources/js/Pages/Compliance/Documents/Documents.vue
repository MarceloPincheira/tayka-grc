<script setup lang="ts">
import { computed, defineAsyncComponent, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { Plus, Download, Search, History, Link2, ScanText, BookOpen, File, FileWarning, FileLock2 } from 'lucide-vue-next'
import { matches, nameFor, documentKinds, stateNames, type Evidence, type DocumentVersion } from '../types'
import TField from '../../../Design/TField.vue'
import TButton from '../../../Design/TButton.vue'
import TStatus from '../../../Design/TStatus.vue'
import TSortHeader from '../../../Design/TSortHeader.vue'
import { useTableSort } from '../../../Design/tableSort'
import WorkDialog from '../Shared/WorkDialog.vue'
import PostForm from '../Evidence/PostForm.vue'
import DocumentForm from './DocumentForm.vue'
import DocumentReader from './DocumentReader.vue'
import DocumentHashes from './DocumentHashes.vue'
import VersionHistory from './VersionHistory.vue'
import LibraryTitle from './LibraryTitle.vue'
import { availability, contentLabels, documentIdentity, documentPeriod, formatName, libraryDestination, libraryUrl, mayOpenApprovals, mayTranscribe, versionDate, type Availability, type TranscribedDraft } from './libraryContent'

const Transcription = defineAsyncComponent(() => import('./Transcription.vue'))
const DocumentApprovals = defineAsyncComponent(() => import('./DocumentApprovals.vue'))
const props = defineProps<{ data: Evidence }>()
const creating = ref(false)
const search = ref('')
const filter = ref('')
const kind = ref('')
const prior = ref<DocumentVersion>()
const fromTranscription = ref<TranscribedDraft>()
const access = ref<Availability | ''>('')
const editingTranscript = ref(false)
const dirtyTranscript = ref(false)
const versionInfo = ref<HTMLElement>()
const contentIcons = { direct: BookOpen, transcribed: ScanText, file: File, damaged: FileWarning, restricted: FileLock2 }
const page = usePage<{ auth: { nav: string[] } }>()
const query = new URL(page.url, window.location.origin).searchParams
type Opening = 'history' | 'uses' | 'read' | 'transcribe' | 'approvals'
const opening = ref<Opening | undefined>(query.get('panel') === 'aprobaciones' ? 'approvals' : undefined)
const loadApprovals = ref(opening.value === 'approvals')
const initialPanel = computed(() => opening.value === 'history' || opening.value === 'uses' ? opening.value : undefined)
const startExpanded = computed(() => opening.value === 'read' || opening.value === 'transcribe')
const selected = ref(libraryDestination(query, 'documentos', props.data.versions))
const decision = ref('')
const reviewComment = ref('')
const dirtyReview = computed(() => decision.value !== '' || reviewComment.value !== '')
const version = computed(() => props.data.versions.find(v => v.id===selected.value))
const records = computed(() => {
    const grouped = new Map<number, DocumentVersion[]>()
    for (const v of props.data.versions) {
        const versions = grouped.get(v.document_id)
        if (versions) versions.push(v)
        else grouped.set(v.document_id, [v])
    }
    return Array.from(grouped.values(), versions => {
        versions.sort((a,b) => b.number-a.number)
        const last = versions[0]
        const current = versions.find(v => v.current)
        const uses = versions.flatMap(v => props.data.documentUses[v.id] ?? [])
        const identity = documentIdentity(last, props.data.companies)
        const terms = [last.title, documentKinds[last.kind], 'DOC-'+last.document_id, identity, ...uses.map(u=>u.code)].join(' ')
        const content = availability(last)
        return { last, current, content, versions, uses, terms, identity }
    })
})
const series = computed(() => records.value.find(row => row.last.document_id===version.value?.document_id))
const latest = computed(() => series.value?.last)
const readers = computed(() => version.value ? props.data.readers[version.value.document_id]??[] : [])
const files = computed(() => records.value.filter(row => {
    if ((kind.value && row.last.kind!==kind.value) || !matches(row.terms,search.value)) return false
    if (access.value && access.value !== row.content) return false
    switch (filter.value) {
        case 'current': return !!row.current
        case 'missing': return !row.current
        case 'organization': return row.current?.organization_wide
        case 'uses': return row.uses.length>0
        case '': return true
        default: return state(row.last)===filter.value
    }
}))
const availableStates = computed(() => [...new Set(records.value.map(row=>state(row.last)))].filter(s=>s!=='Vigente'))
const order = useTableSort(() => files.value, {
    document: row => [row.last.title, row.last.document_id],
    content: row => contentLabels[row.content],
    status: row => [state(row.last), row.current?.valid_until],
    actions: row => [mayCreate(row.last) ? 'Nueva versión' : 'Ver versión', row.last.title],
})
function clear() {
    search.value=''
    access.value=''
    kind.value=''
    filter.value=''
}
function mayCreate(item: DocumentVersion) {
    return item.can_update && !item.superseded
}
function useTranscription(draft: TranscribedDraft) {
    const item = version.value
    if (item && mayCreate(item)) create(item, draft)
}
// Registrar la decisión desmonta el formulario al cambiar el estado de la versión.
watch([selected, () => version.value?.status], () => {
    decision.value = ''
    reviewComment.value = ''
})
function confirmDiscardReview() {
    return !dirtyReview.value || window.confirm('Hay cambios sin guardar en la revisión. ¿Quieres descartarlos?')
}
function guardReview(event: BeforeUnloadEvent) {
    if (dirtyReview.value) event.preventDefault()
}
const stopGuard = router.on('before', ({ detail: { visit } }) => {
    if (visit.method === 'get' && !visit.prefetch) return confirmDiscardReview()
})
onMounted(() => window.addEventListener('beforeunload', guardReview))
onBeforeUnmount(() => {
    stopGuard()
    window.removeEventListener('beforeunload', guardReview)
})
function create(item?:DocumentVersion, draft?: TranscribedDraft) {
    if (!confirmDiscardReview()) return
    fromTranscription.value = draft
    closeVersion()
    prior.value=item
    creating.value=true
}
function selectVersion(id?: number) {
    selected.value = id
    const url = libraryUrl('documentos', id, query)
    if (page.url !== url) router.replace({ url, preserveScroll: true, preserveState: true })
}
function closeVersion() {
    selectVersion()
    opening.value = undefined
    loadApprovals.value = false
    editingTranscript.value = false
    dirtyTranscript.value = false
}
async function view(id: number, target?: Opening) {
    if (editingTranscript.value || !confirmDiscardReview()) return
    const switching = !!version.value
    opening.value = target
    loadApprovals.value = target === 'approvals'
    selectVersion(id)
    if (switching) {
        await nextTick()
        versionInfo.value?.focus({ preventScroll: true })
        versionInfo.value?.scrollIntoView({ block: 'start' })
    }
}
function closeForm() {
    creating.value = false
    fromTranscription.value = undefined
}
function saved() {
    closeForm()
    access.value=''
    filter.value=''
    kind.value=''
    if (!prior.value) search.value=''
}
function obsolete(v:DocumentVersion){
    return !!v.obsolete_at && v.obsolete_at.slice(0,10)<=props.data.today
}
function state(v:DocumentVersion){
    if(v.damaged_at)return 'Archivo dañado'
    if(v.superseded)return 'Sustituida'
    if(v.current)return 'Vigente'
    if(obsolete(v))return 'Obsoleta'
    if(v.status==='published' && v.valid_until && v.valid_until<props.data.today)return 'Vencida'
    if(v.status==='published' && v.valid_from>props.data.today)return 'Programada'
    return stateNames[v.status]
}
</script>
<template>
    <section class="ds-panel grid gap-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2>Políticas, procedimientos y anexos</h2>
                <p class="ds-description">Al evaluar un control puedes asociar una versión publicada y vigente.</p>
                <p role="status" class="ds-description">{{files.length===1?'1 documento':files.length+' documentos'}} · {{files.filter(r=>r.current).length}} con versión vigente</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <TButton v-if="search || filter || kind || access" variant="ghost" size="sm" class="max-sm:px-1" @click="clear">Limpiar filtros</TButton>
                <TButton v-if="data.can_create" @click="create()"><template #icon><Plus/></template>Crear documento</TButton>
            </div>
        </div>
        <p v-if="selected !== undefined && !version" class="empty" role="status">
            La versión del enlace no está disponible para tu cuenta.
            <TButton size="sm" variant="ghost" @click="closeVersion">Volver al listado</TButton>
        </p>
        <div v-if="records.length" class="grid grid-cols-2 items-end gap-3 md:flex md:flex-wrap">
            <div class="col-span-full min-w-0 grow basis-56">
                <TField v-model="search" type="search" label="Buscar documento" placeholder="Título, ID, organización, empresa o control"><template #icon><Search/></template></TField>
            </div>
            <label class="min-w-0">Tipo
                <select v-model="kind">
                    <option value="">Todos</option>
                    <option v-for="(name,id) in documentKinds" :key="id" :value="id">{{name}}</option>
                </select>
            </label>
            <label class="min-w-0">Disponibilidad
                <select v-model="access">
                    <option value="">Todas</option>
                    <option v-for="(label, value) in contentLabels" :key="value" :value>{{ label }}</option>
                </select>
            </label>
            <label class="col-span-full min-w-0">Estado o uso
                <select v-model="filter">
                    <option value="">Todos</option>
                    <option value="current">Con versión vigente</option>
                    <option value="missing">Sin versión vigente</option>
                    <option value="organization">Toda la organización</option>
                    <option value="uses">Con evaluaciones vinculadas</option>
                    <optgroup label="Estado de la última versión">
                        <option v-for="option in availableStates" :key="option">{{option}}</option>
                    </optgroup>
                </select>
            </label>
        </div>
        <p v-if="!files.length" class="empty">{{records.length?'Sin coincidencias. Cambia la búsqueda o limpia los filtros.':'No hay documentos para tu cuenta. Aquí podrás consultar sus versiones y su vigencia.'}}</p>
        <div v-else>
            <div class="library-grid flex flex-wrap items-center gap-y-1 rounded-lg bg-soft px-3 py-2 text-xs font-semibold text-muted xl:grid">
                <TSortHeader as="div" :order column="document" label="Documento" />
                <TSortHeader as="div" :order column="content" label="Disponibilidad" />
                <TSortHeader as="div" :order column="status" label="Estado" />
                <TSortHeader as="div" :order column="actions" label="Acciones" class="xl:text-right" />
            </div>
            <ul class="divide-y divide-line">
                <li v-for="{last,current,content,versions,identity,uses} in order.rows.value" :key="last.document_id"
                    class="library-grid grid min-w-0 items-center gap-3 py-4">
                    <div class="min-w-0 max-xl:col-span-full">
                        <h3 class="text-sm" :aria-label="last.title">
                            <LibraryTitle :version="last" @view="view"/>
                        </h3>
                        <p class="mt-1 text-xs leading-5 text-muted [overflow-wrap:anywhere]">
                            DOC-{{ last.document_id }} · v{{ last.number }} · {{ documentKinds[last.kind] }} · {{ formatName(last.mime) }}
                            <template v-if="identity"> · {{ identity }}</template>
                        </p>
                        <div v-if="versions.length > 1 || uses.length" class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-xs font-semibold text-brand">
                            <button type="button" aria-haspopup="dialog" class="inline-flex min-h-6 items-center gap-1 hover:underline"
                                @click="view(last.id, 'history')">
                                <History :size="14" aria-hidden="true"/>Historial ({{ versions.length }})
                            </button>
                            <button v-if="uses.length" type="button" aria-haspopup="dialog"
                                class="inline-flex min-h-6 items-center gap-1 hover:underline" @click="view(last.id, 'uses')">
                                <Link2 :size="14" aria-hidden="true"/>Ver controles ({{ uses.length }})
                            </button>
                        </div>
                    </div>
                    <div class="grid justify-items-start gap-1.5">
                        <span class="inline-flex items-center gap-1.5 text-sm font-medium"
                            :class="{ 'text-muted': content === 'file', 'text-danger': content === 'damaged', 'text-brand': content === 'transcribed' }">
                            <component :is="contentIcons[content]" :size="16" aria-hidden="true" class="shrink-0"/>
                            {{ contentLabels[content] }}
                        </span>
                        <button v-if="mayTranscribe(last)" type="button" class="text-xs font-semibold text-brand hover:underline"
                            :aria-label="'Transcribir y leer '+last.title+' · v'+last.number" aria-haspopup="dialog" @click="view(last.id, 'transcribe')">
                            Transcribir y leer
                        </button>
                        <a v-else-if="content === 'file' && last.can_download" :href="'/evidencias/versiones/'+last.id" class="text-xs font-semibold text-brand hover:underline">
                            Descargar original
                        </a>
                    </div>
                    <div class="grid justify-items-start gap-1">
                        <TStatus :tone="last.damaged_at ? 'danger' : last.current ? 'success' : last.status === 'review' ? 'info' : last.status === 'observed' ? 'warning' : 'neutral'">
                            {{ state(last) }}
                        </TStatus>
                        <div v-if="current && current.id !== last.id" class="grid gap-1 text-xs">
                            <span class="font-semibold text-muted">Vigente · v{{ current.number }}</span>
                            <LibraryTitle :version="current" short @view="view"/>
                        </div>
                        <span v-if="current" class="text-xs text-muted">{{ current.valid_until ? 'Hasta ' + versionDate(current.valid_until) : 'Sin vencimiento' }}</span>
                        <span v-if="current?.organization_wide" class="text-xs text-muted">Toda la organización</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 max-sm:col-span-full sm:justify-end">
                        <TButton size="sm" variant="ghost" aria-haspopup="dialog"
                            :aria-label="'Ver versión '+last.number+' de '+last.title" @click="view(last.id)">
                            Ver versión
                        </TButton>
                        <TButton v-if="mayCreate(last)" variant="secondary" size="sm" @click="create(last)">
                            Nueva versión
                        </TButton>
                    </div>
                </li>
            </ul>
        </div>
    </section>
    <DocumentForm v-if="creating" :data :prior :from-transcription @close="closeForm" @saved="saved"/>
    <WorkDialog v-if="version" reading :title="version.title+' · v'+version.number" :dirty="dirtyTranscript || dirtyReview" @close="closeVersion">
        <article :key="version.id" class="grid min-w-0 grid-cols-1 gap-4">
            <div ref="versionInfo" tabindex="-1" class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
                <strong>{{state(version)}} · {{documentKinds[version.kind]}}</strong>
                <span v-if="version.sgsi_group_name" class="min-w-0 wrap-anywhere">{{ version.sgsi_group_name }}</span>
                <span class="text-muted">DOC-{{version.document_id}} · {{ documentPeriod(version.valid_from, version.valid_until) }}</span>
                <span class="text-muted sm:ml-auto">Acceso al publicar · {{version.organization_wide?'Toda la organización':'Cuentas autorizadas'}}</span>
            </div>
            <details v-if="mayOpenApprovals(version) && !editingTranscript" class="rounded-lg border border-line p-3"
                :open="opening === 'approvals'" @toggle="loadApprovals ||= ($event.currentTarget as HTMLDetailsElement).open">
                <summary class="cursor-pointer">Aprobaciones e impacto</summary>
                <DocumentApprovals v-if="loadApprovals" :id="version.id" :kind="version.kind" :officer="data.officer"/>
            </details>
            <div v-if="version.can_publish && version.status==='approved' && !version.superseded && !version.damaged_at && !editingTranscript"
                class="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-soft px-4 py-3">
                <p class="text-sm">Esta versión está aprobada y pendiente de publicación.</p>
                <PostForm :action="'/evidencias/versiones/'+version.id+'/transicion'" submit="Publicar versión">
                    <input type="hidden" name="action" value="publish">
                </PostForm>
            </div>
            <VersionHistory v-if="series" :inert="editingTranscript" :versions="series.versions" :uses="data.documentUses" :state
                :selected="version.id" :initial="initialPanel" @view="view"/>
            <DocumentReader v-if="availability(version) === 'direct'" :key="version.status" :id="version.id" :allow-download="version.can_download" :allow-export="version.can_export" collapsible :start-expanded/>
            <template v-else-if="!version.damaged_at">
                <a v-if="version.can_download && (!version.transcribed || !version.can_file)" :href="'/evidencias/versiones/'+version.id" class="inline-flex items-center gap-2 justify-self-start">
                    <Download :size="16" aria-hidden="true"/>Descargar versión
                </a>
                <Transcription v-if="version.can_file && (version.transcribed || mayTranscribe(version))" :allow-download="version.can_download" :id="version.id"
                    :transcribed="version.transcribed" :generate="opening === 'transcribe'" :start-expanded
                    v-model:editing="editingTranscript" @dirty="dirtyTranscript=$event"
                    :allow-draft="mayCreate(version) && data.manage" @draft="useTranscription"/>
                <DocumentHashes v-else-if="version.can_file" :id="version.id"/>
            </template>
            <div v-show="!editingTranscript" class="grid min-w-0 grid-cols-1 gap-4">
                <div v-if="version.status==='observed'" class="grid justify-items-start gap-3 rounded-lg bg-warning-soft p-4">
                    <h3>Cambios solicitados</h3>
                    <p class="whitespace-pre-line">{{version.comment}}</p>
                    <TButton v-if="latest && latest.number>version.number" variant="secondary" @click="view(latest.id)">Ver versión {{latest.number}}</TButton>
                    <TButton v-else-if="mayCreate(version)" @click="create(version)">Crear versión corregida</TButton>
                </div>
                <p v-else-if="version.comment" class="whitespace-pre-line">{{version.comment}}</p>
                <p v-if="version.superseded" class="rounded-lg bg-soft p-4 text-muted">Esta edición se conserva en el historial. Solo la última versión se puede tramitar.</p>
                <template v-else-if="!version.damaged_at">
                    <PostForm v-if="version.can_submit && version.status==='draft'" :action="'/evidencias/versiones/'+version.id+'/transicion'" submit="Enviar a revisión">
                        <input type="hidden" name="action" value="review">
                    </PostForm>
                    <PostForm v-else-if="(version.can_approve || version.can_review) && version.status==='review'" :action="'/evidencias/versiones/'+version.id+'/transicion'" submit="Registrar decisión">
                        <p v-if="decision==='observe' || !version.can_approve" class="col-span-full text-muted">Indica qué debe corregirse. La corrección se presentará en una nueva versión.</p>
                        <p v-else class="col-span-full text-muted">Al aprobar se enviará un aviso a todos los lectores. El documento estará disponible una vez publicado y vigente.</p>
                        <label>Decisión<select v-model="decision" name="action" required><option value="">Elige una opción</option><option v-if="version.can_approve" value="approve">Aprobar</option><option v-if="version.can_review" value="observe">Solicitar cambios</option></select></label>
                        <label>Comentario{{decision==='observe'?' (obligatorio)':''}}<textarea v-model="reviewComment" name="comment" maxlength="4000" :required="decision==='observe'"/></label>
                    </PostForm>
                    <details name="version-task" v-else-if="version.can_obsolete && version.status==='published' && !obsolete(version)">
                        <summary>Retirar versión</summary>
                        <PostForm danger :action="'/evidencias/versiones/'+version.id+'/transicion'" submit="Marcar como obsoleta">
                            <p class="col-span-full">{{version.valid_from>data.today?'Se cancelará la entrada en vigor. La versión vigente conservará su plazo hasta el siguiente reemplazo.':'Los lectores dejarán de tener acceso a esta versión de inmediato.'}} Se conservará el historial.</p>
                            <input type="hidden" name="action" value="obsolete">
                        </PostForm>
                    </details>
                </template>
                <template v-if="version.can_readers || version.can_external">
                    <details v-if="version.can_readers" name="version-task">
                        <summary>Accesos individuales al documento</summary>
                        <p v-if="version.organization_wide" class="mb-3 text-muted">Revocar un permiso individual no elimina el acceso que concede la difusión a toda la organización.</p>
                        <ul class="mb-4 divide-y divide-line">
                            <li v-for="reader in readers" :key="reader.user_id" class="flex items-center justify-between gap-3 py-2">
                                {{nameFor(data.users,reader.user_id)}} · {{reader.granted_at.slice(0,10)}}
                                <PostForm inline :action="'/evidencias/documentos/'+version.document_id+'/acceso'" submit="Revocar" danger>
                                    <input type="hidden" name="user_id" :value="reader.user_id"><input type="hidden" name="enabled" value="0">
                                </PostForm>
                            </li>
                        </ul>
                        <PostForm v-if="data.users.some(u=>!readers.some(r=>r.user_id===u.id))" :action="'/evidencias/documentos/'+version.document_id+'/acceso'" submit="Conceder lectura">
                            <input type="hidden" name="enabled" value="1">
                            <label class="col-span-full">Persona con cuenta<select name="user_id" required>
                                <option value="" disabled selected>Selecciona una persona</option>
                                <option v-for="u in data.users.filter(u=>!readers.some(r=>r.user_id===u.id))" :key="u.id" :value="u.id">{{u.name}}</option>
                            </select></label>
                        </PostForm>
                        <p v-else class="text-muted">No hay más personas disponibles para conceder acceso.</p>
                    </details>
                    <template v-if="version.kind!=='procedure' && version.published_at">
                        <details name="version-task" v-if="data.pending[version.id]?.length">
                            <summary>Lecturas pendientes · {{data.pending[version.id].length}}</summary>
                            <p v-for="recipient in data.pending[version.id]" :key="recipient.id" class="flex flex-wrap items-center justify-between gap-3 py-2">
                                {{recipient.name}}
                                <TStatus :tone="recipient.due_on<data.today?'danger':'warning'">Plazo {{recipient.due_on}}</TStatus>
                            </p>
                        </details>
                        <details name="version-task">
                            <summary>Confirmaciones y constancias externas</summary>
                            <p v-if="version.can_readers && !data.history[version.id]?.length" class="text-muted">Sin lecturas registradas.</p>
                            <p v-for="event in data.history[version.id]" :key="event.id" class="mb-2 wrap-anywhere">
                                Lectura #{{event.id}} · {{event.reader||event.person}} · {{event.read_on}} {{event.proof}}
                            </p>
                            <PostForm v-if="version.can_external && data.people.length" class="mt-4" :action="'/evidencias/versiones/'+version.id+'/constancia'" submit="Registrar constancia">
                                <label>Persona sin cuenta<select name="person_id" required><option v-for="p in data.people" :key="p.id" :value="p.id">{{p.name}}</option></select></label>
                                <label>Fecha de lectura<input type="date" name="read_on" required :min="version.valid_from" :max="data.today"></label>
                                <label class="col-span-full">Constancia o referencia verificable<textarea name="proof" required maxlength="4000"/></label>
                            </PostForm>
                        </details>
                    </template>
                </template>
            </div>
        </article>
    </WorkDialog>
</template>

<style scoped>
@reference "../../../../css/app.css";
.library-grid {
    @apply grid-cols-2 gap-x-3 sm:grid-cols-[1fr_1fr_15rem] xl:grid-cols-[minmax(0,1fr)_10rem_10rem_15rem] xl:px-3;
}
</style>
