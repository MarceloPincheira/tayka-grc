<script setup lang="ts">
import { computed } from 'vue'
import Choices from '../Shared/Choices.vue'
import TaskForm from '../Actions/TaskForm.vue'
import TButton from '../../../Design/TButton.vue'
import TStatus from '../../../Design/TStatus.vue'
import RecordSummary from '../../../Design/RecordSummary.vue'
import { date, descriptions, title } from '../models'
import { minuteTask, signature, type Committee, type Meeting, type Minute } from './committee'
const props = defineProps<{ meeting: Meeting; minutes: Minute[]; committee: Committee }>()
const current = computed(() => props.minutes[0])
const items = computed(() => props.committee.topics.filter(t => t.meeting_id === props.meeting.id))
const pending = computed(() => items.value.filter(t => !t.resolved_at))
const task = computed(() => current.value && minuteTask(current.value, props.committee))
const scheduled = computed(() => props.meeting.starts_at > props.committee.currentTime)
const facts = computed(() => [
    { label: 'Inicio', value: date(props.meeting.starts_at) + ' UTC' },
    { label: 'Asuntos pendientes', value: pending.value.length + ' de ' + items.value.length },
    ...(current.value ? [{ label: 'Firmas del acta', value: current.value.signatures.filter(s => s.signed_at).length + ' de ' + current.value.signers.length }] : []),
])
function openMinute() {
    const minute = document.getElementById('acta-' + current.value.id)
    if (!(minute instanceof HTMLDetailsElement)) return
    minute.open = true
    minute.querySelector('summary')?.focus()
}
</script>
<template>
    <section class="ds-panel grid gap-3">
        <h3 class="ds-title">{{ meeting.name }}</h3>
        <RecordSummary :facts="facts">
            <template #status>
                <TStatus v-if="current" :tone="current.official_at ? 'success' : 'info'">{{ current.official_at ? 'Acta oficializada' : 'Acta en revisión' }}</TStatus>
                <TStatus v-else :tone="scheduled ? 'neutral' : 'warning'">{{ scheduled ? 'Programada' : pending.length ? 'Pendiente de decisión' : 'Sin acta' }}</TStatus>
            </template>
            <TButton v-if="task" :aria-controls="'acta-' + current.id" @click="openMinute">{{ task }}</TButton>
        </RecordSummary>
        <a v-for="topic in pending" :key="topic.id" :href="'#asunto-' + topic.id" class="font-semibold text-brand">{{ topic.title }} · {{ descriptions[topic.status] }}</a>
        <details v-if="items.length > pending.length">
            <summary class="font-semibold text-brand">Asuntos resueltos · {{ items.length - pending.length }}</summary>
            <a v-for="topic in items.filter(t => t.resolved_at)" :key="topic.id" :href="'#asunto-' + topic.id" class="mt-2 block text-brand">{{ topic.title }} · {{ descriptions[topic.status] }}</a>
        </details>
        <details v-for="(v, i) in minutes" :key="v.id" :id="'acta-' + v.id" :name="'actas-' + meeting.id" class="border-t border-line pt-3">
            <summary class="font-semibold text-brand">Acta v{{ v.version }} · {{ v.official_at ? 'Oficializada' : i ? 'Histórica' : 'En revisión' }}
            </summary>
            <div class="mt-4 grid gap-4">
                <p><strong>Asistencia</strong> · {{ v.attendees.map(id => title(committee.users,id)).join(', ') }}</p>
                <p class="whitespace-pre-wrap">{{ v.deliberations }}</p>
                <div v-for="t in v.agreements" :key="t.id" class="rounded-lg bg-soft p-3">
                    <strong>{{ t.title }} · {{ descriptions[t.status] }}</strong>
                    <p class="whitespace-pre-wrap">{{ t.details }}</p>
                    <p v-if="t.snapshot?.owner">Cargo propietario al decidir · {{ t.snapshot.owner }}</p>
                    <p v-for="vote in t.votes" :key="vote.user_id">{{ title(committee.users, vote.user_id) }} · {{ descriptions[vote.vote] }} · {{ date(vote.created_at) }}</p>
                </div>
                <div v-for="id in v.signers" :key="id" class="flex flex-wrap items-center gap-3">
                    {{ title(committee.users,id) }}
                    <TStatus :tone="signature(v,id)?.signed_at ? 'success' : 'info'">{{ signature(v,id)?.signed_at ? 'Firmada · ' + date(signature(v,id)?.signed_at) : signature(v,id) ? 'Revisada' : 'Pendiente de revisión' }}</TStatus>
                    <TaskForm v-if="!i && !v.official_at && committee.member && id === committee.actor && !signature(v,id)?.signed_at"
                        compact :action="'/comite/actas/' + v.id + (signature(v,id) ? '/firmar' : '/revisar')"
                        :submit="signature(v,id) ? 'Firmar esta versión' : 'Confirmar revisión'" />
                </div>
                <TaskForm v-if="committee.officer && !i && !v.official_at && v.signers.every(id => signature(v,id)?.signed_at)"
                    compact :action="'/comite/actas/' + v.id + '/oficializar'" submit="Oficializar y bloquear el acta" />
                <p v-for="a in v.amendments" :key="a.id" class="whitespace-pre-wrap">Enmienda de {{ title(committee.users,a.user_id) }} · {{ date(a.created_at) }} · {{ a.correction }}</p>
                <details v-if="committee.officer && v.official_at" :key="v.amendments.length" name="editar-comite">
                    <summary class="font-semibold text-brand">Añadir enmienda</summary>
                    <TaskForm class="mt-3" :action="'/comite/actas/' + v.id + '/enmiendas'" submit="Registrar enmienda">
                        <label class="grid gap-1.5 font-medium sm:col-span-2">Corrección del acta oficial
                            <textarea name="correction" required class="ds-input h-auto py-2" rows="3" maxlength="5000" />
                        </label>
                    </TaskForm>
                </details>
            </div>
        </details>
        <template v-if="committee.officer && !current?.official_at">
            <p v-if="scheduled" class="text-muted">El acta se habilita al iniciar la sesión.</p>
            <p v-else-if="pending.length" class="text-muted">Resuelve o posterga los asuntos pendientes antes de redactar el acta.</p>
            <details v-else :key="current?.id" name="editar-comite">
                <summary class="font-semibold" :class="current ? 'text-brand' : 'inline-flex rounded-lg bg-brand px-4 py-2 text-on-brand hover:bg-brand-hover'">{{ current ? 'Preparar otra versión' : 'Redactar acta' }}</summary>
                <p class="ds-description">Se incorporan los acuerdos, los votos y las resoluciones urgentes pendientes. Cada nueva versión requiere sus propias firmas.</p>
                <TaskForm class="mt-4" :action="'/comite/sesiones/' + meeting.id + '/actas'" submit="Guardar versión para revisión">
                    <Choices name="attendees" label="Asistentes" :options="committee.users" :selected="current?.attendees" />
                    <label class="grid gap-1.5 font-medium sm:col-span-2">Deliberaciones
                        <textarea class="ds-input h-auto py-2" rows="5" name="deliberations" required maxlength="10000" :value="current?.deliberations" />
                    </label>
                    <Choices name="signers" label="Integrantes que deben revisar y firmar" :options="committee.users.filter(u => committee.members.includes(u.id))" :selected="current?.signers" />
                </TaskForm>
            </details>
        </template>
    </section>
</template>
