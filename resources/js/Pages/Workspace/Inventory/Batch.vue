<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { router } from '@inertiajs/vue3'
import { personal, SpaceValidationError } from '../Shared/space'
import { conflictingAssets } from './inventoryEditor'
import TButton from '../../../Design/TButton.vue'
type Position = { id: number; name: string }
type Preview = { token: string; items: { id: number; name: string; previous: number | null }[] }
const props = defineProps<{ ids: number[]; positions: Position[]; assets: { id: number; custodian_position_id?: number | null }[] }>()
const position = ref<number>()
const conflicts = computed(() => conflictingAssets(props.assets, props.ids, position.value))
const batch = ref<Preview>()
const notice = ref('')
const busy = ref(false)
watch(
    () => [props.ids, position.value],
    () => {
        batch.value = undefined
        notice.value = ''
    }
)
async function submit() {
    if (conflicts.value.length) return
    busy.value = true
    try {
        if (!batch.value) {
            batch.value = await personal<Preview>('/lote', { ids: props.ids, position: position.value })
            notice.value = ''
        } else {
            const { results } = await personal<{ results: { id: number; updated: boolean }[] }>('/confirmar', {
                token: batch.value.token,
            })
            notice.value = results
                .map(
                    (r) =>
                        '#' + r.id + ' · ' + (r.updated ? 'Reasignado' : 'Omitido por cambio, permiso o cargo incompatible')
                )
                .join(' / ')
            batch.value = undefined
            router.reload({ only: ['rows', 'manageable'] })
        }
    } catch (error) {
        batch.value = undefined
        const reason = error instanceof SpaceValidationError ? error.errors.position?.[0] : undefined
        notice.value = reason ?? 'Revisa la selección, los permisos y el cargo antes de volver a intentarlo.'
    } finally {
        busy.value = false
    }
}
</script>
<template>
    <div class="rounded-lg bg-soft p-3">
        <div class="flex flex-wrap items-end gap-3">
            <label class="min-w-0">
                Nuevo propietario de {{ ids.length }} activos
                <select v-model="position" class="ds-input" :disabled="busy">
                    <option v-for="p in positions" :key="p.id" :value="p.id">{{ p.name }}</option>
                </select>
            </label>
            <TButton :disabled="!position || busy || ids.length > 100 || !!conflicts.length" @click="submit">
                {{ batch ? 'Confirmar reasignación' : 'Previsualizar lote' }}
            </TButton>
        </div>
        <p v-if="ids.length > 100">Selecciona como máximo 100 activos.</p>
        <p v-if="conflicts.length" role="alert" class="mt-2 rounded-lg bg-danger-soft p-3 text-sm text-danger">
            El propietario y el custodio deben ocupar cargos distintos. Elige otro propietario o quita de la selección
            {{ conflicts.length === 1 ? 'el activo' : 'los activos' }} {{ conflicts.map(id => '#' + id).join(', ') }}.
        </p>
        <ul v-if="batch" class="mt-2">
            <li v-for="item in batch.items" :key="item.id">
                #{{ item.id }} {{ item.name }} · {{ positions.find((p) => p.id === item.previous)?.name ?? 'Sin cargo' }} →
                {{ positions.find((p) => p.id === position)?.name }}
            </li>
        </ul>
        <p role="status">{{ notice }}</p>
    </div>
</template>
