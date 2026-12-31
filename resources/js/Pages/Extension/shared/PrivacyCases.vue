<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import TStatus from '../../../Design/TStatus.vue'
import Command from './Command.vue'
import Input from './Input.vue'
import { role, shortDate, describe } from './types'
import { series } from './rules'
import type { Activity } from './privacy'
const props = defineProps<{ detail: Activity }>()
const path = computed(() => '/privacidad/' + props.detail.id)
const categories = ref('')
onMounted(() => {
    const target = document.getElementById('solicitud-' + props.detail.selectedCase)
    if (target) requestAnimationFrame(() => target.focus())
})
</script>

<template>
    <section class="ds-panel grid min-w-0 gap-4">
        <h2 class="ds-title">Derechos de los titulares</h2>
        <details v-if="detail.cases">
            <summary class="cursor-pointer font-semibold text-brand">Abrir expediente restringido</summary>
            <Command :target="path + '/derechos'" submit="Registrar solicitud">
                <Input label="Referencia interna" name="reference" hint="Utiliza un código sin datos personales." />
                <Input label="Derecho solicitado" name="right" />
                <Input label="Recepción" name="received_on" type="date" />
                <Input label="Fecha límite" name="due_on" type="date" />
                <Input
                    label="Responsable del expediente"
                    name="owner_position_id"
                    type="select"
                    :values="detail.positions"
                />
                <Input
                    label="Tratamientos afectados"
                    name="activities"
                    type="many"
                    :values="detail.activities"
                    :fixed="detail.id"
                />
            </Command>
        </details>
        <p v-if="!detail.requests?.length" class="ds-description">Sin solicitudes disponibles.</p>
        <article
            v-for="entry in detail.requests"
            :id="'solicitud-' + entry.id"
            :key="entry.id"
            tabindex="-1"
            :aria-current="entry.id === detail.selectedCase ? 'true' : undefined"
            class="grid min-w-0 scroll-mt-28 gap-2 border-t border-line pt-3"
            :class="{ 'rounded-lg border-l-4 border-l-brand bg-soft p-4': entry.id === detail.selectedCase }"
        >
            <span v-if="entry.id === detail.selectedCase" class="text-sm font-semibold text-brand">Solicitud seleccionada</span>
            <h3 class="font-semibold">
                {{ entry.reference }} · {{ entry.right }}
                <TStatus :tone="entry.delivered_on ? 'success' : entry.overdue ? 'danger' : 'info'">
                    {{ entry.delivered_on ? 'Respondida' : entry.overdue ? 'Vencida' : 'Abierta' }}
                </TStatus>
            </h3>
            <p>{{ describe(entry.activities) }}</p>
            <p class="text-sm text-muted">
                Recibida el {{ shortDate(entry.received_on) }} · Plazo {{ shortDate(entry.due_on) }} ·
                {{ role(detail.positions, entry.owner_position_id) }}
            </p>
            <template v-if="entry.delivered_on">
                <p>Entregada el {{ shortDate(entry.delivered_on) }} · {{ entry.resolution }}</p>
                <p>{{ entry.reason }}</p>
                <a v-if="entry.file" class="font-semibold text-brand" :href="path + '/derechos/' + entry.id + '/evidencia'">
                    Descargar evidencia de entrega
                </a>
            </template>
            <details v-if="entry.respond">
                <summary class="cursor-pointer font-medium text-brand">Registrar respuesta</summary>
                <Command :target="path + '/derechos/' + entry.id" submit="Confirmar entrega">
                    <Input label="Resolución" name="resolution" type="textarea" />
                    <Input label="Fundamento" name="reason" type="textarea" />
                    <Input label="Fecha de entrega" name="delivered_on" type="date" />
                    <Input label="Evidencia de entrega" name="evidence" type="file" />
                </Command>
            </details>
        </article>
    </section>
    <section class="ds-panel grid min-w-0 gap-4">
        <h2 class="ds-title">Incidentes de privacidad</h2>
        <details v-if="detail.incidentActivities && detail.origins?.length">
            <summary class="cursor-pointer font-semibold text-brand">Vincular incidente del SGSI</summary>
            <Command :target="path + '/incidentes'" submit="Guardar decisión">
                <Input label="Incidente" name="incident_id" type="select" :values="detail.origins" />
                <Input
                    label="Tratamientos afectados"
                    name="activities"
                    type="many"
                    :values="detail.incidentActivities"
                    :fixed="detail.id"
                />
                <Input
                    label="Categorías comprometidas"
                    name="category_list"
                    type="textarea"
                    hint="Una categoría por línea."
                    @change="categories = $event"
                />
                <input
                    v-for="category in series(categories)"
                    :key="category"
                    name="categories[]"
                    type="hidden"
                    :value="category"
                />
                <Input label="Impacto sobre los titulares" name="impact" type="textarea" />
                <Input label="Medidas" name="measures" type="textarea" />
                <Input
                    label="Notificación"
                    name="notification"
                    type="select"
                    :choices="['notificar', 'no notificar', 'pendiente']"
                />
                <Input label="Fundamento" name="reason" type="textarea" />
                <Input label="Evidencia" name="evidence" type="file" />
            </Command>
        </details>
        <p v-if="!detail.incidents?.length" class="ds-description">Sin incidentes vinculados disponibles.</p>
        <article v-for="entry in detail.incidents" :key="entry.id" class="grid gap-2 border-t border-line pt-3">
            <Link :href="'/incidentes?id=' + entry.incident_id" class="font-semibold text-brand">
                {{ entry.name }} · Ver incidente y acciones
            </Link>
            <p>{{ describe(entry.activities) }} · {{ entry.categories.join(', ') }}</p>
            <p>Impacto · {{ entry.impact }}</p>
            <p>Medidas · {{ entry.measures }}</p>
            <p>Decisión · {{ entry.notification }} · {{ entry.reason }}</p>
            <a v-if="entry.file" class="font-medium text-brand" :href="path + '/incidentes/' + entry.id + '/evidencia'">Descargar evidencia</a>
        </article>
    </section>
</template>
