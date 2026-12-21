<script setup lang="ts">
import { computed } from 'vue'
import RecordSummary from '../../../Design/RecordSummary.vue'
import TButton from '../../../Design/TButton.vue'
import TProgress from '../../../Design/TProgress.vue'
import TStatus from '../../../Design/TStatus.vue'
import { date, descriptions, methods, nextDeadline, recordState, recordTask, type Entry, type Module } from '../models'

const props = defineProps<{ resource: Module; entry: Entry; today: string }>()
defineEmits<{ open: [anchor: string] }>()
const task = computed(() => recordTask(props.resource, props.entry))
const deadline = computed(() => props.resource === 'actions' ? nextDeadline(props.entry) : undefined)
const facts = computed(() => {
    const { resource, entry } = props
    switch (resource) {
        case 'risks': return [
            { label: 'Propietario (cargo)', value: entry.owner ?? 'Cargo pendiente' },
            { label: 'Método', value: methods[entry.method ?? 'simple'] },
            { label: 'Acciones abiertas', value: entry.actions?.filter(a => a.progress < 100).length ?? 0 },
        ]
        case 'actions': return [
            { label: 'Responsable (cargo)', value: entry.owner ?? 'Cargo pendiente' },
            ...(deadline.value?.recipient ? [{ label: 'Compromiso más próximo', value: date(deadline.value.due_on) + ' · ' + deadline.value.recipient }] : []),
            { label: 'Plazo interno', value: date(entry.due_on) },
        ]
        case 'incidents': return [
            { label: 'Servicio', value: entry.service ?? 'Servicio restringido' },
            { label: 'Gravedad', value: descriptions[entry.severity] },
            { label: 'Fecha del incidente', value: date(entry.occurred_at) + ' UTC' },
        ]
        case 'audits': return [
            { label: 'Período', value: date(entry.starts_on) + ' – ' + date(entry.ends_on) },
            { label: 'Hallazgos abiertos', value: entry.findings.filter(f => f.status !== 'cerrado').length + ' de ' + entry.findings.length },
        ]
    }
})
const status = computed(() => {
    const state = recordState(props.resource, props.entry, props.today)
    if (deadline.value?.recipient && deadline.value.due_on < props.today) return 'Compromiso vencido'
    return state
})
const tone = computed(() => {
    if (['Vencida', 'Compromiso vencido'].includes(status.value)) return 'danger'
    if (['Evaluado', 'Completada', 'Cerrado'].includes(status.value)) return 'success'
    if (['Verificación pendiente', 'Abierto'].includes(status.value)) return 'warning'
    if (['En plazo', 'En proceso', 'En curso'].includes(status.value)) return 'info'
    return 'neutral'
})
</script>

<template>
    <RecordSummary aria-label="Resumen del registro" role="region" :facts="facts">
        <template #status>
            <TStatus id="estado-registro" tabindex="-1" :tone="tone">{{ status }}</TStatus>
            <TStatus v-if="!entry.manage || entry.certification" tone="neutral">Solo lectura</TStatus>
            <TProgress v-if="resource === 'actions'" :value="entry.progress" label="Avance de la acción" class="w-44" />
        </template>
        <TButton v-if="task" id="tarea-registro" :aria-controls="task.anchor" @click="$emit('open', task.anchor)">{{ task.label }}</TButton>
    </RecordSummary>
</template>
