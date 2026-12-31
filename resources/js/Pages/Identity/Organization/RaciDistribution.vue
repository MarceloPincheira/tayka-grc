<script setup lang="ts">
import { computed, ref, useId, watchEffect } from 'vue'
import { UsersRound } from 'lucide-vue-next'
import PositionPicker from './PositionPicker.vue'
import type { Distribution, Entry } from './organization'
import { allOthersLabel, recipients, roles, setInformationMode, type InformationMode } from './raci'

const props = defineProps<{
    positions: Entry[], draft: Distribution, reserved: (number | null)[], mandatoryConsultation?: boolean,
}>()
const valid = defineModel<boolean>('valid', { required: true })
const radioName = useId()
const options = { none: 'Sin asignar', specific: 'Cargos específicos', all: allOthersLabel }
const mode = ref<InformationMode>(props.draft.inform_all_others ? 'all' : props.draft.informed_position_ids.length ? 'specific' : 'none')
const unavailable = computed(() => [...props.reserved, ...props.draft.consulted_position_ids])
const informed = computed(() => recipients(props.positions, props.draft, props.reserved))
const overlap = computed(() => props.draft.informed_position_ids.some(id => unavailable.value.includes(id)))
watchEffect(() => {
    valid.value = !(props.mandatoryConsultation && !props.draft.consulted_position_ids.length)
        && !(mode.value === 'specific' && !informed.value.length) && !overlap.value
})
function choose(value: InformationMode) {
    mode.value = value
    setInformationMode(props.draft, value)
}
</script>

<template>
    <PositionPicker v-model="draft.consulted_position_ids" :positions :reserved class="sm:col-span-2"
        :label="roles.consulted_position_id" kind="consulted" placeholder="Seleccionar cargos" :required="mandatoryConsultation" />
    <fieldset class="grid min-w-0 gap-3 sm:col-span-2">
        <legend class="mb-2 font-medium">{{ roles.informed_position_id }}</legend>
        <div class="grid gap-2 sm:grid-cols-[auto_auto_auto]">
            <label v-for="(label, value) in options" :key="value"
                class="flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 font-medium sm:justify-center"
                :class="mode === value ? 'border-brand bg-selected text-brand' : 'border-slate-300 hover:bg-soft'">
                <input type="radio" :name="radioName" :value :checked="mode === value" class="size-4 shrink-0 accent-brand" @change="choose(value)" />
                {{ label }}
            </label>
        </div>
        <PositionPicker v-if="mode === 'all'" v-model="draft.excluded_position_ids" :positions :reserved="unavailable"
            label="Excepto estos cargos" kind="excluded" placeholder="Seleccionar excepciones" />
        <PositionPicker v-else-if="mode === 'specific'" v-model="draft.informed_position_ids" :positions :reserved="unavailable"
            label="Cargos a los que se informa" kind="informed" placeholder="Seleccionar uno o varios cargos" required />
        <p v-if="overlap" role="alert" class="text-danger">Retira de la lista de informados los cargos que ya tienen R, A o C.</p>
        <div v-if="mode !== 'none'" class="grid gap-1.5 rounded-lg bg-info-soft px-4 py-3 text-info" role="status">
            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                <strong class="inline-flex items-center gap-2 font-semibold">
                    <UsersRound :size="18" aria-hidden="true" />
                    Se informa a {{ informed.length }} {{ informed.length === 1 ? 'cargo' : 'cargos' }}
                </strong>
                <span class="text-[13px]">{{ mode === 'all' ? 'Los cargos nuevos se incluirán automáticamente.' : 'Solo se incluirán los cargos elegidos.' }}</span>
            </div>
            <p v-if="informed.length" class="max-h-32 overflow-auto wrap-anywhere">{{ informed.map(p => p.name).join(', ') }}</p>
            <p v-else>{{ mode === 'all' ? 'Puedes guardar la regla para futuros cargos.' : 'Selecciona al menos un cargo.' }}</p>
        </div>
        <p class="text-[13px] text-muted">Se excluyen R, A y C de la lista de informados. Guardar la matriz no envía avisos.</p>
    </fieldset>
</template>
