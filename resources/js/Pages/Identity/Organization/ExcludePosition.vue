<script setup lang="ts">
import { computed } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { UserRoundMinus } from 'lucide-vue-next'
import IdentityDialog from '../Shared/IdentityDialog.vue'
import type { Entry } from './organization'
import { exclusionDraft, kinds, recipients, type MatrixItem } from './raci'

const props = defineProps<{ item: MatrixItem, resource: string, company: string | null, position: Entry, positions: Entry[] }>()
const emit = defineEmits<{ close: [] }>()
const form = useForm(exclusionDraft(props.item, props.position.id))
const remaining = computed(() => recipients(props.positions, form, [props.item.responsible_position_id, props.item.accountable_position_id]))
function save() {
    const item = props.item
    const options = { preserveScroll: true, onSuccess: () => emit('close') }
    if (item.automatic) {
        form.patch('/organizacion/raci/inventario/' + item.type + '/' + item.resource_id, options)
    } else {
        form.post('/organizacion/raci', options)
    }
}
</script>

<template>
    <IdentityDialog :title="'¿Dejar de informar a ' + position.name + '?'" submit="Excluir cargo"
        :busy="form.processing" :errors="form.errors" @save="save" @close="emit('close')">
        <p class="flex items-center gap-3 font-semibold">
            <UserRoundMinus class="shrink-0 text-brand" :size="22" aria-hidden="true" />
            <span class="min-w-0 wrap-anywhere">
                {{ kinds[item.type] }} #{{ item.resource_id }} · {{ resource }}
                <span v-if="company" class="block text-sm font-normal text-muted">{{ company }}</span>
            </span>
        </p>
        <p v-if="!item.automatic" class="font-medium wrap-anywhere">Actividad #{{ item.id }} · {{ item.activity }}</p>
        <p class="text-muted">El cambio solo afecta a esta fila. Los cargos nuevos se incluirán automáticamente.</p>
        <div class="grid gap-1 rounded-lg bg-soft p-4">
            <strong class="font-semibold">Se informará a {{ remaining.length }} {{ remaining.length === 1 ? 'cargo' : 'cargos' }}</strong>
            <p v-if="remaining.length">{{ remaining.map(p => p.name).join(', ') }}</p>
        </div>
    </IdentityDialog>
</template>
