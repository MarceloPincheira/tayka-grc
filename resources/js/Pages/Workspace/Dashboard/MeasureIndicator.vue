<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import TButton from '../../../Design/TButton.vue'
import TField from '../../../Design/TField.vue'
import { calendarDate, decimalValue } from '../types'

const props = defineProps<{ id: number; history: { period: string }[]; from?: string; until?: string; unit: string; today?: string; automatic?: boolean }>()
const record = useForm({ period: '', period_from: '', value: '' })
const today = props.today ?? new Date().toISOString().slice(0, 10)
const duplicate = computed(() => props.history.some(item => item.period === record.period))
const outside = computed(() => record.period && (
    (props.from && record.period < props.from) || (props.until && record.period > props.until)
))
const saved = ref('')
const notice = ref<HTMLElement>()
watch([duplicate, outside, saved, () => record.errors.period], () => {
    if (notice.value?.textContent?.trim()) notice.value.scrollIntoView({ block: 'nearest' })
}, { flush: 'post' })
function measure() {
    if (duplicate.value || record.processing) return
    const result = props.automatic
        ? calendarDate(record.period_from) + ' al ' + calendarDate(record.period)
        : calendarDate(record.period) + ' · ' + record.value + ' ' + props.unit
    const filtered = outside.value
    record.transform(data => props.automatic
        ? { period: data.period, period_from: data.period_from }
        : { period: data.period, value: decimalValue(data.value) })
        .post('/indicadores/' + props.id + '/mediciones', {
            preserveScroll: true,
            onSuccess: () => {
                saved.value = 'Medición registrada · ' + result + (filtered ? '. Amplía el período del panel para verla.' : '')
                record.reset()
            },
        })
}
</script>
<template>
    <form class="my-4 rounded-xl bg-soft p-4" @submit.prevent="measure" @input="saved = ''; record.clearErrors()">
        <div class="flex flex-wrap items-end gap-4">
            <label v-if="automatic" class="grid gap-2 font-medium">Inicio del período
                <input type="date" class="ds-input" v-model="record.period_from" :max="record.period || today" required />
            </label>
            <label class="grid gap-2 font-medium">{{ automatic ? 'Fin del período' : 'Fecha' }}
                <input type="date" class="ds-input" v-model="record.period" :min="automatic ? record.period_from : undefined" :max="today" required
                    :aria-invalid="duplicate || !!record.errors.period" :aria-describedby="'medicion-' + id"/>
            </label>
            <TField v-if="!automatic" :label="'Valor (' + unit + ')'" v-model="record.value" inputmode="decimal" required :error="record.errors.value"/>
            <TButton type="submit" :loading="record.processing" :disabled="duplicate">{{ automatic ? 'Calcular y registrar' : 'Registrar medición' }}</TButton>
        </div>
        <div ref="notice" :id="'medicion-' + id" role="status" class="scroll-mb-6 text-sm">
            <p v-if="duplicate" class="mt-3 text-danger">Ya hay una medición para esa fecha. Elige otro día.</p>
            <p v-else-if="record.errors.period_from" class="mt-3 text-danger">{{ record.errors.period_from }}</p>
            <p v-else-if="record.errors.period" class="mt-3 text-danger">{{ record.errors.period }}</p>
            <p v-else-if="outside" class="mt-3 text-warning">La fecha queda fuera del período del panel. La medición se guardará en el historial.</p>
            <p v-else-if="saved" class="mt-3 font-medium text-brand">{{ saved }}</p>
        </div>
    </form>
</template>
