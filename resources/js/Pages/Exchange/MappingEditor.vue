<script setup lang="ts">
import { ArrowDown, ArrowUp } from 'lucide-vue-next'
import { useForm } from '@inertiajs/vue3'
import TButton from '../../Design/TButton.vue'
import TField from '../../Design/TField.vue'

const props = defineProps<{ company: number, fields: Record<string, string> }>()
const emit = defineEmits<{ saved: [] }>()
const mapping = useForm({
    name: '',
    columns: Object.entries(props.fields).map(([field, header]) => ({ field, header, enabled: true })),
})
function move(index: number, offset: number) {
    const [item] = mapping.columns.splice(index, 1)
    mapping.columns.splice(index + offset, 0, item)
}
function persist() {
    mapping.transform(({ name, columns }) => ({
        name, columns: columns.filter(col => col.enabled).map(({ field, header }) => ({ field, header })),
    })).post('/intercambio/empresas/' + props.company + '/plantillas', { onSuccess: () => emit('saved') })
}
</script>

<template>
    <form class="ds-panel grid gap-5" @submit.prevent="persist">
        <div>
            <h2 class="ds-title">Nueva plantilla de acciones</h2>
            <p class="ds-description">Escribe los encabezados de tu archivo y ordénalos con las flechas. Desmarca las columnas que no utilizas.</p>
        </div>
        <TField v-model="mapping.name" class="max-w-lg" label="Nombre de la plantilla" required maxlength="100" :error="mapping.errors.name" />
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
        <TButton type="submit" :loading="mapping.processing" class="justify-self-start">Guardar plantilla</TButton>
    </form>
</template>
