<script setup lang="ts">
import { computed, reactive, useId } from 'vue'
import TButton from '../../../Design/TButton.vue'
import { client, fragmentFields, sourceNames, validSourceId, type Client } from '../helpers'

const props = defineProps<{ campaign: { id: number; name: string } | null; destinations: { id: number; client: Client }[] }>()
const emit = defineEmits<{ review: [data: { connection: number; type: keyof typeof sourceNames; id: number }] }>()
const hint = useId()
const selection = reactive<{ connection: number; type: keyof typeof sourceNames; id: number | '' }>({
    connection: 0, type: props.campaign ? 'training' : 'source', id: props.campaign?.id ?? '',
})
const field = computed(() => fragmentFields[selection.type])
const ready = computed(() => validSourceId(selection.id) && props.destinations.some(d => d.id === selection.connection))

function review() {
    if (ready.value && selection.id) emit('review', { ...selection, id: selection.id })
}
</script>

<template>
    <details id="compartir" class="ds-panel" :open="!!campaign">
        <summary class="ds-title cursor-pointer">
            Compartir un fragmento
            <span class="ml-1 text-sm font-medium text-muted">Opcional</span>
        </summary>
        <p v-if="campaign" class="ds-description">Material de capacitación · {{ campaign.name }} · Registro {{ campaign.id }}. Elige la conexión que podrá recibir el fragmento.</p>
        <p v-else class="ds-description">Elige de dónde copiar el texto y qué conexión podrá recibirlo.</p>
        <form class="mt-4 grid min-w-0 gap-4 sm:grid-cols-2" @submit.prevent="review">
            <label class="grid min-w-0 gap-1">
                Conexión de destino
                <select v-model="selection.connection" required class="ds-input min-w-0">
                    <option disabled :value="0">Elige una conexión</option>
                    <option v-for="item in destinations" :key="item.id" :value="item.id">
                        {{ client[item.client] }} #{{ item.id }}
                    </option>
                </select>
            </label>
            <label v-if="!campaign" class="grid min-w-0 gap-1">
                Tipo de fuente
                <select v-model="selection.type" class="ds-input min-w-0" @change="selection.id = ''">
                    <option v-for="(name, type) in sourceNames" :key="type" :value="type">{{ name }}</option>
                </select>
            </label>
            <label v-if="!campaign" class="grid min-w-0 gap-1">
                {{ field.label }}
                <input v-model="selection.id" :aria-describedby="hint" required min="1" type="number" class="ds-input min-w-0" />
            </label>
            <p v-if="!campaign" :id="hint" aria-live="polite" class="ds-description self-end">{{ field.help }}</p>
            <div class="flex flex-wrap items-center gap-3 border-t border-line pt-4 sm:col-span-2">
                <TButton type="submit" :disabled="!ready">Revisar fragmento</TButton>
                <p class="text-sm text-muted">Revisar no envía nada. Después podrás elegir el texto y confirmar el envío.</p>
            </div>
        </form>
    </details>
</template>
