<script setup lang="ts">
import { nextTick, ref } from 'vue'
import { followUpState, scoped, type Entry, type Finding, type Options } from '../models'
import TaskForm from './TaskForm.vue'
import TaskEditor from './TaskEditor.vue'
import Choices from '../Shared/Choices.vue'
const props = defineProps<{ item: Finding; options: Options; incident?: Entry; company: number }>()
const form = ref<InstanceType<typeof TaskEditor>>()
async function saved() {
    form.value?.close()
    await nextTick()
    document.getElementById(props.incident ? 'estado-registro' : 'hallazgo-' + props.item.id)?.focus()
}
</script>
<template>
    <TaskEditor ref="form" :id="incident ? 'seguimiento' : undefined" :secondary="!incident || item.status === 'cerrado'"
        :title="incident ? 'Editar seguimiento del incidente' : 'Registrar seguimiento'">
        <TaskForm class="mt-4" :action="(incident ? '/incidentes/' : '/hallazgos/') + item.id + '/seguimiento'" submit="Guardar seguimiento" @saved="saved">
            <label class="grid content-start gap-1.5 font-medium">Estado
                <select class="ds-input" name="status" :value="item.status" required>
                    <option v-for="state in ['abierto', 'en_proceso', 'cerrado'].filter(state => state !== 'cerrado' || !incident || incident.can.close)" :key="state" :value="state">{{ followUpState(state, item.kind) }}</option>
                </select>
            </label>
            <template v-if="incident">
                <label class="grid gap-1.5 font-medium">Medidas de respuesta
                    <textarea class="ds-input h-auto py-2" name="measures" :value="incident.measures" maxlength="10000" required rows="4" />
                </label>
                <Choices v-if="incident?.can.link" label="Añadir riesgos afectados" name="risks" :options="scoped(options.origins?.risk, company).filter(r => !incident?.risks.some(x => x.id === r.id))" />
            </template>
            <Choices label="Añadir evidencias" name="versions" :options="scoped(options.versions, company).filter(v => !item.versions.includes(v.id))" />
        </TaskForm>
    </TaskEditor>
</template>
