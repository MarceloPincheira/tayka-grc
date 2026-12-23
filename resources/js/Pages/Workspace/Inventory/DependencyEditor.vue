<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import TField from '../../../Design/TField.vue'
import IdentityDialog from '../../Identity/Shared/IdentityDialog.vue'
import type { InventoryEdge } from './inventoryEditor'

const props = defineProps<{
    origin: string
    originName: string
    choices: { id: string; name: string }[]
    edge: InventoryEdge | null
    context?: string
}>()
const emit = defineEmits<{ close: [] }>()
const form = useForm({ target: '', reason: props.edge?.reason ?? '' })

function save() {
    const options = { preserveScroll: true, onSuccess: () => emit('close') }
    if (props.edge) {
        form.transform(({ reason }) => ({ edit_version: props.edge?.edit_version, fields: { reason } }))
            .patch('/inventario/dependencias/' + props.edge.id, options)
    } else {
        form.transform(fields => ({ ...fields, source: props.origin })).post('/inventario/dependencias', options)
    }
}
</script>

<template>
    <IdentityDialog :title="edge ? 'Editar dependencia' : 'Vincular registro'"
        :submit="edge ? 'Guardar cambios' : 'Guardar vínculo'" :busy="form.processing" :errors="form.errors"
        :disabled="!form.reason.trim() || (!edge && !form.target)" @save="save" @close="emit('close')">
        <p class="rounded-lg bg-soft p-3">{{ edge ? context : originName }}</p>
        <label v-if="!edge" class="grid gap-1.5 font-medium">
            Registro relacionado
            <select v-model="form.target" class="ds-input min-w-0" required>
                <option value="">Selecciona un registro</option>
                <option v-for="choice in choices" :key="choice.id" :value="choice.id">{{ choice.name }}</option>
            </select>
        </label>
        <TField v-model="form.reason" label="Motivo del vínculo" maxlength="500" required />
    </IdentityDialog>
</template>
