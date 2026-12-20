<script setup lang="ts">
import {computed,ref} from 'vue'
import {Plus,Download,Search} from 'lucide-vue-next'
import {matches,nameFor,documentKinds,stateNames,type Evidence,type DocumentVersion} from './types'
import TField from '../../Design/TField.vue'
import TButton from '../../Design/TButton.vue'
import TStatus from '../../Design/TStatus.vue'
import WorkDialog from './WorkDialog.vue'
import UploadField from './UploadField.vue'
import PostForm from './PostForm.vue'
import TextInput from './TextInput.vue'

const props=defineProps<{data:Evidence}>()
const creating=ref(false)
const search=ref('')
const filter=ref('')
const confirmation=ref('1')
const readingDays=ref<number|''>(10)
const from=ref(props.data.today)
const readerSearch=ref('')
const kind=ref<keyof typeof documentKinds>('procedure')
const prior=ref<DocumentVersion>()
const selected=ref<number>()
const decision=ref('')
const version=computed(()=>props.data.versions.find(v=>v.id===selected.value))
const latest=computed(()=>props.data.versions.find(v=>v.document_id===version.value?.document_id))
const availableStates=computed(()=>[...new Set(props.data.versions.map(state))])
const files=computed(()=>props.data.versions.filter(v=>(!filter.value || filter.value===state(v)) && matches([v.title,documentKinds[v.kind],nameFor(props.data.companies,v.company_id)].join(' '),search.value)))
const readers=computed(()=>version.value?props.data.readers[version.value.document_id]??[]:[])
function create(item?:DocumentVersion) {
    selected.value=undefined
    prior.value=item
    from.value=props.data.today
    confirmation.value='1'
    readingDays.value=item?.reading_days??10
    readerSearch.value=''
    kind.value=item?.kind??(props.data.officer?'policy':'procedure')
    creating.value=true
}
function view(id:number) {
    decision.value=''
    selected.value=id
}
function saved() {
    creating.value=false
    filter.value=''
    if (!prior.value) search.value=''
}
function obsolete(v:DocumentVersion){
    return !!v.obsolete_at && v.obsolete_at.slice(0,10)<=props.data.today
}
function state(v:DocumentVersion){
    if(v.damaged_at)return 'Archivo dañado'
    if(v.current)return 'Vigente'
    if(obsolete(v))return 'Obsoleta'
    if(v.status==='published' && v.valid_until<props.data.today)return 'Vencida'
    return stateNames[v.status]
}
</script>
<template>
    <section class="ds-panel grid gap-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div><h2>Versiones documentales</h2><p role="status" class="ds-description">{{files.length===1?'1 versión disponible':files.length+' versiones disponibles'}}</p></div>
            <TButton v-if="data.manage" @click="create()"><template #icon><Plus/></template>Crear documento</TButton>
        </div>
        <div v-if="data.versions.length" class="flex flex-wrap items-end gap-3">
            <div class="w-full sm:max-w-md sm:flex-1">
                <TField v-model="search" type="search" label="Buscar documento" placeholder="Nombre, tipo o empresa"><template #icon><Search/></template></TField>
            </div>
            <label class="min-w-44">Estado
                <select v-model="filter">
                    <option value="">Todos</option>
                    <option v-for="option in availableStates" :key="option">{{option}}</option>
                </select>
            </label>
            <TButton v-if="search || filter" variant="ghost" @click="search='';filter=''">Limpiar filtros</TButton>
        </div>
        <p v-if="!files.length" class="empty">{{data.versions.length?'Sin coincidencias. Cambia la búsqueda o limpia los filtros.':'No hay versiones disponibles para tu función.'}}</p>
        <ul v-else class="divide-y divide-line">
            <li v-for="v in files" :key="v.id" class="flex flex-wrap items-center gap-3 py-4">
                <div class="mr-auto"><h3>{{v.title}} · v{{v.number}}</h3>
                    <p class="ds-description">{{documentKinds[v.kind]}} · <template v-if="data.companies.length">{{nameFor(data.companies,v.company_id)}} · </template>{{v.valid_from}} al {{v.valid_until}}</p>
                </div>
                <TStatus :tone="v.damaged_at?'danger':v.current?'success':v.status==='review'?'info':v.status==='observed'?'warning':'neutral'">{{state(v)}}</TStatus>
                <TButton variant="secondary" size="sm" aria-haspopup="dialog" :aria-label="'Ver versión '+v.number+' de '+v.title" @click="view(v.id)">Ver versión</TButton>
                <TButton v-if="data.manage && (v.kind!=='policy' || data.officer)" variant="ghost" size="sm" @click="create(v)">Nueva versión</TButton>
            </li>
        </ul>
    </section>
    <WorkDialog v-if="creating" :title="prior?'Nueva versión de '+prior.title:'Crear documento'" @close="creating=false">
        <PostForm action="/evidencias/documentos" submit="Guardar borrador" @saved="saved">
            <template v-if="prior">
                <input type="hidden" name="title" :value="prior.title">
                <input type="hidden" name="kind" :value="prior.kind">
                <input type="hidden" name="company_id" :value="prior.company_id">
                <input type="hidden" name="document_id" :value="prior.document_id">
                <div v-if="prior.status==='observed'" class="col-span-full rounded-lg bg-warning-soft p-3">
                    <h3>Cambios solicitados en la versión {{prior.number}}</h3>
                    <p class="mt-1 whitespace-pre-line">{{prior.comment}}</p>
                </div>
                <p class="col-span-full text-muted">Se creará una versión independiente. Los lectores actuales conservarán su acceso.</p>
            </template>
            <template v-else>
                <TextInput name="title" label="Título" class="col-span-full"/>
                <label>Empresa<select required name="company_id"><option v-for="c in data.companies" :key="c.id" :value="c.id">{{c.name}}</option></select></label>
                <label>Tipo de documento<select v-model="kind" name="kind">
                    <option v-if="data.officer" value="policy">Política</option><option value="procedure">Procedimiento</option>
                </select></label>
            </template>
            <UploadField/>
            <label>Vigente desde<input v-model="from" type="date" name="valid_from" required></label>
            <label>Vigente hasta<input type="date" name="valid_until" :min="from>data.today?from:data.today" required></label>
            <template v-if="kind==='policy'">
                <h3 class="col-span-full">Confirmación de lectura</h3>
                <label>Exigencia de esta versión<select v-model="confirmation" name="confirmation"><option value="1">Requerir confirmación</option><option value="0">Solo avisar</option></select></label>
                <p v-if="confirmation==='0'" class="text-muted">Todos los lectores recibirán el aviso de aprobación sin tener que confirmar la lectura.</p>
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
    <WorkDialog v-if="version" :title="version.title+' · v'+version.number" @close="selected=undefined">
        <article class="grid gap-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <strong>{{state(version)}} · {{documentKinds[version.kind]}}</strong>
                <a v-if="!version.damaged_at" :href="'/evidencias/versiones/'+version.id"><Download :size="16" aria-hidden="true"/>Descargar versión</a>
            </div>
            <p>Vigencia del {{version.valid_from}} al {{version.valid_until}}</p>
            <p v-if="version.obsolete_at" class="text-muted">Obsolescencia desde {{version.obsolete_at.slice(0,10)}}</p>
            <div v-if="version.status==='observed'" class="grid justify-items-start gap-3 rounded-lg bg-warning-soft p-4">
                <h3>Cambios solicitados</h3>
                <p class="whitespace-pre-line">{{version.comment}}</p>
                <TButton v-if="latest && latest.number>version.number" variant="secondary" @click="view(latest.id)">Ver versión {{latest.number}}</TButton>
                <TButton v-else-if="data.manage && (version.kind!=='policy' || data.officer)" @click="create(version)">Crear versión corregida</TButton>
            </div>
            <p v-else-if="version.comment" class="whitespace-pre-line">{{version.comment}}</p>
            <template v-if="!version.damaged_at">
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
                <template v-if="version.kind==='policy' && version.published_at">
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
        </article>
    </WorkDialog>
</template>
