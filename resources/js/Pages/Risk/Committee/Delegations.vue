<script setup lang="ts">
import { ref } from 'vue'
import { date, descriptions, title } from '../models'
import type { Committee } from './committee'
import TStatus from '../../../Design/TStatus.vue'
import TaskForm from '../Actions/TaskForm.vue'
const props = defineProps<{ committee: Committee }>()
const urgent = ref(props.committee.officer ? '0' : '1')
const holder = ref(props.committee.officer ? props.committee.actor : null)
</script>

<template>
    <h2 id="suplencias" class="text-2xl font-bold">Suplencias del oficial</h2>
    <section class="ds-panel grid gap-4">
        <details>
            <summary class="font-semibold text-brand">{{ committee.officer ? 'Registrar suplencia' : 'Solicitar suplencia de emergencia' }}</summary>
            <TaskForm class="mt-4" action="/comite/suplencias" :submit="urgent === '1' ? 'Solicitar votación unánime' : 'Programar suplencia'">
                <label class="grid gap-1.5 font-medium">Tipo de suplencia
                    <select class="ds-input" name="emergency" v-model="urgent" @change="holder = urgent === '1' ? null : committee.actor">
                        <option value="0" v-if="committee.officer">Programada</option><option value="1" v-if="committee.member">Emergencia</option>
                    </select>
                </label>
                <template v-if="urgent === '1'">
                    <label class="grid gap-1.5 font-medium">Oficial impedido
                        <select class="ds-input min-w-0" name="holder_id" required v-model="holder">
                            <option :value="null">Selecciona el titular</option>
                            <option v-for="id in committee.officers.filter(id => id !== committee.actor)" :key="id" :value="id">{{ title(committee.users,id) }}</option>
                        </select>
                    </label>
                    <p class="text-muted sm:col-span-2">Se exige unanimidad sobre la persona, los permisos y la duración. El oficial impedido queda fuera del cómputo. Si el candidato integra el comité, el caso quedará pendiente.</p>
                    <label class="grid gap-1.5 font-medium">Plazo de votación (UTC)<input class="ds-input min-w-0" name="deadline" type="datetime-local" required /></label>
                </template>
                <input v-else type="hidden" name="holder_id" :value="committee.actor" />
                <label class="grid gap-1.5 font-medium">Suplente registrado
                    <select name="delegate_id" class="ds-input min-w-0" required>
                        <option value="">Selecciona una cuenta</option>
                        <option v-for="u in committee.users.filter(u => u.id !== holder)" :key="u.id" :value="u.id">{{ u.name }} · #{{ u.id }}</option>
                    </select>
                </label>
                <label class="grid gap-1.5 font-medium">Inicio (UTC)<input class="ds-input min-w-0" type="datetime-local" name="starts_at" required /></label>
                <label class="grid gap-1.5 font-medium">Fin (UTC)<input class="ds-input min-w-0" type="datetime-local" name="ends_at" required /></label>
                <fieldset class="flex flex-wrap gap-3 sm:col-span-2">
                    <legend class="mb-2 font-medium">Permisos de gestión</legend>
                    <label v-for="key in committee.resources" :key="key" class="flex items-center gap-2">
                        <input type="checkbox" class="size-4 accent-brand" name="permissions[]" :value="key" /> {{ descriptions[key] }}
                    </label>
                </fieldset>
            </TaskForm>
        </details>
        <p v-if="!committee.delegations.length" class="text-muted">{{ committee.officer
            ? 'No hay suplencias registradas a tu nombre.'
            : 'Las solicitudes de emergencia requieren unanimidad. Puedes seguir las votaciones en la agenda.' }}</p>
        <div v-for="item in committee.delegations" :key="item.id" class="grid gap-2 border-t border-line pt-3">
            <strong>{{ title(committee.users,item.delegate_id) }} · {{ date(item.starts_at) }} – {{ date(item.ends_at) }} UTC</strong>
            <p>{{ item.permissions.map(k => descriptions[k]).join(', ') }}</p>
            <p v-if="item.revoked_at">Revocada el {{ date(item.revoked_at) }}</p>
            <TStatus v-else-if="item.ends_at <= committee.currentTime" tone="neutral" class="justify-self-start">Finalizada</TStatus>
            <template v-else>
                <TStatus :tone="item.approved_at ? 'success' : 'warning'" class="justify-self-start">{{ item.approved_at ? 'Aprobada' : 'Sin activar' }}</TStatus>
                <TaskForm v-if="committee.officer" compact danger :action="'/comite/suplencias/' + item.id + '/revocar'" submit="Revocar suplencia" />
            </template>
        </div>
    </section>
    <section v-if="committee.officer" id="informes" tabindex="-1" class="ds-panel grid scroll-mt-4 gap-4 target:ring-2 target:ring-brand">
        <h2 class="ds-title">Informes de suplencia</h2>
        <p class="text-muted" v-if="!committee.reports.length">Los informes se generan al terminar cada suplencia.</p>
        <details v-for="report in committee.reports" :key="report.id">
            <summary class="font-semibold text-brand">{{ title(committee.users,report.delegate_id) }} · {{ date(report.from) }} – {{ date(report.until) }}</summary>
            <h3 class="mt-3 mb-1 font-bold">Acciones y decisiones · {{ report.events.length }}</h3>
            <p v-for="(event, i) in report.events" :key="i">{{ date(event.created_at) }} · {{ descriptions[event.object_type] }} #{{ event.object_id }} · {{ event.event }}</p>
            <h3 class="mt-3 mb-1 font-bold">Pendientes · {{ report.pending.length }}</h3>
            <p v-for="task in report.pending" :key="task.id">{{ task.name }} · <span v-if="task.owner">{{ task.owner }} · </span>{{ date(task.due_on) }} · {{ task.progress }} %</p>
        </details>
    </section>
</template>
