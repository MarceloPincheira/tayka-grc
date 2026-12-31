<script setup lang="ts">
import { computed, ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { positionConflict } from '../../../positionConflict'
import IdentityDialog from '../Shared/IdentityDialog.vue'
import SelectEntry from '../Shared/SelectEntry.vue'
import RaciDistribution from './RaciDistribution.vue'
import type { Entry } from './organization'
import { inventoryDraft, kinds, type InventoryItem } from './raci'

const props = defineProps<{ item: InventoryItem, resource: string, company: string | null, positions: Entry[] }>()
const emit = defineEmits<{ close: [] }>()
const form = useForm(inventoryDraft(props.item))
const valid = ref(false)
const conflict = computed(() => positionConflict(form.owner_position_id, form.custodian_position_id))
const incomplete = computed(() => (props.item.type !== 'suppliers' && !form.owner_position_id)
    || (props.item.type === 'assets' && !form.custodian_position_id))

function save() {
    form.patch('/organizacion/raci/inventario/' + props.item.type + '/' + props.item.resource_id, {
        preserveScroll: true,
        onSuccess: () => emit('close'),
    })
}
</script>

<template>
    <IdentityDialog class="w-[min(94vw,48rem)]!" title="Cambiar responsables" submit="Guardar responsabilidades"
        :busy="form.processing" :disabled="!form.isDirty || !valid || conflict || incomplete" :errors="form.errors"
        @save="save" @close="emit('close')">
        <dl class="grid gap-3 sm:grid-cols-[1fr_2fr]">
            <div>
                <dt class="text-xs font-medium text-muted">Inventario</dt>
                <dd class="mt-1 font-semibold">{{ kinds[item.type] }} #{{ item.resource_id }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-muted">Elemento</dt>
                <dd class="mt-1 font-semibold">{{ resource }}</dd>
                <dd v-if="company" class="text-sm text-muted">{{ company }}</dd>
            </div>
        </dl>
        <p class="text-sm text-muted">Al guardar se actualizará la ficha de inventario. Las actividades manuales conservarán sus responsables.</p>
        <fieldset class="grid min-w-0 gap-4 sm:grid-cols-2">
            <legend class="sr-only">Responsabilidades por cargo</legend>
            <SelectEntry v-model="form.custodian_position_id" label="R · Custodio" :options="positions"
                :empty="item.type === 'assets' ? undefined : 'Sin asignar'" />
            <SelectEntry v-model="form.owner_position_id" label="A · Propietario" :options="positions"
                :empty="item.type === 'suppliers' ? 'Sin asignar' : undefined" />
            <RaciDistribution v-model:valid="valid" :draft="form" :positions :reserved="[form.custodian_position_id, form.owner_position_id]" />
        </fieldset>
        <p v-if="conflict" role="alert" class="text-danger">Selecciona cargos distintos para el custodio y el propietario.</p>
        <p v-if="!positions.length" class="text-warning">Registra los cargos en Organización para poder asignarlos.</p>
    </IdentityDialog>
</template>
