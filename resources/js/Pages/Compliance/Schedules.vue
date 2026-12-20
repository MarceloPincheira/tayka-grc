<script setup lang="ts">
import TStatus from '../../Design/TStatus.vue'
import PostForm from './PostForm.vue'
import {pauseReasons,type Evidence} from './types'

const props=defineProps<Pick<Evidence,'schedules'|'users'|'decisions'>>()
const decisionLabel=(id:number)=>props.decisions.find(d=>d.id===Number(id))?.label??'Alcance no disponible'
</script>

<template>
    <section class="ds-panel grid gap-5">
        <div>
            <h2>Solicitudes periódicas</h2>
            <p class="ds-description" role="status">{{schedules.length}} programaciones · {{schedules.filter(s=>s.paused_reason).length}} en pausa</p>
        </div>
        <p v-if="!schedules.length" class="empty">Sin próximos períodos. Para repetir una solicitud, indica el intervalo en días al crearla.</p>
        <details v-for="s in schedules" :key="s.id" class="border-t border-line pt-4">
            <summary>
                #{{s.id}} · {{s.title}} · Próximo período {{s.next_start}}
                <TStatus :tone="s.paused_reason?'warning':'info'">{{s.paused_reason?'En pausa':'Activa'}}</TStatus>
            </summary>
            <div class="grid gap-3">
                <p>Responsable · {{s.owner}}. Se repite cada {{s.interval_days}} días.</p>
                <p>Autorizada por {{s.creator??'una cuenta sin identificar'}}.</p>
                <ul class="grid gap-2 text-muted"><li v-for="id in s.decision_ids" :key="id">{{decisionLabel(id)}}</li></ul>
                <PostForm v-if="s.paused_reason" :action="'/evidencias/programaciones/'+s.id" submit="Autorizar y reanudar">
                    <input type="hidden" name="action" value="resume">
                    <p class="col-span-full">{{pauseReasons[s.paused_reason]}} Al reanudar autorizas con tu cuenta las solicitudes desde el período indicado. Se conservan las entregas y asignaciones anteriores.</p>
                    <label>Responsable de las próximas solicitudes
                        <select name="owner_id" required>
                            <option value="">Elige una persona</option>
                            <option v-for="u in users" :key="u.id" :value="u.id" :selected="u.id===s.owner_id">{{u.name}}</option>
                        </select>
                    </label>
                </PostForm>
                <PostForm v-else :action="'/evidencias/programaciones/'+s.id" submit="Pausar programación" inline>
                    <input type="hidden" name="action" value="pause">
                    <p>La pausa detiene las nuevas solicitudes hasta que se autorice la reanudación.</p>
                </PostForm>
            </div>
        </details>
    </section>
</template>
