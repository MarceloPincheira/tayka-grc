<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import TField from '../../../Design/TField.vue'
import IdentityDialog from '../../Identity/Shared/IdentityDialog.vue'
import type { AssetCoding } from './inventoryEditor'

const props = defineProps<{ coding: AssetCoding | null }>()
const emit = defineEmits<{ close: []; saved: [name: string] }>()
const form = useForm({
    name: props.coding?.name ?? '',
    prefix: props.coding?.prefix ?? '',
    active: props.coding?.active ?? true,
})

function save() {
    const name = form.name.trim()
    const url = '/inventario/codificaciones' + (props.coding ? '/' + props.coding.id : '')
    form.transform(fields => ({ ...fields, name }))
        .submit(props.coding ? 'patch' : 'post', url, {
            preserveScroll: true,
            onSuccess: () => emit('saved', name),
        })
}
</script>

<template>
    <IdentityDialog :title="coding ? 'Editar codificación' : 'Nueva codificación'" submit="Guardar codificación"
        :busy="form.processing" :errors="form.errors" :disabled="!form.name.trim() || !form.prefix.trim()"
        @save="save" @close="emit('close')">
        <div class="grid gap-4 sm:grid-cols-2">
            <TField v-model="form.name" label="Nombre del tipo" required maxlength="80" :readonly="coding?.in_use" />
            <TField v-model="form.prefix" label="Prefijo" required maxlength="6" :readonly="coding?.in_use" />
        </div>
        <p v-if="coding?.in_use" class="text-sm text-muted">Hay activos que usan este código. Puedes pausar su uso en nuevos registros.</p>
        <p v-else class="text-sm text-muted">Usa de dos a seis letras. El código incluye el guion y el número del activo.</p>
        <label v-if="coding" class="flex items-center gap-2">
            <input v-model="form.active" type="checkbox" class="accent-brand" />
            Disponible para seleccionar
        </label>
    </IdentityDialog>
</template>
