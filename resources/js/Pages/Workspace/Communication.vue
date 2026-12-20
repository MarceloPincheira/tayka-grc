<script setup lang="ts">
import { computed, ref } from 'vue'
import { useForm, router } from '@inertiajs/vue3'
import { MessageSquare, LockKeyhole, Send, ExternalLink } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TField from '../../Design/TField.vue'
import PageTitle from './PageTitle.vue'
import { dateTime, calendarDate, type Company } from './types'
type Entry={id:number;resource:string;object_id:number;body:string;author:string;created_at:string;kind:string;slack_url:string|null;remind_on:string|null}
const props=defineProps<{company:number;companies:Company[];officer:boolean;writable:boolean;topics:Record<string,string>;chat:Entry[];notes:Entry[];settings:{chat:boolean;slack:boolean}}>()
const labels:Record<string,string>={evidence_requests:'Solicitud',controls:'Control',findings:'Hallazgo',risks:'Riesgo',actions:'Acción'}
const path='/comunicaciones/'+props.company
const channels=useForm({chat:props.settings.chat,slack:props.settings.slack})
const privateView=ref(false)
const selected=ref('')
const visible=computed(()=>(privateView.value?props.notes:props.chat).filter(m=>!selected.value||selected.value===m.resource+':'+m.object_id))
const form=useForm({kind:props.settings.chat?'chat':'slack',body:'',slack_url:'',remind_on:''})
function switchKind(value:boolean){
    privateView.value=value
    form.reset()
    form.kind=props.settings.chat?'chat':'slack'
    form.clearErrors()
}
function send(){
    const [resource,object_id]=selected.value.split(':')
    form.transform(data=>({...data,kind:privateView.value?'private':data.kind,resource,object_id}))
        .post(path,{preserveScroll:true,onSuccess:()=>switchKind(privateView.value)})
}
</script>
<template>
    <PageTitle title="Comunicaciones" description="Conversaciones, compromisos y seguimiento por registro.">
        <select v-if="companies.length" :value="company" aria-label="Empresa" class="ds-input max-w-full" @change="router.get('/comunicaciones',{company:($event.target as HTMLSelectElement).value})">
            <option v-for="c in companies" :value="c.id" :key="c.id">{{ c.name }}</option>
        </select>
    </PageTitle>
    <p v-if="!company" class="ds-panel">Registra primero una empresa en Organización.</p>
    <div v-else class="grid gap-5">
        <form v-if="officer" class="ds-panel flex flex-wrap items-center gap-5" @submit.prevent="channels.post(path+'/canales',{onSuccess:()=>{form.kind=channels.chat?'chat':'slack'}})">
            <h2 class="ds-title grow">Canales de la empresa</h2>
            <label class="flex items-center gap-2"><input type="checkbox" v-model="channels.chat" class="size-4 accent-brand"/> Chat interno</label>
            <label class="flex items-center gap-2"><input type="checkbox" v-model="channels.slack" class="size-4 accent-brand"/> Enlaces de Slack</label>
            <TButton type="submit" variant="secondary" :loading="channels.processing">Guardar canales</TButton>
        </form>
        <section class="ds-panel">
            <div class="flex flex-wrap items-center gap-3">
                <TButton :variant="!privateView?'primary':'secondary'" @click="switchKind(false)"><template #icon><MessageSquare/></template>Hilos compartidos</TButton>
                <TButton v-if="officer" :variant="privateView?'primary':'secondary'" @click="switchKind(true)"><template #icon><LockKeyhole/></template>Notas del oficial</TButton>
                <select aria-label="Registro" v-model="selected" class="ds-input min-w-0 grow">
                    <option value="">Todos los registros</option>
                    <option v-for="(name,id) in topics" :key="id" :value="id">{{ labels[String(id).split(':')[0]] }} · {{ name }}</option>
                </select>
            </div>
            <p v-if="privateView" class="mt-4 text-muted">Estas notas solo son visibles para el oficial. Se conserva el autor de cada entrada.</p>
            <p v-else-if="!settings.chat" class="mt-4 text-muted">El chat está desactivado. Puedes consultar su historial.</p>
            <form v-if="writable && selected && (privateView || settings.chat || settings.slack)" class="my-5 grid gap-4 rounded-xl bg-soft p-4" @submit.prevent="send">
                <select v-if="!privateView" class="ds-input" v-model="form.kind" aria-label="Canal">
                    <option v-if="settings.chat" value="chat">Chat interno</option>
                    <option v-if="settings.slack" value="slack">Compromiso en Slack</option>
                </select>
                <template v-if="!privateView && form.kind==='slack'">
                    <TField label="Enlace al compromiso" v-model="form.slack_url" placeholder="https://equipo.slack.com/archives/…" required/>
                    <label class="grid gap-2">Recordatorio personal<input type="date" class="ds-input" v-model="form.remind_on"/></label>
                </template>
                <label class="grid gap-2 font-medium">{{ privateView?'Nota privada':'Mensaje' }}<textarea v-model="form.body" required maxlength="6000" class="ds-input h-24 py-2"></textarea></label>
                <TButton type="submit" class="justify-self-start" :loading="form.processing"><template #icon><Send/></template>{{ privateView?'Guardar nota':'Registrar mensaje' }}</TButton>
            </form>
            <p v-else-if="!selected && writable" class="my-4 text-muted">Selecciona el registro asociado para añadir una entrada.</p>
            <p v-if="!visible.length" class="border-t border-line py-8 text-center text-muted">Sin entradas visibles.</p>
            <article v-for="item in visible" :key="item.id" class="mt-5 border-t border-line pt-5">
                <h3 class="font-bold">{{ topics[item.resource+':'+item.object_id] }}</h3>
                <p class="my-1 text-xs text-muted">{{ item.author }} · {{ dateTime(item.created_at) }}</p>
                <p class="my-3 whitespace-pre-wrap wrap-anywhere">{{ item.body }}</p>
                <a v-if="item.slack_url" class="font-semibold text-brand" :href="item.slack_url" target="_blank" rel="noreferrer noopener">Abrir compromiso en Slack <ExternalLink class="inline" :size="14"/></a>
                <span v-if="item.remind_on" class="ml-3 text-muted">Recordatorio del autor · {{ calendarDate(item.remind_on) }}</span>
            </article>
        </section>
    </div>
</template>
