<script setup lang="ts">
import { ref } from 'vue'
import { personal } from './space'
const props = defineProps<{ reference: string }>()
type Entry = {
    actor: string | null
    actor_positions: string[]
    event: string
    created_at: string
    owner: string | null
    previous_owner?: string | null
    effect?: string | null
    versions: number[]
}
const events = ref<Entry[]>([])
const message = ref('')
async function read(e: Event) {
    if (!(e.target as HTMLDetailsElement).open) return
    events.value = []
    message.value = 'Consultando…'
    try {
        const data = await personal<{ events: Entry[] }>('/historial/' + props.reference.replaceAll(':', '/'))
        events.value = data.events
        message.value = events.value.length ? '' : 'Sin cambios visibles.'
    } catch {
        message.value = 'No se puede abrir este historial.'
    }
}
const labels: Record<string, string> = {
    'accion.creada': 'Acción creada',
    'accion.avance': 'Avance registrado',
    'accion.vinculada': 'Origen vinculado',
    'riesgo.registrado': 'Riesgo registrado',
    'riesgo.propietario': 'Cambio de propietario',
    'riesgo.evaluado': 'Evaluación del riesgo',
    'riesgo.decision': 'Decisión de riesgo',
    'riesgo.excepcion': 'Resolución de la excepción',
    'riesgo.vencida': 'Decisión vencida',
    'riesgo.titulo': 'Cambio de nombre del riesgo',
    'accion.titulo': 'Cambio de nombre de la acción',
    'incidente.titulo': 'Cambio de nombre del incidente',
    'auditoria.titulo': 'Cambio de nombre de la auditoría',
    'registro.seguimiento': 'Seguimiento',
    'incidente.registrado': 'Incidente registrado',
    'hallazgo.registrado': 'Hallazgo registrado',
    'auditoria.registrada': 'Auditoría registrada',
    'auditoria.autorizada': 'Acceso a la auditoría concedido',
    'auditoria.revocada': 'Acceso a la auditoría revocado',
    'evidence.request': 'Evidencia solicitada',
    'evidence.request.owner': 'Cambio de responsable',
    'evidence.promise': 'Compromiso de entrega',
    'evidence.follow': 'Seguimiento de la entrega',
    'evidence.escalate': 'Solicitud escalada',
    'evidence.extension': 'Solicitud de prórroga',
    'evidence.extension.decide': 'Decisión de prórroga',
    'evidence.approved': 'Evidencia aprobada',
    'evidence.observed': 'Evidencia observada',
    'version.confirmed': 'Versión recibida',
    'inventory.reassigned': 'Cambio de responsable',
    'inventory.updated': 'Actualización',
    'inventory.created': 'Registro creado',
}
</script>
<template>
    <details @toggle="read">
        <summary class="cursor-pointer font-medium text-brand">Historial</summary>
        <p role="status" class="text-muted">{{ message }}</p>
        <ol>
            <li v-for="(event, i) in events" :key="i" class="border-t border-line py-2 wrap-anywhere">
                <strong>{{ labels[event.event] ?? event.event }}</strong>
                <span v-if="event.effect"> · {{ event.effect }}</span>
                <p class="text-muted">
                    {{ event.created_at.slice(0, 16) }} · {{ event.actor ?? 'Sistema' }}
                    <span v-if="event.actor_positions.length"> · {{ event.actor_positions.join(', ') }}</span>
                </p>
                <p v-if="event.owner">
                    Responsable ·
                    <span v-if="event.previous_owner && event.previous_owner !== event.owner">
                        {{ event.previous_owner }} →
                    </span>
                    {{ event.owner }}
                </p>
                <a v-for="id in event.versions" :key="id" class="ml-2 text-brand underline" :href="'/evidencias/versiones/' + id">
                    Respaldo #{{ id }}
                </a>
            </li>
        </ol>
    </details>
</template>
