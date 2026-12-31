<script setup lang="ts">
import { computed, defineAsyncComponent, onScopeDispose, ref, shallowRef } from 'vue'
import { Plus, Search, FilePlus2 } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import TField from '../../../Design/TField.vue'
import WorkDialog from '../Shared/WorkDialog.vue'
import { matches, documentKinds } from '../types'
import { blankTemplate, cloneDocument, copyTemplate, templateRequest, type Template, type Draft, type Catalogue } from './template'
import TemplateCard from './TemplateCard.vue'

const Designer = defineAsyncComponent(() => import('./Designer.vue'))
defineProps<{ officer:boolean }>()
defineEmits<{ use:[item:Template] }>()
const catalogue = shallowRef<Catalogue>()
const search = ref('')
const kind = ref('')
const edited = shallowRef<Draft | Template>()
const readOnly = ref(false)
const history = shallowRef<Template[]>()
const loading = ref(false)
const error = ref('')
const success = ref('')
const controller = new AbortController()
onScopeDispose(() => controller.abort())
const filtered = computed(() => catalogue.value?.templates.filter(item =>
    (!kind.value || item.kind === kind.value) && matches(item.name,search.value)) ?? [])

async function load(id?: number) {
    loading.value = true
    error.value = ''
    try {
        if (id) history.value = (await templateRequest<{revisions:Template[]}>('/'+id, undefined, controller.signal)).revisions
        else catalogue.value = await templateRequest<Catalogue>('', undefined, controller.signal)
    } catch {
        error.value = 'No se pudo abrir el catálogo. Comprueba tus permisos e inténtalo de nuevo.'
    } finally {
        loading.value = false
    }
}
function open(draft: Draft, preview = false) {
    success.value = ''
    history.value = undefined
    readOnly.value = preview
    edited.value = cloneDocument(draft)
}
function saved(template: Template, refresh: boolean) {
    const current = catalogue.value!
    catalogue.value = { ...current, templates:[template, ...current.templates.filter(t => t.id !== template.id)] }
    edited.value = undefined
    search.value = ''
    kind.value = ''
    if (refresh) void load()
    success.value = 'Se guardó «' + template.name + '» · Revisión ' + template.revision
}
void load()
</script>

<template>
    <section class="grid gap-5" aria-label="Plantillas de la organización">
        <div class="flex flex-wrap items-end gap-3">
            <div class="mr-auto">
                <h2>Plantillas de la organización</h2>
                <p class="ds-description">{{ filtered.length }} disponibles · Elige un diseño para crear un documento.</p>
            </div>
            <TField v-model="search" label="Buscar plantilla" type="search" placeholder="Nombre" class="w-full sm:w-56">
                <template #icon><Search/></template>
            </TField>
            <label class="w-full sm:w-44">Tipo de documento<select v-model="kind">
                <option value="">Todos</option><option v-for="(text, key) in documentKinds" :key="key" :value="key">{{ text }}</option>
            </select></label>
            <TButton v-if="officer && catalogue" @click="open(blankTemplate())"><template #icon><Plus/></template>Nueva plantilla</TButton>
        </div>
        <p v-if="success" role="status" class="rounded-lg bg-success-soft p-3 text-success">{{success}}</p>
        <p v-if="loading" role="status">Abriendo plantillas…</p>
        <div v-else-if="error" role="alert">{{error}} <TButton variant="secondary" @click="load()">Reintentar</TButton></div>
        <p v-else-if="!filtered.length" class="empty">No hay plantillas que coincidan con tu búsqueda.</p>
        <div v-if="catalogue" class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,18rem),1fr))] gap-4">
            <TemplateCard v-for="item in filtered" :key="item.id" :item :officer class="max-w-[32rem]"
                @edit="open(item)" @copy="open(copyTemplate(item))" @preview="open(item,true)"
                @use="$emit('use',item)" @history="load(item.id)"/>
        </div>
        <Designer v-if="catalogue && edited" :initial="edited" :catalogue :read-only :officer
            @close="edited=undefined" @saved="saved" @use="edited=undefined;$emit('use',$event)"/>
        <WorkDialog v-if="history" title="Historial de la plantilla" @close="history=undefined">
            <p class="text-sm text-muted">Los documentos guardados conservan la revisión que usaron.</p>
            <ul class="mt-4 divide-y divide-line">
                <li v-for="item in history" :key="item.revision_id" class="flex flex-wrap items-center gap-3 py-4">
                    <div class="mr-auto">
                        <p class="font-semibold">{{ item.name }} · Revisión {{ item.revision }}</p>
                        <p class="text-sm text-muted">{{ item.author || 'Modelo inicial' }} · {{ item.created_at?.slice(0,10) }}</p>
                    </div>
                    <TButton size="sm" variant="secondary" @click="open(item,true)">Ver revisión</TButton>
                    <TButton size="sm" variant="ghost" @click="open(copyTemplate(item))"><template #icon><FilePlus2/></template>Duplicar</TButton>
                </li>
            </ul>
        </WorkDialog>
    </section>
</template>
