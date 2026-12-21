<script setup lang="ts">
import { computed, nextTick, onMounted, ref, useId } from 'vue'
import { ArrowDown, ArrowUp, X } from 'lucide-vue-next'
import { useForm, usePage } from '@inertiajs/vue3'
import TButton from '../../../Design/TButton.vue'
import TField from '../../../Design/TField.vue'

const props = defineProps<{ company: number, companyName?: string, fields: Record<string, string> }>()
const emit = defineEmits<{ saved: [id: number], close: [] }>()
const page = usePage()
const dialog = ref<HTMLDialogElement>()
const title = useId()
const expanded = ref(false)
onMounted(() => {
    dialog.value?.showModal()
    dialog.value?.querySelector('input')?.focus()
})
const mapping = useForm({
    name: '',
    columns: Object.entries(props.fields).map(([field, header]) => ({ field, header, enabled: true })),
})
const included = computed(() => mapping.columns.filter(item => item.enabled))
const error = computed(() => Object.entries(mapping.errors).find(([key]) => key !== 'name')?.[1])
function move(index: number, offset: number) {
    const [item] = mapping.columns.splice(index, 1)
    mapping.columns.splice(index + offset, 0, item)
}
function persist() {
    mapping.transform(({ name, columns }) => ({
        name, columns: columns.filter(col => col.enabled).map(({ field, header }) => ({ field, header })),
    })).post('/intercambio/empresas/' + props.company + '/plantillas', {
        preserveScroll: true,
        onSuccess() {
            dialog.value?.close()
            emit('saved', Number(page.flash.created_template_id))
        },
        async onError() {
            if (error.value) expanded.value = true
            await nextTick()
            dialog.value?.querySelector<HTMLElement>('[aria-invalid="true"], [role="alert"]')?.focus()
        },
    })
}
</script>

<template>
    <dialog ref="dialog" :aria-labelledby="title" class="ds-dialog m-auto w-[min(95vw,48rem)] rounded-panel bg-white text-ink shadow-xl backdrop:bg-inverse/45"
        @cancel="mapping.processing && $event.preventDefault()" @close="emit('close')">
        <header class="ds-dialog-header">
            <h2 :id="title" class="ds-title">Nueva plantilla de acciones</h2>
            <TButton variant="ghost" aria-label="Cerrar" :disabled="mapping.processing" @click="dialog?.close()"><template #icon><X /></template></TButton>
        </header>
        <form class="ds-dialog-body grid grid-cols-1 gap-4" @submit.prevent="persist">
            <p class="text-muted">Se guardará en {{ companyName }}. Puedes usar los encabezados sugeridos o adaptarlos a tu Excel.</p>
            <TField v-model="mapping.name" label="Nombre de la plantilla" placeholder="Ej. Seguimiento trimestral" required maxlength="100" :error="mapping.errors.name" />
            <p v-if="error" tabindex="-1" role="alert" class="text-sm text-danger">{{ error }}</p>
            <details :open="expanded" class="min-w-0 rounded-xl border border-line px-3" @toggle="expanded = ($event.target as HTMLDetailsElement).open">
                <summary class="py-3 font-semibold text-brand">Personalizar columnas ({{ included.length }})</summary>
                <p class="mb-2 text-sm text-muted">Ajusta los encabezados y el orden. Descripción, responsable y plazo son obligatorios.</p>
                <ul class="divide-y divide-line">
                    <li v-for="(item, index) in mapping.columns" :key="item.field" class="grid items-center gap-3 py-3 sm:grid-cols-[1fr_2fr_auto]">
                        <label class="flex items-center gap-3 text-sm font-medium">
                            <input v-model="item.enabled" type="checkbox" class="size-4 shrink-0 accent-brand" :disabled="['name','due_on','owner_position'].includes(item.field)">{{ fields[item.field] }}
                        </label>
                        <input v-model="item.header" :aria-label="'Encabezado de ' + fields[item.field]" required maxlength="100" :disabled="!item.enabled" class="ds-input min-w-0 disabled:opacity-40">
                        <div class="flex gap-2">
                            <TButton size="sm" variant="secondary" :aria-label="'Subir ' + fields[item.field]" :disabled="index === 0" @click="move(index, -1)"><template #icon><ArrowUp /></template></TButton>
                            <TButton size="sm" variant="secondary" :aria-label="'Bajar ' + fields[item.field]" :disabled="index === mapping.columns.length - 1" @click="move(index, 1)"><template #icon><ArrowDown /></template></TButton>
                        </div>
                    </li>
                </ul>
            </details>
            <div class="flex flex-wrap justify-end gap-2">
                <TButton variant="secondary" :disabled="mapping.processing" @click="dialog?.close()">Cancelar</TButton>
                <TButton type="submit" :loading="mapping.processing">Guardar plantilla</TButton>
            </div>
        </form>
    </dialog>
</template>
