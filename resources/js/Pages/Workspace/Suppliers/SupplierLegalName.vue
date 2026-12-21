<script setup lang="ts">
import { computed } from 'vue'
import TField from '../../../Design/TField.vue'
import { matchingSupplierIds, type Supplier } from './supplierServices'

const props = defineProps<{ suppliers: Supplier[], currentId?: number, required?: boolean }>()
const name = defineModel<string>({ required: true })
const matches = computed(() => matchingSupplierIds(props.suppliers, name.value, props.currentId))
</script>

<template>
    <div class="min-w-0">
        <TField v-model="name" label="Razón social" maxlength="180" :required />
        <div role="status" aria-atomic="true">
            <p v-if="matches.length" class="mt-2 rounded-lg bg-warning-soft p-3 text-sm text-warning">
                Esta razón social también figura en {{ matches.length === 1 ? 'la ficha' : 'las fichas' }}
                {{ matches.map(id => '#' + id).join(', ') }}. Comprueba si se trata del mismo proveedor antes de guardar.
            </p>
        </div>
    </div>
</template>
