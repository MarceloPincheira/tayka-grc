<script setup lang="ts">
import { computed, ref } from 'vue'
import { Plus, Download, Search, History, ArrowUpRight } from 'lucide-vue-next'
import { matches, nameFor, documentKinds, stateNames, type Evidence, type DocumentVersion } from '../types'
import TField from '../../../Design/TField.vue'
import TButton from '../../../Design/TButton.vue'
import TStatus from '../../../Design/TStatus.vue'
import WorkDialog from '../Shared/WorkDialog.vue'
import PostForm from '../Evidence/PostForm.vue'
import DocumentForm from './DocumentForm.vue'
import Transcription from './Transcription.vue'
import DocumentReader from './DocumentReader.vue'
import DocumentLink from './DocumentLink.vue'

const props = defineProps<{ data: Evidence }>()
const creating = ref(false)
const search = ref('')
const filter = ref('')
const kind = ref('')
const prior = ref<DocumentVersion>()
const selected = ref<number>()
const decision = ref('')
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
        const company = nameFor(props.data.companies, last.company_id)
        const terms = [last.title, documentKinds[last.kind], 'DOC-'+last.document_id, company, ...uses.map(u=>u.code)].join(' ')
        const readable = current?.previewable ? current : last.previewable ? last : undefined
        return { last, current, readable, versions, uses, terms, company }
    })
})
const series = computed(() => records.value.find(row => row.last.document_id===version.value?.document_id))
const latest = computed(() => series.value?.last)
const readers = computed(() => version.value ? props.data.readers[version.value.document_id]??[] : [])
const files = computed(() => records.value.filter(row => {
    if ((kind.value && row.last.kind!==kind.value) || !matches(row.terms,search.value)) return false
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
function clear() {
    search.value=''
    kind.value=''
    filter.value=''
}
function create(item?:DocumentVersion) {
    selected.value=undefined
    prior.value=item
    creating.value=true
}
function view(id:number) {
    decision.value=''
    selected.value=id
}
function saved() {
    creating.value=false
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
    if(v.status==='published' && v.valid_until<props.data.today)return 'Vencida'
    if(v.status==='published' && v.valid_from>props.data.today)return 'Programada'
    return stateNames[v.status]
}
</script>
<template>
    <section class="ds-panel grid gap-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2>Control documental</h2>
                <p role="status" class="ds-description">{{files.length===1?'1 documento':files.length+' documentos'}} · {{files.filter(r=>r.current).length}} con versión vigente</p>
            </div>
            <TButton v-if="data.manage" @click="create()"><template #icon><Plus/></template>Crear documento</TButton>
        </div>
        <div v-if="records.length" class="flex flex-wrap items-end gap-3">
            <div class="min-w-0 grow basis-56">
                <TField v-model="search" type="search" label="Buscar documento" placeholder="Título, ID, empresa o código de control"><template #icon><Search/></template></TField>
            </div>
            <label class="grow sm:grow-0">Tipo
                <select v-model="kind">
                    <option value="">Todos</option>
                    <option v-for="(name,id) in documentKinds" :key="id" :value="id">{{name}}</option>
                </select>
            </label>
            <label class="grow sm:grow-0">Estado o uso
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
            <TButton v-if="search || filter || kind" variant="ghost" @click="clear">Limpiar filtros</TButton>
        </div>
        <p v-if="!files.length" class="empty">{{records.length?'Sin coincidencias. Cambia la búsqueda o limpia los filtros.':'No hay documentos para tu cuenta. Aquí podrás consultar sus versiones y su vigencia.'}}</p>
        <div v-else>
            <div class="hidden grid-cols-[minmax(0,1.6fr)_1fr_1fr_8rem] gap-3 rounded-lg bg-soft px-3 py-3 text-xs font-semibold text-muted lg:grid">
                <span>Documento</span><span>Vigente</span><span>Ficha de la última versión</span><span class="text-right">Edición</span>
            </div>
            <ul class="divide-y divide-line">
                <li v-for="{last,current,readable,versions,company,uses} in files" :key="last.document_id"
                    class="grid min-w-0 items-center gap-3 py-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,1.6fr)_1fr_1fr_8rem] lg:px-3">
                    <div class="min-w-0">
                        <h3>{{last.title}}</h3>
                        <p class="ds-description text-xs">DOC-{{last.document_id}} · {{documentKinds[last.kind]}}<template v-if="data.companies.length"> · {{company}}</template></p>
                        <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1">
                            <DocumentLink v-if="readable" :id="readable.id" previewable
                                :aria-label="'Leer versión '+readable.number+' de '+readable.title">
                                Leer versión {{readable.number}}
                            </DocumentLink>
                            <button v-if="versions.length>1 || uses.length" class="inline-flex items-center gap-1 text-xs font-semibold text-brand hover:underline" @click="view(last.id)">
                                <History :size="14" aria-hidden="true"/>Historial ({{versions.length}})<template v-if="uses.length"> · Ver controles</template>
                            </button>
                        </div>
                    </div>
                    <div class="grid justify-items-start gap-1">
                        <template v-if="current">
                            <button v-if="current.id!==last.id" class="font-semibold text-brand hover:underline" aria-haspopup="dialog"
                                :aria-label="'Vigente · v'+current.number+' de '+current.title" @click="view(current.id)">Vigente · v{{current.number}}</button>
                            <TStatus v-else tone="success">Vigente · v{{current.number}}</TStatus>
                            <span class="ds-label">Hasta {{current.valid_until}}</span>
                            <span v-if="current.organization_wide" class="ds-label">Toda la organización</span>
                        </template>
                        <span v-else class="text-sm text-muted">Sin versión vigente</span>
                    </div>
                    <div class="grid justify-items-start gap-1">
                        <button class="inline-flex items-center gap-1 font-semibold text-brand hover:underline" aria-haspopup="dialog"
                            :aria-label="'Ver versión '+last.number+' de '+last.title" @click="view(last.id)">
                            Ver versión {{last.number}} <ArrowUpRight :size="15" aria-hidden="true"/>
                        </button>
                        <TStatus v-if="!last.current" :tone="last.damaged_at?'danger':last.status==='review'?'info':last.status==='observed'?'warning':'neutral'">{{state(last)}}</TStatus>
                        <span v-else class="ds-label">Publicada</span>
                    </div>
                    <TButton v-if="data.manage && last.can_manage && (last.kind==='procedure' || data.officer)" variant="secondary" size="sm" @click="create(last)">Nueva versión</TButton>
                    <span v-else class="text-right text-xs text-muted">Solo consulta</span>
                </li>
            </ul>
        </div>
    </section>
    <DocumentForm v-if="creating" :data :prior @close="creating=false" @saved="saved"/>
    <WorkDialog panel v-if="version" :key="version.id" :title="version.title+' · v'+version.number" @close="selected=undefined">
        <article class="grid min-w-0 gap-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <strong>{{state(version)}} · {{documentKinds[version.kind]}}</strong>
                <span class="ds-label">DOC-{{version.document_id}} · {{version.valid_from}} al {{version.valid_until}}</span>
                <a v-if="!version.damaged_at && !version.previewable" :href="'/evidencias/versiones/'+version.id"><Download :size="16" aria-hidden="true"/>Descargar versión</a>
            </div>
            <p class="text-muted"><strong>Acceso al publicar</strong> · {{version.organization_wide?'Toda la organización':'Cuentas autorizadas'}}</p>
            <DocumentReader v-if="version.previewable" :key="version.status" :id="version.id"/>
            <Transcription v-else-if="!version.damaged_at && (version.transcribed || (version.can_manage && ['application/pdf','application/vnd.openxmlformats-officedocument.wordprocessingml.document'].includes(version.mime)))"
                :id="version.id" :transcribed="version.transcribed"/>
            <div v-if="version.status==='observed'" class="grid justify-items-start gap-3 rounded-lg bg-warning-soft p-4">
                <h3>Cambios solicitados</h3>
                <p class="whitespace-pre-line">{{version.comment}}</p>
                <TButton v-if="latest && latest.number>version.number" variant="secondary" @click="view(latest.id)">Ver versión {{latest.number}}</TButton>
                <TButton v-else-if="data.manage && (version.kind==='procedure' || data.officer)" @click="create(version)">Crear versión corregida</TButton>
            </div>
            <p v-else-if="version.comment" class="whitespace-pre-line">{{version.comment}}</p>
            <p v-if="version.superseded" class="rounded-lg bg-soft p-4 text-muted">Esta edición se conserva en el historial. Solo la última versión se puede tramitar.</p>
            <template v-else-if="!version.damaged_at">
                <PostForm v-if="version.can_manage && version.status==='draft'" :action="'/evidencias/versiones/'+version.id+'/transicion'" submit="Enviar a revisión">
                    <input type="hidden" name="action" value="review">
                </PostForm>
                <PostForm v-else-if="version.can_approve && version.status==='review'" :action="'/evidencias/versiones/'+version.id+'/transicion'" submit="Registrar decisión">
                    <p v-if="decision==='observe'" class="col-span-full text-muted">Indica qué debe corregirse. La corrección se presentará en una nueva versión.</p>
                    <p v-else class="col-span-full text-muted">Al aprobar se enviará un aviso a todos los lectores. El documento estará disponible una vez publicado y vigente.</p>
                    <label>Decisión<select v-model="decision" name="action" required><option value="">Elige una opción</option><option value="approve">Aprobar</option><option value="observe">Solicitar cambios</option></select></label>
                    <label>Comentario{{decision==='observe'?' (obligatorio)':''}}<textarea name="comment" maxlength="4000" :required="decision==='observe'"/></label>
                </PostForm>
                <PostForm v-else-if="version.can_manage && version.status==='approved'" :action="'/evidencias/versiones/'+version.id+'/transicion'" submit="Publicar versión">
                    <input type="hidden" name="action" value="publish">
                </PostForm>
                <details name="version-task" v-else-if="version.can_manage && version.status==='published' && !obsolete(version)">
                    <summary>Retirar versión</summary>
                    <PostForm danger :action="'/evidencias/versiones/'+version.id+'/transicion'" submit="Marcar como obsoleta">
                        <p class="col-span-full">{{version.valid_from>data.today?'Se cancelará la entrada en vigor. La versión vigente conservará su plazo hasta el siguiente reemplazo.':'Los lectores dejarán de tener acceso a esta versión de inmediato.'}} Se conservará el historial.</p>
                        <input type="hidden" name="action" value="obsolete">
                    </PostForm>
                </details>
            </template>
            <template v-if="version.can_manage">
                <details name="version-task">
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
                        <p v-if="!data.history[version.id]?.length" class="text-muted">Sin lecturas registradas.</p>
                        <p v-for="event in data.history[version.id]" :key="event.id" class="mb-2">{{event.reader||event.person}} · {{event.read_on}} {{event.proof}}</p>
                        <PostForm v-if="data.people.length" class="mt-4" :action="'/evidencias/versiones/'+version.id+'/constancia'" submit="Registrar constancia">
                            <label>Persona sin cuenta<select name="person_id" required><option v-for="p in data.people" :key="p.id" :value="p.id">{{p.name}}</option></select></label>
                            <label>Fecha de lectura<input type="date" name="read_on" required :min="version.valid_from" :max="data.today"></label>
                            <label class="col-span-full">Constancia o referencia verificable<textarea name="proof" required maxlength="4000"/></label>
                        </PostForm>
                    </details>
                </template>
            </template>
            <details v-if="version.source_note || (series && (series.versions.length>1 || series.uses.length))" class="rounded-xl border border-line p-4">
                <summary>Historial y vínculos</summary>
                <p v-if="version.source_note" class="whitespace-pre-line text-muted">{{version.source_note}}</p>
                <div v-if="series && series.versions.length>1" class="flex flex-wrap items-center gap-2">
                    <span class="text-sm font-semibold">Historial</span>
                    <template v-for="other in series.versions" :key="other.id">
                        <span v-if="version.id===other.id" class="text-sm font-bold">v{{other.number}} · {{state(other)}}</span>
                        <TButton v-else variant="secondary" size="sm" :aria-label="'Ver versión '+other.number+' de '+other.title" @click="view(other.id)">v{{other.number}} · {{state(other)}}</TButton>
                    </template>
                </div>
                <div v-if="series?.uses.length" class="grid gap-1">
                    <h3>Evaluaciones vinculadas por versión</h3>
                    <template v-for="v in series.versions" :key="v.id">
                        <a v-for="link in data.documentUses[v.id]" :key="link.scope_id+'-'+link.control_id"
                            :href="'/controles?control_id='+link.control_id+'&scope_id='+link.scope_id+'&date='+(link.assessed_on<link.period_from?link.period_from:link.assessed_on)">
                            v{{v.number}} · {{link.code}} {{link.name}} · {{link.company}} · {{link.service}} <ArrowUpRight :size="14" aria-hidden="true"/>
                        </a>
                    </template>
                </div>
            </details>
        </article>
    </WorkDialog>
</template>
