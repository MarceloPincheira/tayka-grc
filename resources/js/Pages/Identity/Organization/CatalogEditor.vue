<script setup lang="ts">
import { computed, nextTick, onMounted, ref, shallowRef, useId } from 'vue'
import { useForm, usePage } from '@inertiajs/vue3'
import { Pencil, Plus, X } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import TField from '../../../Design/TField.vue'
import { catalogs, filterCatalog, type Catalog, type CatalogEntry, type Directory } from './organization'

const props = defineProps<{ kind: Catalog, entry?: CatalogEntry, data: Directory }>()
const emit = defineEmits<{ close: [], saved: [id: number] }>()
const meta = catalogs[props.kind]
const dialog = ref<HTMLDialogElement>()
const titleId = useId()
const page = usePage()
const activity = shallowRef<{ entry?: CatalogEntry }>()
const search = ref('')
const associated = new Set(props.data.assignments.filter(a => a.position_id === props.entry?.id).map(a => a.function_id))
const form = useForm({
    name: props.entry?.name ?? '',
    description: props.entry?.description ?? '',
    duties: props.kind === 'positions' ? props.entry?.duties ?? '' : undefined,
    revision: props.entry?.revision,
    function_ids: props.kind === 'positions'
        ? props.data.positionFunctions.filter(link => link.position_id === props.entry?.id).map(link => link.function_id)
        : undefined,
})
const options = computed(() => filterCatalog(props.data.catalogs.functions, search.value))
const functionsError = computed(() => Object.entries(form.errors).find(([key]) => key.startsWith('function_ids'))?.[1])
function rememberFunction(id: number) {
    if (!activity.value?.entry && form.function_ids && !form.function_ids.includes(id)) form.function_ids.push(id)
    search.value = ''
    nextTick(() => document.getElementById(titleId + '-function-' + id)?.focus())
}
const url = '/organizacion/catalogos'
onMounted(() => {
    dialog.value?.showModal()
    dialog.value?.querySelector('input')?.focus()
})
function save() {
    if (form.processing) return
    const options = {
        preserveScroll: true,
        onSuccess() {
            const id = props.entry?.id ?? page.flash.created_catalog_entry_id
            dialog.value?.close()
            if (typeof id === 'number') emit('saved', id)
        },
        async onError() {
            await nextTick()
            dialog.value?.querySelector<HTMLElement>('[aria-invalid="true"],[role="alert"]')?.focus()
        },
    }
    if (props.entry) {
        form.patch(url + '/' + props.kind + '/' + props.entry.id, options)
    } else {
        form.transform(({ name, description, duties, function_ids }) => ({ type: props.kind, name, description, duties, function_ids })).post(url, options)
    }
}
</script>

<template>
    <dialog ref="dialog" :aria-labelledby="titleId"
        class="ds-dialog m-auto rounded-panel bg-white text-ink shadow-xl backdrop:bg-slate-950/40"
        :class="kind === 'positions' ? 'w-[min(94vw,45rem)]' : 'w-[min(94vw,36rem)]'"
        @cancel="form.processing && $event.preventDefault()" @close="emit('close')">
        <header class="ds-dialog-header">
            <h2 :id="titleId" class="ds-title">{{ entry ? meta.edit : meta.create }}</h2>
            <TButton variant="ghost" aria-label="Cerrar" :disabled="form.processing" @click="dialog?.close()">
                <template #icon><X /></template>
            </TButton>
        </header>
        <form class="ds-dialog-body grid grid-cols-1 gap-5" @submit.prevent="save">
            <TField v-model="form.name" label="Nombre" required maxlength="255" :placeholder="meta.example" :error="form.errors.name" />
            <div class="grid gap-1.5">
                <div class="flex items-center justify-between gap-3">
                    <label :for="titleId + '-detail'" class="font-medium">{{ kind === 'positions' ? 'Descripción breve' : 'Descripción' }}</label>
                    <span class="text-xs tabular-nums text-muted">{{ form.description.length }} / 4000</span>
                </div>
                <textarea :id="titleId + '-detail'" v-model="form.description" :rows="kind === 'positions' ? 2 : 5" maxlength="4000"
                    :aria-invalid="!!form.errors.description" :aria-describedby="titleId + '-hint'"
                    class="ds-input h-auto w-full resize-y py-2.5" />
                <p :id="titleId + '-hint'" class="text-xs leading-5" :class="form.errors.description ? 'text-danger' : 'text-muted'">
                    {{ form.errors.description || meta.hint }}
                </p>
            </div>
            <div v-if="kind === 'positions'" class="grid gap-1.5">
                <div class="flex items-center justify-between gap-3">
                    <label :for="titleId + '-duties'" class="font-medium">Funciones del cargo</label>
                    <span class="shrink-0 text-xs tabular-nums text-muted">{{ form.duties?.length ?? 0 }} / 12 000</span>
                </div>
                <textarea :id="titleId + '-duties'" v-model="form.duties" rows="5" maxlength="12000"
                    :aria-invalid="!!form.errors.duties" :aria-describedby="titleId + '-duties-hint'"
                    placeholder="Escribe o pega aquí las funciones de la descripción del puesto."
                    class="ds-input h-auto w-full resize-y py-2.5" />
                <p :id="titleId + '-duties-hint'" class="text-xs leading-5" :class="form.errors.duties ? 'text-danger' : 'text-muted'">
                    {{ form.errors.duties || 'Puedes usar párrafos o viñetas. Se conservarán los saltos de línea.' }}
                </p>
            </div>
            <details v-if="form.function_ids" :open="!!functionsError" class="min-w-0 border-t border-line pt-3">
                <summary class="cursor-pointer py-1 font-semibold text-brand">
                    Actividades del SGSI <span class="font-normal text-muted">{{ form.function_ids.length ? '· ' + form.function_ids.length : '(opcional)' }}</span>
                </summary>
                <div class="mt-3 grid min-w-0 gap-3">
                    <header class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="font-semibold">Funciones reutilizables</h3>
                        <TButton size="sm" variant="secondary" aria-haspopup="dialog" :disabled="form.processing" @click="activity={}">
                            <template #icon><Plus/></template>Nueva función
                        </TButton>
                    </header>
                    <p class="text-sm text-muted">Vincula las actividades que quieras tener a mano al asignar un titular. Puedes usarlas en varios cargos.</p>
                    <TField v-if="data.catalogs.functions.length" v-model="search" type="search" label="Buscar función" @keydown.enter.prevent/>
                    <div v-if="options.length" class="max-h-56 divide-y divide-line overflow-y-auto overscroll-contain rounded-lg border border-line px-3">
                        <div v-for="item in options" :key="item.id" class="flex items-start gap-3 py-2">
                            <label class="flex min-h-8 min-w-0 flex-1 cursor-pointer items-start gap-2 py-1">
                                <input :id="titleId+'-function-'+item.id" v-model="form.function_ids" type="checkbox" :value="item.id"
                                    class="mt-0.5 size-4 shrink-0 accent-brand">
                                <span class="grid min-w-0 gap-1 wrap-anywhere">
                                    <span class="font-medium">{{ item.name }}</span>
                                    <span v-if="associated.has(item.id)" class="text-xs text-muted">Usada en asignaciones de este cargo</span>
                                    <span v-if="item.description" class="line-clamp-2 text-sm text-muted">{{ item.description }}</span>
                                </span>
                            </label>
                            <TButton variant="ghost" size="sm" :aria-label="'Editar función '+item.name" aria-haspopup="dialog"
                                :disabled="form.processing" @click="activity={entry:item}"><template #icon><Pencil/></template>Editar</TButton>
                        </div>
                    </div>
                    <p v-else class="text-sm text-muted" role="status">
                        {{ search ? 'No hay funciones que coincidan con la búsqueda.' : 'Crea una función ahora o agrégala más adelante.' }}
                    </p>
                    <p v-if="functionsError" tabindex="-1" role="alert" class="text-danger">{{ functionsError }}</p>
                </div>
            </details>
            <p v-if="kind === 'functions' && !entry" class="text-sm text-muted">Al guardar, la función quedará disponible para todos los cargos.</p>
            <p v-else-if="entry" class="text-sm text-muted">El cambio se verá en todos los registros vinculados. Se conservan los titulares y las fechas de asignación.</p>
            <p v-if="form.errors.revision" tabindex="-1" role="alert" class="text-danger">{{ form.errors.revision }} Cierra y vuelve a abrir la edición.</p>
            <footer class="flex flex-wrap justify-end gap-2 border-t border-line pt-4" :class="{ 'sticky bottom-0 bg-white pb-3': kind === 'positions' }">
                <TButton variant="secondary" :disabled="form.processing" @click="dialog?.close()">Cancelar</TButton>
                <TButton type="submit" :loading="form.processing" :disabled="!!form.errors.revision">{{ entry ? 'Guardar cambios' : 'Guardar' }}</TButton>
            </footer>
        </form>
    </dialog>
    <CatalogEditor v-if="activity" kind="functions" :data :entry="activity.entry" @saved="rememberFunction" @close="activity=undefined"/>
</template>
