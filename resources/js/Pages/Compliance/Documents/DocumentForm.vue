<script setup lang="ts">
import { computed, defineAsyncComponent, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { FilePenLine, Paperclip } from 'lucide-vue-next'
import TField from '../../../Design/TField.vue'
import TButton from '../../../Design/TButton.vue'
import UploadField from '../Shared/UploadField.vue'
import PostForm from '../Evidence/PostForm.vue'
import WorkDialog from '../Shared/WorkDialog.vue'
import DocumentLink from './DocumentLink.vue'
import TextInput from '../Shared/TextInput.vue'
import { useDocumentText } from './documentText'
import { matches, type DocumentVersion, type Evidence } from '../types'

const MarkdownEditor = defineAsyncComponent(() => import('../Editor/MarkdownEditor.vue'))
const props = defineProps<{ data: Evidence; prior?: DocumentVersion }>()
defineEmits<{ saved: []; close: [] }>()
const kind = ref(props.prior?.kind ?? (props.data.officer ? 'policy' : 'procedure'))
const from = ref(props.data.today)
const until = ref(props.prior && props.prior.valid_until >= props.data.today ? props.prior.valid_until : '')
const confirmation = ref(props.prior?.confirmation === false ? '0' : '1')
const audience = ref(props.prior?.organization_wide ? '1' : '0')
const readingDays = ref<number|''>(props.prior?.reading_days ?? 10)
const readerSearch = ref('')
const editing = ref(true)
const changed = ref(false)
const body = ref('')
const loadBase = computed(() => props.prior?.mime === 'text/markdown' && !props.prior.damaged_at ? props.prior.id : undefined)
const { value: original, failed, pending, retry } = useDocumentText(() => loadBase.value, true)
watch(original, source => { body.value = source })
const dirty = computed(() => changed.value || body.value !== original.value)
function guard(event: BeforeUnloadEvent) {
    if (dirty.value) event.preventDefault()
}
onMounted(() => window.addEventListener('beforeunload', guard))
onBeforeUnmount(() => window.removeEventListener('beforeunload', guard))
</script>

<template>
    <WorkDialog :title="prior?'Nueva versión de '+prior.title:'Crear documento'" :wide="editing" :dirty @close="$emit('close')">
        <PostForm sticky-actions action="/evidencias/documentos" submit="Guardar borrador" :disabled="editing && (pending || failed || !body.trim())"
            @saved="$emit('saved')" @input="changed=true">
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
                <TextInput name="title" label="Título"/>
                <label>Empresa de registro<select required name="company_id"><option v-for="c in data.companies" :key="c.id" :value="c.id">{{c.name}}</option></select></label>
                <label>Tipo de documento<select v-model="kind" name="kind">
                    <option v-if="data.officer" value="policy">Política</option>
                    <option value="procedure">Procedimiento</option>
                    <option v-if="data.officer" value="annex">Anexo</option>
                </select></label>
            </div>
            <div class="col-span-full flex flex-wrap items-center gap-2" role="group" aria-label="Contenido de la versión">
                <TButton size="sm" :variant="editing?'primary':'secondary'" :aria-pressed="editing" @click="editing=true">
                    <template #icon><FilePenLine/></template>Editor visual
                </TButton>
                <TButton size="sm" :variant="editing?'secondary':'primary'" :aria-pressed="!editing" @click="editing=false">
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
                    <MarkdownEditor v-model="body" :baseline="loadBase?original:undefined"/>
                </div>
            </template>
            <template v-else>
                <p v-if="body!==original" class="col-span-full rounded-lg bg-warning-soft p-3">Solo se guardará el adjunto. Vuelve al editor para guardar el texto que escribiste.</p>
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
