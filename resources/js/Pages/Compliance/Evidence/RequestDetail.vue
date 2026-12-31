<script setup lang="ts">
import {computed,nextTick,ref,watch} from 'vue'
import {Link} from '@inertiajs/vue3'
import {ArrowUpRight,ChevronLeft,ChevronRight} from 'lucide-vue-next'
import EvidenceVersion from './EvidenceVersion.vue'
import {eventNames,stateNames,type Evidence,type EvidenceItem} from '../types'
import {requestOwner,requestStep} from './requestBatches'
import {documentPeriod,versionDate} from '../Documents/libraryContent'
import RecordSummary from '../../../Design/RecordSummary.vue'
import WorkDialog from '../Shared/WorkDialog.vue'
import UploadField from '../Shared/UploadField.vue'
import PostForm from './PostForm.vue'
import TStatus from '../../../Design/TStatus.vue'
import TButton from '../../../Design/TButton.vue'
import PositionField from '../../../Design/PositionField.vue'
const props=defineProps<{
    item:EvidenceItem; index:number; total:number; previous?:number; next?:number; embedded?:boolean
} & Pick<Evidence,'today'|'positions'|'staffed'>>()
const emit=defineEmits<{close:[];move:[id:number]}>()
const current=computed(()=>props.item.versions[0])
const step=computed(()=>requestStep(props.item))
const verdict=ref('')
const heading=ref<HTMLElement>()
const body=ref<HTMLElement>()
const dirty=ref(false)
function move(id?:number) {
    if(!id || body.value?.querySelector('form[inert], button[aria-busy="true"]')) return
    if(dirty.value && !window.confirm('Hay cambios sin guardar. ¿Quieres descartarlos y cambiar de solicitud?')) return
    emit('move',id)
}
function leaveRequest() {
    if(body.value?.querySelector('form[inert], button[aria-busy="true"]')) return false
    return !dirty.value || window.confirm('Hay cambios sin guardar. ¿Quieres descartarlos y abrir el control?')
}
watch([()=>props.item.id,()=>props.item.status],async()=>{
    verdict.value=''
    followed()
    await nextTick()
    heading.value?.focus()
})
const pendingExtension=computed(()=>props.item.events.some(event=>event.kind==='extension' && event.approved===null))
const nextDate=computed(()=>{
    const date=new Date(props.item.due_on+'T00:00:00Z')
    date.setUTCDate(date.getUTCDate()+1)
    return date.toISOString().slice(0,10)
})
const follow=ref(props.item.can_submit?'promise':'follow')
const proposedDate=ref('')
const note=ref('')
function followed() {
    dirty.value=false
    follow.value=props.item.can_submit?'promise':'follow'
    proposedDate.value=''
    note.value=''
}
const request=computed(()=>'/evidencias/solicitudes/'+props.item.id)
</script>
<template>
    <WorkDialog panel :title="item.title+' · '+item.code" :dirty @close="$emit('close')">
        <template v-if="!embedded || total>1" #header>
            <div role="group" aria-label="Recorrer solicitudes" class="grid grid-cols-[1fr_auto_1fr] items-center gap-2 px-3 pb-2 min-[400px]:px-5 sm:px-7">
                <TButton variant="secondary" size="sm" class="justify-self-start max-[400px]:px-2!" :disabled="!previous" @click="move(previous)">
                    <ChevronLeft aria-hidden="true" class="max-[400px]:hidden"/>Anterior
                </TButton>
                <p class="text-sm font-medium tabular-nums whitespace-nowrap text-muted" aria-live="polite" aria-atomic="true">
                    <span class="sr-only">Solicitud </span>{{index+1}} de {{total}}
                </p>
                <TButton variant="secondary" size="sm" class="justify-self-end max-[400px]:px-2!" :disabled="!next" @click="move(next)">
                    Siguiente<ChevronRight aria-hidden="true" class="max-[400px]:hidden"/>
                </TButton>
            </div>
        </template>
        <article ref="body" :key="item.id+'-'+item.status" class="grid grid-cols-1 gap-4" @input="dirty=true">
            <RecordSummary :facts="[
                { label: 'Responsable', value: requestOwner(item) },
                { label: 'Plazo vigente', value: versionDate(item.due_on) },
                { label: 'Plazo original', value: versionDate(item.original_due_on) },
            ]">
                <template #status>
                    <h3 ref="heading" tabindex="-1">{{item.company}} · {{item.service}}</h3>
                    <TStatus role="status" :tone="item.late?'danger':item.status==='approved'?'success':item.status==='review'?'info':'warning'">{{stateNames[item.status]}}{{item.late?' · Atrasada':''}}</TStatus>
                </template>
                <Link v-if="!embedded && item.control_url" :href="item.control_url" :on-before="leaveRequest">
                    Abrir control<ArrowUpRight aria-hidden="true" :size="16"/>
                </Link>
            </RecordSummary>
            <p class="text-sm text-muted">Período del {{ documentPeriod(item.period_from, item.period_until) }}</p>
            <p v-if="item.status==='approved' && item.control_url" class="rounded-lg bg-soft p-3">
                La evidencia aprobada queda vinculada al control. Revisa si cubre todo el período.
            </p>
            <section v-if="item.versions.length">
                <h3>Última versión</h3>
                <EvidenceVersion :iso="item.iso_evidence" v-if="current" :version="current"/>
            </section>
            <details v-if="step && item.status!=='review'" open name="request-task" class="border-t border-line pt-4">
                <summary>{{ step }}</summary>
                <PostForm :action="request+'/presentar'" :submit="item.status==='open'?'Presentar evidencia':'Presentar corrección'">
                    <UploadField/>
                    <label>Válida hasta<input type="date" name="valid_until" :min="today" required></label>
                </PostForm>
            </details>
            <details v-if="step && item.status==='review' && current" open name="request-task" class="border-t border-line pt-4">
                <summary>{{ step }}</summary>
                <PostForm :action="'/evidencias/versiones/'+current.id+'/revisar'" submit="Registrar revisión">
                    <p v-if="current.valid_until<today" class="col-span-full text-danger">Esta evidencia venció. Solicita una corrección.</p>
                    <label>Decisión sobre la versión {{current.number}}
                        <select v-model="verdict" name="approved" required>
                            <option value="">Elegir decisión</option>
                            <option value="1" :disabled="current.valid_until<today">Aprobar</option>
                            <option value="0">Observar</option>
                        </select>
                    </label>
                    <label>Comentario de revisión{{verdict==='0'?' (obligatorio)':''}}
                        <textarea name="comment" maxlength="4000" :required="verdict==='0'" placeholder="Si observas la evidencia, indica qué debe corregir el responsable."/>
                    </label>
                </PostForm>
            </details>
            <p v-else-if="item.status==='review' && item.can_submit" class="text-muted">Pendiente de revisión por otra persona autorizada.</p>
            <details v-if="item.can_assign" name="request-task" class="rounded-lg border border-line p-4">
                <summary>Asignar cargo responsable</summary>
                <p class="ds-description">Los titulares del cargo en {{item.company}} recibirán acceso a esta solicitud y sus archivos. La asignación personal anterior termina aquí. Las próximas solicitudes de la serie conservan su configuración.</p>
                <PostForm class="mt-3" :action="request+'/cargo'" submit="Asignar cargo" :disabled="!positions.length" @saved="dirty=false">
                    <PositionField :positions :staffed :company-id="item.company_id" task/>
                </PostForm>
            </details>
            <details v-if="item.status!=='approved' && (item.can_submit || item.can_follow)" name="request-task" class="border-t border-line pt-4">
                <summary>{{item.can_submit?'Registrar seguimiento o solicitar una prórroga':'Registrar seguimiento'}}</summary>
                <p v-if="pendingExtension && item.can_submit" class="mb-3 text-muted">Ya hay una solicitud de prórroga sin resolver.</p>
                <PostForm :action="request+'/seguimiento'" submit="Guardar seguimiento" @saved="followed">
                    <label>Gestión<select v-model="follow" name="kind">
                        <template v-if="item.can_submit"><option value="promise">Compromiso de entrega</option><option value="extension" :disabled="pendingExtension">Solicitud de prórroga</option></template>
                        <template v-if="item.can_follow"><option value="follow">Gestión del oficial</option><option value="escalate">Escalamiento manual</option></template>
                    </select></label>
                    <label v-if="['promise','extension'].includes(follow)">Fecha propuesta<input v-model="proposedDate" type="date" name="date" required :min="nextDate"></label>
                    <label class="col-span-full">Motivo o detalle<textarea v-model="note" name="note" required maxlength="4000"/></label>
                    <p class="col-span-full text-muted">Solo una prórroga aprobada modifica el plazo. La decisión de escalar se registra sin notificar automáticamente a la jefatura.</p>
                </PostForm>
            </details>
            <details v-if="item.versions.length>1" class="border-t border-line pt-4">
                <summary>Versiones anteriores ({{item.versions.length-1}})</summary>
                <EvidenceVersion :iso="item.iso_evidence" v-for="version in item.versions.slice(1)" :key="version.id" :version/>
            </details>
            <section v-if="item.events.length">
                <h3>Seguimiento</h3>
                <div v-for="event in item.events" :key="event.id" class="mt-4 grid gap-2 border-t border-line pt-4">
                    <strong>{{eventNames[event.kind]}} · {{versionDate(event.created_at)}}</strong>
                    <p>{{event.note}} {{event.date?' · '+versionDate(event.date):''}}</p>
                    <p v-if="event.kind==='extension'" class="text-muted">{{event.approved===null?'Sin resolución':event.approved?'Aprobada':'Rechazada'}} {{event.comment}}</p>
                    <details v-if="event.can_decide && item.status!=='approved'" name="request-task">
                        <summary>Revisar solicitud de prórroga</summary>
                        <PostForm :action="'/evidencias/prorrogas/'+event.id" submit="Resolver prórroga" @saved="dirty=false">
                            <label>Decisión<select name="approved" required><option value="">Elegir decisión</option><option value="1">Aprobar</option><option value="0">Rechazar</option></select></label>
                            <label>Motivo<textarea name="comment" required maxlength="4000"/></label>
                        </PostForm>
                    </details>
                </div>
            </section>
        </article>
    </WorkDialog>
</template>
