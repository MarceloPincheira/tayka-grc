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
const kind=ref<keyof typeof documentKinds>('procedure')
const prior=ref<DocumentVersion>()
const selected=ref<number>()
const version=computed(()=>props.data.versions.find(v=>v.id===selected.value))
const files=computed(()=>props.data.versions.filter(v=>matches(v.title+' '+documentKinds[v.kind],search.value)))
const readers=computed(()=>version.value?props.data.readers[version.value.document_id]??[]:[])
function create(item?:DocumentVersion) {
    prior.value=item
    kind.value=item?.kind??(props.data.officer?'policy':'procedure')
    creating.value=true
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
            <div><h2>Versiones documentales</h2><p role="status" class="ds-description">{{files.length}} versiones disponibles para tu función</p></div>
            <TButton v-if="data.manage" @click="create()"><template #icon><Plus/></template>Crear documento</TButton>
        </div>
        <TField v-model="search" label="Buscar por nombre o tipo"><template #icon><Search/></template></TField>
        <p v-if="!files.length" class="empty">Sin versiones para esta consulta.</p>
        <ul class="divide-y divide-line">
            <li v-for="v in files" :key="v.id" class="flex flex-wrap items-center gap-3 py-4">
                <div class="mr-auto"><h3>{{v.title}} · v{{v.number}}</h3>
                    <p class="ds-description">{{documentKinds[v.kind]}} · {{v.valid_from}} al {{v.valid_until}}</p>
                </div>
                <TStatus :tone="v.damaged_at?'danger':v.current?'success':v.status==='review'?'info':'neutral'">{{state(v)}}</TStatus>
                <TButton variant="secondary" size="sm" @click="selected=v.id">Ver versión</TButton>
                <TButton v-if="data.manage && (v.kind!=='policy' || data.officer)" variant="ghost" size="sm" @click="create(v)">Nueva versión</TButton>
            </li>
        </ul>
    </section>
    <WorkDialog v-if="creating" :title="prior?'Nueva versión de '+prior.title:'Crear documento'" @close="creating=false">
        <PostForm action="/evidencias/documentos" submit="Guardar borrador" @saved="creating=false">
            <template v-if="prior">
                <input type="hidden" name="title" :value="prior.title">
                <input type="hidden" name="kind" :value="prior.kind">
                <input type="hidden" name="company_id" :value="prior.company_id">
                <input type="hidden" name="document_id" :value="prior.document_id">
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
            <label>Vigente desde<input type="date" name="valid_from" :value="data.today" required></label>
            <label>Vigente hasta<input type="date" name="valid_until" :min="data.today" required></label>
            <template v-if="kind==='policy'">
                <h3 class="col-span-full">Confirmación de lectura</h3>
                <label>Exigencia de esta versión<select name="confirmation"><option value="1">Requerir confirmación</option><option value="0">Solo avisar</option></select></label>
                <label>Plazo en días<input type="number" name="reading_days" required min="1" max="3650" :value="prior?.reading_days??10"></label>
                <p class="col-span-full text-muted">El aviso llega a todos los lectores al aprobar. Solo deben confirmar quienes cumplan los filtros indicados.</p>
                <label>Empresa<select name="target_company_id"><option value="">Todas</option><option v-for="c in data.companies" :key="c.id" :value="c.id" :selected="c.id===prior?.target_company_id">{{c.name}}</option></select></label>
                <label>Área<select name="area_id"><option value="">Todas</option><option v-for="c in data.areas" :key="c.id" :value="c.id" :selected="c.id===prior?.area_id">{{c.name}}</option></select></label>
                <label>Cargo<select name="position_id"><option value="">Todos</option><option v-for="c in data.positions" :key="c.id" :value="c.id" :selected="c.id===prior?.position_id">{{c.name}}</option></select></label>
            </template>
            <fieldset v-if="!prior" class="col-span-full max-h-48 overflow-y-auto rounded-lg border border-line p-3">
                <legend class="font-medium">Conceder acceso de lectura</legend>
                <label v-for="u in data.users" :key="u.id"><input type="checkbox" name="reader_ids[]" :value="u.id">{{u.name}}</label>
            </fieldset>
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
            <p v-if="version.comment">{{version.comment}}</p>
            <template v-if="!version.damaged_at">
                <PostForm v-if="version.can_manage && version.status==='draft'" :action="'/evidencias/versiones/'+version.id+'/transicion'" submit="Enviar a revisión">
                    <input type="hidden" name="action" value="review">
                </PostForm>
                <PostForm v-else-if="version.can_approve && version.status==='review'" :action="'/evidencias/versiones/'+version.id+'/transicion'" submit="Registrar decisión">
                    <p class="col-span-full text-muted">Al aprobar se enviará un aviso a todos los lectores. El documento estará disponible una vez publicado y vigente.</p>
                    <label>Decisión<select name="action" required><option value="">Elige una opción</option><option value="approve">Aprobar</option><option value="observe">Solicitar cambios</option></select></label>
                    <label>Comentario<textarea name="comment" maxlength="4000"/></label>
                </PostForm>
                <PostForm v-else-if="version.can_manage && version.status==='approved'" :action="'/evidencias/versiones/'+version.id+'/transicion'" submit="Publicar versión">
                    <input type="hidden" name="action" value="publish">
                </PostForm>
                <details v-else-if="version.can_manage && version.status==='published' && !obsolete(version)">
                    <summary>Retirar versión</summary>
                    <PostForm danger :action="'/evidencias/versiones/'+version.id+'/transicion'" submit="Marcar como obsoleta">
                        <p class="col-span-full">{{version.valid_from>data.today?'Se cancelará la entrada en vigor. La versión vigente conservará su plazo hasta el siguiente reemplazo.':'Los lectores dejarán de tener acceso a esta versión de inmediato.'}} Se conservará el historial.</p>
                        <input type="hidden" name="action" value="obsolete">
                    </PostForm>
                </details>
            </template>
            <template v-if="version.can_manage">
                <details>
                    <summary>Accesos individuales al documento</summary>
                    <ul class="mb-4 divide-y divide-line">
                        <li v-for="reader in readers" :key="reader.user_id" class="flex items-center justify-between gap-3 py-2">
                            {{nameFor(data.users,reader.user_id)}} · {{reader.granted_at.slice(0,10)}}
                            <PostForm inline :action="'/evidencias/documentos/'+version.document_id+'/acceso'" submit="Revocar" danger>
                                <input type="hidden" name="user_id" :value="reader.user_id"><input type="hidden" name="enabled" value="0">
                            </PostForm>
                        </li>
                    </ul>
                    <PostForm :action="'/evidencias/documentos/'+version.document_id+'/acceso'" submit="Conceder lectura">
                        <input type="hidden" name="enabled" value="1">
                        <label class="col-span-full">Persona con cuenta<select name="user_id" required>
                            <option v-for="u in data.users.filter(u=>!readers.some(r=>r.user_id===u.id))" :key="u.id" :value="u.id">{{u.name}}</option>
                        </select></label>
                    </PostForm>
                </details>
                <template v-if="version.kind==='policy' && version.published_at">
                    <details v-if="data.pending[version.id]?.length">
                        <summary>Lecturas pendientes · {{data.pending[version.id].length}}</summary>
                        <p v-for="recipient in data.pending[version.id]" :key="recipient.id" class="flex flex-wrap items-center justify-between gap-3 py-2">
                            {{recipient.name}}
                            <TStatus :tone="recipient.due_on<data.today?'danger':'warning'">Plazo {{recipient.due_on}}</TStatus>
                        </p>
                    </details>
                    <details>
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
