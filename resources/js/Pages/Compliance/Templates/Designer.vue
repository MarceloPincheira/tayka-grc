<script setup lang="ts">
import { computed, onMounted, onScopeDispose, ref } from 'vue'
import { BookOpen, Eye, PencilLine, Save } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import TField from '../../../Design/TField.vue'
import WorkDialog from '../Shared/WorkDialog.vue'
import { documentKinds } from '../types'
import TemplateSettings from './TemplateSettings.vue'
import TemplatePage from './TemplatePage.vue'
import { referenceVersionRows } from '../Documents/versionRows'
import { cloneDocument, copyTemplate, draftPayload, RevisionConflict, meaningful, sampleFields, templateRequest, type Catalogue, type Draft, type Template } from './template'

const props = defineProps<{ initial: Draft | Template; catalogue: Catalogue; readOnly: boolean; officer: boolean }>()
const emit = defineEmits<{ saved:[item:Template,refresh:boolean]; close:[]; use:[item:Template] }>()
const draft = ref(cloneDocument(props.initial))
const original = JSON.stringify(props.initial)
const dirty = computed(() => !props.readOnly && JSON.stringify(draft.value) !== original)
const current = computed(() => {
    const item = props.initial
    if ('revision_id' in item) return props.catalogue.templates.find(t => t.revision_id === item.revision_id)
})
const processingImage = ref(false)
const conflict = ref(false)
function guard(event:BeforeUnloadEvent) {
    if (dirty.value || processingImage.value) event.preventDefault()
}
onMounted(() => window.addEventListener('beforeunload',guard))
const fields = computed(() => sampleFields(draft.value.name || 'Título del documento',props.catalogue.group_name))
const busy = ref<'preview' | 'save'>()
const error = ref('')
const pdf = ref('')
const controller = new AbortController()
function closePdf() {
    if (pdf.value) URL.revokeObjectURL(pdf.value)
    pdf.value = ''
}
onScopeDispose(() => {
    window.removeEventListener('beforeunload',guard)
    controller.abort()
    closePdf()
})
async function submit(action:'preview' | 'save') {
    if (busy.value || processingImage.value) return
    error.value = ''
    const duplicate = conflict.value && action === 'save'
    const payload = draftPayload(duplicate ? copyTemplate(draft.value) : draft.value)
    if (!payload.name && action === 'save') {
        error.value = 'Indica un nombre para identificar la plantilla.'
        return
    }
    if (!meaningful(payload.body)) {
        error.value = 'Añade contenido al cuerpo de la plantilla.'
        return
    }
    busy.value = action
    try {
        if (action === 'preview') {
            const {name,kind,body,layout} = payload
            const file = await templateRequest<Blob>('/vista',{name:name || 'Título del documento',kind,body,layout}, controller.signal)
            if (!controller.signal.aborted) pdf.value = URL.createObjectURL(file)
        } else {
            const result = await templateRequest<{template:Template}>('',payload,controller.signal)
            emit('saved',result.template,duplicate)
        }
    } catch (exception) {
        if (exception instanceof RevisionConflict) conflict.value = true
        error.value = exception instanceof Error ? exception.message : 'No se pudo completar la operación.'
    } finally {
        busy.value = undefined
    }
}
</script>

<template>
    <WorkDialog wide :dirty :title="readOnly ? draft.name : 'id' in draft ? 'Editar plantilla' : 'Nueva plantilla'"
        cancel-message="¿Quieres cancelar la edición de la plantilla? Se descartarán los cambios sin guardar." @close="emit('close')">
        <template #header="{cancel}">
            <div class="flex flex-wrap items-center gap-2 border-b border-line px-5 pb-3 sm:px-7">
                <p class="mr-auto text-sm text-muted">
                    {{ 'revision' in draft ? 'Revisión '+draft.revision+' · ' : '' }}{{pdf ? 'Muestra de impresión' : 'Vista de diseño'}} con datos de ejemplo
                </p>
                <template v-if="pdf">
                    <a class="mr-2 text-sm font-semibold text-brand hover:underline" :href="pdf" target="_blank" rel="noopener">Abrir PDF</a>
                    <TButton size="sm" variant="secondary" @click="closePdf"><template #icon><PencilLine/></template>Volver al diseño</TButton>
                </template>
                <TButton v-else-if="officer" size="sm" variant="secondary" :disabled="!!busy || processingImage" :loading="busy==='preview'" @click="submit('preview')">
                    <template #icon><Eye/></template>Vista previa PDF
                </TButton>
                <div v-if="!readOnly" class="flex flex-wrap gap-2">
                    <TButton size="sm" variant="secondary" :disabled="!!busy || processingImage" @click="cancel">Cancelar</TButton>
                    <TButton v-if="!pdf" size="sm" :disabled="!!busy || processingImage" :loading="busy==='save'" @click="submit('save')">
                        <template #icon><Save/></template>{{ conflict ? 'Guardar como copia' : 'id' in draft ? 'Guardar revisión' : 'Guardar plantilla' }}
                    </TButton>
                </div>
                <TButton v-else-if="!pdf && current" size="sm" :disabled="!!busy || processingImage" @click="emit('use',current)">
                    <template #icon><BookOpen/></template>Usar esta plantilla
                </TButton>
            </div>
            <p v-if="error" role="alert" class="mt-2 px-5 text-sm text-danger sm:px-7">{{error}}</p>
        </template>
        <iframe v-if="pdf" class="h-[65dvh] w-full rounded-lg border border-line" title="Vista previa de impresión" :src="pdf"/>
        <div v-else class="grid items-start gap-5" :class="{'lg:grid-cols-[minmax(0,1fr)_18rem]':!readOnly}" :inert="!!busy">
            <aside v-if="!readOnly" class="grid min-w-0 gap-3 lg:sticky lg:top-0 lg:col-start-2 lg:row-start-1 lg:max-h-[calc(92dvh-10rem)] lg:overflow-y-auto lg:px-1 lg:pb-3">
                <TField v-model="draft.name" label="Nombre de la plantilla" placeholder="Ej. Plan de continuidad" maxlength="120" required/>
                <label>Tipo de documento<select v-model="draft.kind">
                    <option v-for="(text,key) in documentKinds" :key="key" :value="key">{{text}}</option>
                </select></label>
                <TemplateSettings v-model="draft.layout" :logo="catalogue.logo_url"/>
            </aside>
            <TemplatePage v-model="draft.body" v-model:processing-image="processingImage" :layout="draft.layout" :fields :logo="catalogue.logo_url"
                label="Contenido de la plantilla" :version-rows="referenceVersionRows" :read-only @change="Object.assign(draft.layout, $event)"/>
        </div>
    </WorkDialog>
</template>
