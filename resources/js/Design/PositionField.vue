<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import PositionHint from './PositionHint.vue'

const props = defineProps<{
    positions: {id:number; name:string}[]
    staffed: Record<number,number[]>
    companyId?: number
    companies?: {id:number; name:string}[]
    value?: number|null
    label?: string
    task?: boolean
}>()
const selected = ref<number|''>(props.value ?? '')
const unstaffed = computed(() => selected.value ? props.companies?.filter(c => !props.staffed[c.id]?.includes(Number(selected.value))) ?? [] : [])
watch(() => props.value, value => { selected.value = value ?? '' })
</script>

<template>
    <div class="grid content-start gap-2">
        <label v-if="positions.length" class="grid gap-1.5 font-medium">
            {{ label ?? 'Cargo responsable' }}
            <select v-model="selected" name="owner_position_id" class="ds-input min-w-0" required>
                <option value="" disabled>Selecciona un cargo</option>
                <option v-for="position in positions" :key="position.id" :value="position.id">{{position.name}}</option>
            </select>
        </label>
        <PositionHint :positions :staffed :company-id="task ? undefined : companyId" :position-id="selected"/>
        <p v-if="unstaffed.length" role="status" class="rounded-lg bg-soft p-3 text-sm text-muted">
            Falta un titular vigente en {{unstaffed.map(c=>c.name).join(', ')}}. Puedes guardar el cargo y completar las asignaciones en Organización.
        </p>
        <p v-if="task && positions.length" class="text-sm text-muted">El cargo debe tener un titular con cuenta habilitada en cada empresa seleccionada.</p>
    </div>
</template>
