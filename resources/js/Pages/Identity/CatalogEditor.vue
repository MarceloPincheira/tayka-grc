<script setup lang="ts">
import { nextTick, onMounted, ref, useId } from 'vue'
import { useForm, usePage } from '@inertiajs/vue3'
import { X } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TField from '../../Design/TField.vue'
import { catalogs, type Catalog, type CatalogEntry } from './organization'

const props = defineProps<{ kind: Catalog, entry?: CatalogEntry }>()
const emit = defineEmits<{ close: [], saved: [id: number] }>()
const meta = catalogs[props.kind]
const dialog = ref<HTMLDialogElement>()
const titleId = useId()
const page = usePage()
const form = useForm({
    name: props.entry?.name ?? '',
    description: props.entry?.description ?? '',
    revision: props.entry?.revision,
})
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
        form.transform(({ name, description }) => ({ type: props.kind, name, description })).post(url, options)
    }
}
</script>

<template>
    <dialog ref="dialog" :aria-labelledby="titleId"
        class="m-auto max-h-[92dvh] w-[min(94vw,36rem)] rounded-panel bg-white p-5 text-ink shadow-xl backdrop:bg-slate-950/40 sm:p-7"
        @cancel="form.processing && $event.preventDefault()" @close="emit('close')">
        <header class="mb-5 flex items-center justify-between gap-3">
            <h2 :id="titleId" class="ds-title">{{ entry ? meta.edit : meta.create }}</h2>
            <TButton variant="ghost" aria-label="Cerrar" :disabled="form.processing" @click="dialog?.close()">
                <template #icon><X /></template>
            </TButton>
        </header>
        <form class="grid gap-5" @submit.prevent="save">
            <TField v-model="form.name" label="Nombre" required maxlength="255" :placeholder="meta.example" :error="form.errors.name" />
            <div class="grid gap-1.5">
                <div class="flex items-center justify-between gap-3">
                    <label :for="titleId + '-detail'" class="font-medium">Descripción</label>
                    <span class="text-xs tabular-nums text-muted">{{ form.description.length }} / 4000</span>
                </div>
                <textarea :id="titleId + '-detail'" v-model="form.description" rows="5" maxlength="4000"
                    :aria-invalid="!!form.errors.description" :aria-describedby="titleId + '-hint'"
                    class="ds-input h-auto w-full resize-y py-2.5" />
                <p :id="titleId + '-hint'" class="text-xs leading-5" :class="form.errors.description ? 'text-danger' : 'text-muted'">
                    {{ form.errors.description || meta.hint }}
                </p>
            </div>
            <p v-if="entry" class="text-sm text-muted">El cambio se verá en todos los registros vinculados. Se conservan los titulares y las fechas de asignación.</p>
            <p v-if="form.errors.revision" tabindex="-1" role="alert" class="text-danger">{{ form.errors.revision }} Cierra y vuelve a abrir la edición.</p>
            <footer class="flex flex-wrap justify-end gap-2 border-t border-line pt-4">
                <TButton variant="secondary" :disabled="form.processing" @click="dialog?.close()">Cancelar</TButton>
                <TButton type="submit" :loading="form.processing" :disabled="!!form.errors.revision">{{ entry ? 'Guardar cambios' : 'Guardar' }}</TButton>
            </footer>
        </form>
    </dialog>
</template>
