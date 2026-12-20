<script setup lang="ts">
import {computed,ref} from 'vue'
import {Download} from 'lucide-vue-next'
import {eventNames,stateNames,type Evidence,type EvidenceItem} from './types'
import WorkDialog from './WorkDialog.vue'
import UploadField from './UploadField.vue'
import PostForm from './PostForm.vue'
import TStatus from '../../Design/TStatus.vue'
import PositionField from '../../Design/PositionField.vue'
const props=defineProps<{item:EvidenceItem} & Pick<Evidence,'today'|'positions'|'staffed'>>()
defineEmits<{close:[]}>()
const current=computed(()=>props.item.versions[0])
const follow=ref(props.item.can_submit?'promise':'follow')
const request=computed(()=>'/evidencias/solicitudes/'+props.item.id)
</script>
<template>
    <WorkDialog :title="item.title+' · '+item.code" @close="$emit('close')">
        <article class="grid gap-5">
            <div>
                <h3>{{item.company}} · {{item.service}} · {{item.owner}}</h3>
                <p class="ds-description">Período del {{item.period_from}} al {{item.period_until}}</p>
                <p class="ds-description">Plazo original {{item.original_due_on}} · Plazo vigente {{item.due_on}}</p>
                <TStatus class="mt-2" :tone="item.late?'danger':item.status==='approved'?'success':'info'">{{stateNames[item.status]}}{{item.late?' · Atrasada':''}}</TStatus>
            </div>
            <section v-if="item.can_assign" class="grid gap-3 rounded-lg border border-line p-4">
                <h3>Asignar cargo responsable</h3>
                <p class="ds-description">Los titulares del cargo en {{item.company}} recibirán acceso a esta solicitud y sus archivos. La asignación personal anterior termina aquí. Las próximas solicitudes de la serie conservan su configuración.</p>
                <PostForm :action="request+'/cargo'" submit="Asignar cargo" :disabled="!positions.length">
                    <PositionField :positions :staffed :company-id="item.company_id" task/>
                </PostForm>
            </section>
            <section v-if="item.versions.length">
                <h3>Versiones presentadas</h3>
                <div v-for="v in item.versions" :key="v.id" class="mt-3 border-t border-line pt-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <a v-if="!v.damaged_at" :href="'/evidencias/versiones/'+v.id"><Download :size="16" aria-hidden="true"/>Versión {{v.number}}</a>
                        <span v-else class="text-danger">Versión {{v.number}} dañada</span>
                        <span class="ds-label">{{stateNames[v.status]}} · {{v.valid_from}} al {{v.valid_until}}</span>
                    </div>
                    <p v-if="v.comment" class="mt-2 whitespace-pre-line">{{v.comment}}</p>
                </div>
            </section>
            <PostForm v-if="item.can_submit && ['open','observed'].includes(item.status)" :action="request+'/presentar'" :submit="item.status==='open'?'Presentar evidencia':'Presentar corrección'">
                <UploadField/>
                <label>Válida hasta<input type="date" name="valid_until" :min="today" required></label>
            </PostForm>
            <PostForm v-if="item.status==='review' && item.can_review && current && !current.damaged_at" :action="'/evidencias/versiones/'+current.id+'/revisar'" submit="Registrar revisión">
                <label>Decisión sobre la versión {{current.number}}<select name="approved" required><option value="">Elegir decisión</option><option value="1">Aprobar</option><option value="0">Observar</option></select></label>
                <label class="col-span-full">Comentario de revisión<textarea name="comment" maxlength="4000" placeholder="Si observas la evidencia, indica qué debe corregir el responsable."/></label>
            </PostForm>
            <p v-else-if="item.status==='review' && item.can_submit" class="text-muted">Pendiente de revisión por otra persona autorizada.</p>
            <details v-if="item.status!=='approved' && (item.can_submit || item.can_follow)" class="border-t border-line pt-4">
                <summary>Registrar seguimiento o solicitar una prórroga</summary>
                <PostForm :action="request+'/seguimiento'" submit="Guardar seguimiento">
                    <label>Gestión<select v-model="follow" name="kind">
                        <template v-if="item.can_submit"><option value="promise">Compromiso de entrega</option><option value="extension">Solicitud de prórroga</option></template>
                        <template v-if="item.can_follow"><option value="follow">Gestión del oficial</option><option value="escalate">Escalamiento manual</option></template>
                    </select></label>
                    <label v-if="['promise','extension'].includes(follow)">Fecha propuesta<input type="date" name="date" required :min="item.due_on"></label>
                    <label class="col-span-full">Motivo o detalle<textarea name="note" required maxlength="4000"/></label>
                    <p class="col-span-full text-muted">Solo una prórroga aprobada modifica el plazo. La decisión de escalar se registra sin notificar automáticamente a la jefatura.</p>
                </PostForm>
            </details>
            <section v-if="item.events.length">
                <h3>Seguimiento</h3>
                <div v-for="event in item.events" :key="event.id" class="mt-4 grid gap-2 border-t border-line pt-4">
                    <strong>{{eventNames[event.kind]}} · {{event.created_at.slice(0,10)}}</strong>
                    <p>{{event.note}} {{event.date?' · '+event.date:''}}</p>
                    <p v-if="event.kind==='extension'" class="text-muted">{{event.approved===null?'Sin resolución':event.approved?'Aprobada':'Rechazada'}} {{event.comment}}</p>
                    <PostForm v-if="event.can_decide && item.status!=='approved'" :action="'/evidencias/prorrogas/'+event.id" submit="Resolver prórroga">
                        <label>Decisión<select name="approved" required><option value="">Elegir decisión</option><option value="1">Aprobar</option><option value="0">Rechazar</option></select></label>
                        <label>Motivo<textarea name="comment" required maxlength="4000"/></label>
                    </PostForm>
                </div>
            </section>
        </article>
    </WorkDialog>
</template>
