<script setup lang="ts">
import { computed, nextTick, onMounted, ref, useId, watch } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import { X } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import TField from '../../../Design/TField.vue'
import PositionHint from '../../../Design/PositionHint.vue'
import SelectEntry from '../Shared/SelectEntry.vue'
import RaciDistribution from './RaciDistribution.vue'
import { nameOf, type Activity, type Directory, type Kind } from './organization'
import { positionConflict } from '../../../positionConflict'
import { activityDraft, kinds, roles } from './raci'

const props = defineProps<{ data: Directory, item?: Activity, kind: Kind | '' }>()
const emit = defineEmits<{ close: [], saved: [] }>()
const title = useId()
const dialog = ref<HTMLDialogElement>()
const form = useForm(activityDraft(props.item, props.kind))
const valid = ref(false)
const positions = computed(() => props.data.catalogs.positions)
const records = computed(() => props.data.resources[form.type].map(item => ({
    id: item.id, name: item.name + (item.company_id ? ' · ' + nameOf(props.data.companies, item.company_id) : ''),
})))
const conflict = computed(() => positionConflict(form.accountable_position_id, form.responsible_position_id))
const duplicate = computed(() => !props.item && props.data.raci.some(row =>
    !row.ends_at && form.type === row.type && form.resource_id === row.resource_id && form.activity.trim() === row.activity))

watch(() => [form.type, form.resource_id] as const, ([type, resourceId], [previousType]) => {
    if (props.item || (type !== 'processes' && previousType !== 'processes')) return
    const process = type === 'processes' ? props.data.resources.processes.find(process => process.id === resourceId) : undefined
    form.responsible_position_id = process?.custodian_position_id ?? null
    form.accountable_position_id = process?.owner_position_id ?? null
})

onMounted(() => {
    dialog.value?.showModal()
    dialog.value?.querySelector<HTMLSelectElement>('select:enabled')?.focus()
})

function save() {
    if (form.processing || !form.isDirty || !valid.value || duplicate.value || conflict.value) return
    form.post('/organizacion/raci', {
        preserveScroll: true,
        onSuccess() {
            dialog.value?.close()
            emit('saved')
        },
        async onError() {
            await nextTick()
            dialog.value?.querySelector<HTMLElement>('[role="alert"]')?.focus()
        },
    })
}
</script>

<template>
    <dialog ref="dialog" :aria-labelledby="title"
        class="ds-dialog m-auto w-[min(94vw,48rem)] rounded-panel bg-white text-ink shadow-xl backdrop:bg-slate-950/40"
        @cancel="form.processing && $event.preventDefault()" @close="emit('close')">
        <header class="ds-dialog-header">
            <h2 :id="title" class="ds-title">{{ item ? 'Cambiar responsables' : 'Nueva actividad' }}</h2>
            <TButton variant="ghost" aria-label="Cerrar" :disabled="form.processing" @click="dialog?.close()">
                <template #icon><X /></template>
            </TButton>
        </header>
        <form class="ds-dialog-body grid grid-cols-1 gap-4" @submit.prevent="save">
            <div class="grid gap-4 sm:grid-cols-[1fr_2fr]">
                <label class="grid gap-1.5 font-medium">Inventario
                    <select v-model="form.type" :disabled="!!item" class="ds-input font-normal disabled:bg-soft" @change="form.resource_id = null">
                        <option v-for="(label, key) in kinds" :key="key" :value="key">{{ label }}</option>
                    </select>
                </label>
                <SelectEntry v-model="form.resource_id" label="Elemento" :disabled="!!item || !records.length" :options="records" />
            </div>
            <p v-if="!records.length" class="text-muted">Registra un elemento en <Link href="/inventario" class="font-semibold text-brand underline">Inventario</Link> para asignar responsabilidades.</p>
            <TField v-model="form.activity" label="Actividad" required :readonly="!!item" maxlength="255" :error="form.errors.activity" />
            <p v-if="duplicate" role="alert" class="text-warning">La actividad ya existe para este elemento. Usa «Cambiar responsables» en la fila correspondiente.</p>
            <fieldset v-if="positions.length" class="border-t border-line">
                <legend class="sr-only">Responsabilidades por cargo</legend>
                <p class="my-4 text-sm text-muted">Quien ejecuta (R) y quien responde por el resultado (A) deben ocupar cargos distintos.{{ item ? ' El reparto anterior quedará en el historial.' : '' }}</p>
                <p v-if="!item && form.type === 'processes' && form.resource_id" class="mb-4 text-sm text-muted">
                    La ficha del proceso sugiere al custodio para R y al propietario para A. Puedes ajustar ambos para esta actividad.
                </p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <SelectEntry v-model="form.responsible_position_id" :label="roles.responsible_position_id" :options="positions" />
                    <SelectEntry v-model="form.accountable_position_id" :label="roles.accountable_position_id" :options="positions" />
                    <RaciDistribution v-model:valid="valid" :draft="form" :positions mandatory-consultation
                        :reserved="[form.responsible_position_id, form.accountable_position_id]" />
                </div>
                <p v-if="conflict" role="alert" class="mt-3 text-danger">Selecciona cargos distintos para R y A.</p>
            </fieldset>
            <PositionHint v-else :positions :staffed="{}" />
            <p v-if="Object.keys(form.errors).length" role="alert" tabindex="-1" class="text-danger">{{ Object.values(form.errors).join(' ') }}</p>
            <footer class="flex flex-wrap justify-end gap-2 border-t border-line pt-4">
                <TButton variant="secondary" :disabled="form.processing" @click="dialog?.close()">Cancelar</TButton>
                <TButton type="submit" :loading="form.processing" :disabled="!form.isDirty || !valid || conflict || duplicate || !records.length || !positions.length">Guardar responsabilidades</TButton>
            </footer>
        </form>
    </dialog>
</template>
