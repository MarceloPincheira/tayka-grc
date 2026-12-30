<script setup lang="ts">
import {computed,ref} from 'vue'
import TField from '../../../Design/TField.vue'
import PositionField from '../../../Design/PositionField.vue'
import TStatus from '../../../Design/TStatus.vue'
import PostForm from './PostForm.vue'
import { describeControlScopes } from './requestBatches'
import {versionDate} from '../Documents/libraryContent'
import {matches,pauseReasons,type Evidence} from '../types'

const props=defineProps<Pick<Evidence,'schedules'|'positions'|'staffed'|'decisions'>>()
const unavailableScope = 'Alcance no disponible'
const search = ref('')
const paused = ref(false)
const decisionsById = computed(() => new Map(props.decisions.map(scope => [scope.id, scope])))
const programs = computed(() => props.schedules.map(schedule => {
    const ids = schedule.decision_ids.map(Number)
    const authorized = ids.map(id => decisionsById.value.get(id)).filter(scope => scope !== undefined)
    const scopes = new Map(describeControlScopes(authorized).map(scope => [scope.id, scope]))
    return { ...schedule, controls: ids.map(id => ({ id, scope: scopes.get(id) })) }
}))
const visible = computed(() => programs.value.filter(schedule => {
    if (paused.value && !schedule.paused_reason) return false
    const controls = schedule.controls.map(({ scope }) => scope ? scope.control_label + ' ' + scope.label : unavailableScope)
    return matches([schedule.title, schedule.owner, schedule.creator, ...controls].join(' '), search.value)
}))
</script>

<template>
    <section class="ds-panel grid gap-5">
        <div>
            <h2>Solicitudes periódicas</h2>
            <p class="ds-description" role="status">{{visible.length===1?'1 programación':visible.length+' programaciones'}} · {{visible.filter(s=>s.paused_reason).length}} en pausa</p>
        </div>
        <p v-if="!schedules.length" class="empty">Sin próximos períodos. Para repetir una solicitud, indica el intervalo en días al crearla.</p>
        <div v-else class="flex flex-wrap items-end gap-4">
            <div class="w-full sm:max-w-md sm:flex-1">
                <TField v-model="search" type="search" label="Buscar programación" placeholder="Título, responsable o control"/>
            </div>
            <label><input v-model="paused" type="checkbox">Solo en pausa</label>
        </div>
        <p v-if="schedules.length && !visible.length" class="empty">Sin coincidencias. Cambia la búsqueda o desmarca «Solo en pausa».</p>
        <details v-for="s in visible" :key="s.id" name="schedule-task" class="border-t border-line pt-4">
            <summary>
                #{{s.id}} · {{s.title}} · Próximo período {{versionDate(s.next_start)}}
                <TStatus :tone="s.paused_reason?'warning':'info'">{{s.paused_reason?'En pausa':'Activa'}}</TStatus>
                <span class="ml-2 font-semibold text-brand">{{s.paused_reason?'Revisar y reanudar':'Revisar y pausar'}}</span>
            </summary>
            <div class="grid gap-3">
                <p>Responsable · {{s.owner}}. Se repite cada {{s.interval_days}} días.</p>
                <p>Autorizada por {{s.creator??'una cuenta sin identificar'}}.</p>
                <ul class="grid gap-2">
                    <li v-for="{ id, scope } in s.controls" :key="id" class="min-w-0 wrap-anywhere">
                        {{ scope?.control_label ?? unavailableScope }}
                        <span v-if="scope?.scopeDetail" class="block text-sm text-muted">
                            {{ scope.scopeDetail }}<template v-if="scope.showPeriod"> · {{ versionDate(scope.period_from) }} al {{ versionDate(scope.period_until) }}</template>
                        </span>
                    </li>
                </ul>
                <PostForm v-if="s.paused_reason" :action="'/evidencias/programaciones/'+s.id" submit="Autorizar y reanudar" :disabled="!positions.length">
                    <input type="hidden" name="action" value="resume">
                    <p class="col-span-full">{{pauseReasons[s.paused_reason]}} Al reanudar autorizas con tu cuenta las solicitudes desde el período indicado. Se conservan las entregas y asignaciones anteriores.</p>
                    <PositionField :positions :staffed label="Cargo responsable de las próximas solicitudes" :value="s.owner_position_id" task/>
                </PostForm>
                <PostForm v-else :action="'/evidencias/programaciones/'+s.id" submit="Pausar programación" inline>
                    <input type="hidden" name="action" value="pause">
                    <p>La pausa detiene las nuevas solicitudes hasta que se autorice la reanudación.</p>
                </PostForm>
            </div>
        </details>
    </section>
</template>
