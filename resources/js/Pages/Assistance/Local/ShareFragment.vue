<script setup lang="ts">
import { computed, reactive, useId } from 'vue'
import TButton from '../../../Design/TButton.vue'
import { canReceive, client, fragmentFields, sourceNames, validSourceId, type Client, type ContentPermission } from '../helpers'

const props = defineProps<{
    sourceId?: number
    campaign: { id: number; name: string } | null
    destinations: (ContentPermission & { id: number; client: Client })[]
}>()
const emit = defineEmits<{ review: [data: { connection: number; type: keyof typeof sourceNames; id: number }] }>()
const hint = useId()
const warning = useId()
const contextual = computed(() => !!props.campaign || !!props.sourceId)
const selection = reactive<{ connection: number; type: keyof typeof sourceNames; id: number | '' }>({
    connection: 0, type: props.campaign ? 'training' : 'source', id: props.campaign?.id ?? props.sourceId ?? '',
})
const field = computed(() => fragmentFields[selection.type])
const eligible = computed(() => props.destinations.filter(item => canReceive(item, selection.type)))
const compatible = computed(() => eligible.value.some(item => item.id === selection.connection))
const showWarning = computed(() => !eligible.value.length || (!!selection.connection && !compatible.value))
const ready = computed(() => validSourceId(selection.id) && compatible.value)

function review() {
    if (ready.value && selection.id) emit('review', { ...selection, id: selection.id })
}
</script>

<template>
    <details id="compartir" class="ds-panel" :open="contextual">
        <summary class="ds-title cursor-pointer">
            Compartir un fragmento
            <span class="ml-1 text-sm font-medium text-muted">Opcional</span>
        </summary>
        <p v-if="campaign" class="ds-description">Material de capacitación · {{ campaign.name }} · Registro {{ campaign.id }}. Elige la conexión que podrá recibir el fragmento.</p>
        <p v-else-if="sourceId" class="ds-description">Archivo de incorporación #{{ sourceId }} · Elige una conexión para revisar el texto antes de decidir qué compartir.</p>
        <p v-else class="ds-description">Elige de dónde copiar el texto y qué conexión podrá recibirlo.</p>
        <form class="mt-4 grid min-w-0 gap-4 sm:grid-cols-2" @submit.prevent="review">
            <label class="grid min-w-0 gap-1">
                Conexión de destino
                <select v-model="selection.connection" :aria-describedby="showWarning ? warning : undefined" required class="ds-input min-w-0">
                    <option disabled :value="0">Elige una conexión</option>
                    <option v-for="item in destinations" :key="item.id" :value="item.id">
                        {{ client[item.client] }} #{{ item.id }}{{ canReceive(item, selection.type) ? '' : ' · Sin permiso para esta fuente' }}
                    </option>
                </select>
            </label>
            <label v-if="!contextual" class="grid min-w-0 gap-1">
                Tipo de fuente
                <select v-model="selection.type" class="ds-input min-w-0" @change="selection.id = ''">
                    <option v-for="(name, type) in sourceNames" :key="type" :value="type">{{ name }}</option>
                </select>
            </label>
            <p v-if="showWarning" :id="warning" role="status" class="ds-description sm:col-span-2">
                Esta fuente requiere permiso para recibir fragmentos de clasificación restringida.
                <template v-if="eligible.length">Elige otra conexión de destino.</template>
                <template v-else>Cambia el tipo de fuente o pide al administrador que revise tus permisos.</template>
            </p>
            <label v-if="!contextual" class="grid min-w-0 gap-1">
                {{ field.label }}
                <input v-model="selection.id" :aria-describedby="hint" required min="1" type="number" class="ds-input min-w-0" />
            </label>
            <p v-if="!contextual" :id="hint" aria-live="polite" class="ds-description self-end">{{ field.help }}</p>
            <div class="flex flex-wrap items-center gap-3 border-t border-line pt-4 sm:col-span-2">
                <TButton type="submit" :disabled="!ready">Revisar fragmento</TButton>
                <p class="text-sm text-muted">Revisar no envía nada. Después podrás elegir el texto y confirmar el envío.</p>
            </div>
        </form>
    </details>
</template>
