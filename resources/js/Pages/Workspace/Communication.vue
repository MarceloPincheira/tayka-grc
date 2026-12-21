<script setup lang="ts">
import { computed, ref, nextTick, onMounted } from 'vue'
import { useForm, router, usePage } from '@inertiajs/vue3'
import { MessageSquare, LockKeyhole, Send, ExternalLink, Settings2, Search, Plus } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TField from '../../Design/TField.vue'
import PageTitle from './Shared/PageTitle.vue'
import { dateTime, calendarDate, searchText, type Company } from './types'
type Entry={id:number;resource:string;object_id:number;body:string;author:string;created_at:string;kind:string;slack_url:string|null;remind_on:string|null}
const props=defineProps<{company:number;companies:Company[];officer:boolean;writable:boolean;topics:Record<string,string>;chat:Entry[];notes:Entry[];settings:{chat:boolean;slack:boolean}}>()
const labels:Record<string,string>={evidence_requests:'Solicitud',controls:'Control',findings:'Hallazgo',risks:'Riesgo',actions:'Acción'}
const path='/comunicaciones/'+props.company
const channels=useForm({chat:props.settings.chat,slack:props.settings.slack})
const tabs = [
    {key: 'chat', name: 'Hilos compartidos', icon: MessageSquare},
    ...(props.officer ? [
        {key: 'private', name: 'Notas del oficial', icon: LockKeyhole},
        {key: 'channels', name: 'Canales de la empresa', icon: Settings2},
    ] : []),
]
const tab = ref('chat')
const privateView = computed(() => tab.value === 'private')
const selected = ref('')
const query = ref('')
const composing = ref(false)
const message = ref<HTMLTextAreaElement>()
const entries = computed(() => privateView.value ? props.notes : props.chat)
const keyOf = (entry: Entry) => entry.resource + ':' + entry.object_id
const topicName = (key: string) => labels[key.split(':')[0]] + ' · ' + props.topics[key]
const visible = computed(() => entries.value.filter(m => !selected.value || selected.value === keyOf(m)))
const topicsList = computed(() => {
    const counts = new Map<string, number>()
    for (const entry of entries.value) counts.set(keyOf(entry), (counts.get(keyOf(entry)) ?? 0) + 1)
    const term = searchText(query.value)
    return [...new Set([...counts.keys(), ...Object.keys(props.topics)])]
        .map(key => ({key, name: topicName(key), count: counts.get(key) ?? 0}))
        .filter(item => searchText(item.name).includes(term))
})
const canWrite = computed(() => props.writable && (privateView.value || props.settings.chat || props.settings.slack))
const form = useForm({ kind:props.settings.chat?'chat':'slack', body:'', slack_url:'', remind_on:'' })
const drafts = new Map<string, ReturnType<typeof form.data>>()
const draftKey = () => tab.value + '/' + selected.value
const reminder = new URL(usePage().url, window.location.origin).searchParams.get('entry')
const target = props.chat.find(entry => String(entry.id) === reminder && entry.kind === 'slack')
const unavailable = computed(() => !privateView.value && (form.kind === 'slack' ? !props.settings.slack : !props.settings.chat))

onMounted(() => {
    if (!target) return
    choose(keyOf(target))
    nextTick(() => {
        const entry = document.getElementById('mensaje-' + target.id)
        entry?.focus()
        entry?.scrollIntoView({ block: 'center' })
    })
})

function choose(key: string, next = tab.value) {
    if (form.processing || (selected.value === key && next === tab.value)) return
    if (composing.value) {
        if (form.body || form.slack_url || form.remind_on) drafts.set(draftKey(), form.data())
        else drafts.delete(draftKey())
    }
    if (tab.value !== next) query.value = ''
    selected.value = key
    tab.value = next
    form.resetAndClearErrors()
    const draft = drafts.get(draftKey())
    if (draft) Object.assign(form, draft)
    composing.value = Boolean(draft)
    if (!draft) form.kind = props.settings.chat ? 'chat' : 'slack'
}
async function compose() {
    form.kind = props.settings.chat ? 'chat' : 'slack'
    composing.value = true
    await nextTick()
    message.value?.focus()
}
function discard() {
    drafts.delete(draftKey())
    form.resetAndClearErrors()
    composing.value = false
}
function send(){
    if (form.processing || unavailable.value || !canWrite.value) return
    const [resource,object_id]=selected.value.split(':')
    form.transform(data=>({...data,kind:privateView.value?'private':data.kind,resource,object_id}))
        .post(path,{preserveScroll:true,onSuccess:discard})
}
</script>
<template>
    <PageTitle title="Comunicaciones" description="Consulta el historial de cada registro y añade mensajes de seguimiento.">
        <label v-if="companies.length" class="grid w-full min-w-0 gap-1.5 font-medium sm:w-72">Empresa
            <select :value="company" class="ds-input w-full min-w-0 font-normal" :disabled="form.processing || channels.processing"
                @change="router.get('/comunicaciones',{company:($event.target as HTMLSelectElement).value})">
                <option v-for="c in companies" :value="c.id" :key="c.id">{{ c.name }}</option>
            </select>
        </label>
    </PageTitle>
    <p v-if="!company" class="ds-panel">Registra primero una empresa en Organización.</p>
    <template v-else>
        <p v-if="reminder && !target" role="status" class="mb-3 rounded-lg bg-warning-soft p-3 text-warning">El mensaje del aviso ya no está disponible.</p>
        <nav v-if="officer" aria-label="Comunicaciones de la empresa" class="mb-5 flex flex-wrap gap-x-5 border-b border-line">
            <button v-for="item in tabs" :key="item.key" :aria-pressed="tab===item.key" :disabled="form.processing || channels.processing"
                class="flex items-center gap-2 border-b-2 border-transparent py-3 font-semibold text-muted hover:text-ink aria-pressed:border-brand aria-pressed:text-brand"
                @click="choose(selected,item.key)">
                <component :is="item.icon" :size="16" aria-hidden="true"/>{{ item.name }}
            </button>
        </nav>
        <form v-if="officer && tab==='channels'" class="ds-panel grid max-w-3xl gap-5"
            @submit.prevent="channels.post(path+'/canales')">
            <div>
                <h2 class="ds-title">Canales de la empresa</h2>
                <p class="ds-description">Si desactivas un canal, los mensajes anteriores seguirán disponibles para consulta.</p>
            </div>
            <label class="flex items-center gap-2"><input type="checkbox" v-model="channels.chat" class="size-4 accent-brand"/> Chat interno</label>
            <label class="flex items-center gap-2"><input type="checkbox" v-model="channels.slack" class="size-4 accent-brand"/> Enlaces de Slack</label>
            <TButton type="submit" class="justify-self-start" :loading="channels.processing" :disabled="channels.chat===settings.chat && channels.slack===settings.slack">Guardar canales</TButton>
        </form>
        <div v-else class="grid min-w-0 grid-cols-1 items-start gap-5 xl:grid-cols-[minmax(18rem,30%)_minmax(0,1fr)]">
            <section class="ds-panel grid gap-3 xl:sticky xl:top-4 xl:p-4">
                <h2 class="ds-title">Registros</h2>
                <label class="relative">
                    <span class="sr-only">Buscar registro</span>
                    <Search class="absolute top-3.5 left-3 text-muted" :size="16" aria-hidden="true"/>
                    <input v-model="query" type="search" class="ds-input w-full pl-9" placeholder="Buscar registro"/>
                </label>
                <div class="max-h-44 overflow-y-auto xl:max-h-[55vh]">
                    <button type="button" :aria-pressed="!selected" @click="choose('')" :disabled="form.processing"
                        class="flex w-full justify-between rounded-lg px-3 py-3 text-left font-semibold hover:bg-soft focus-visible:-outline-offset-2 aria-pressed:bg-teal-50 aria-pressed:text-brand">
                        Todos los registros <span>{{ entries.length }}</span>
                    </button>
                    <button v-for="item in topicsList" :key="item.key" type="button" :aria-pressed="selected===item.key" @click="choose(item.key)" :disabled="form.processing"
                        class="flex w-full items-center justify-between gap-2 rounded-lg px-3 py-3 text-left wrap-anywhere hover:bg-soft focus-visible:-outline-offset-2 aria-pressed:bg-teal-50 aria-pressed:font-semibold aria-pressed:text-brand">
                        {{ item.name }} <span v-if="item.count" class="shrink-0 text-xs tabular-nums text-muted">{{ item.count }}</span>
                    </button>
                    <p v-if="!topicsList.length" class="mt-3 px-3 text-muted">{{ query ? 'Sin coincidencias.' : 'No hay registros disponibles para esta empresa.' }}</p>
                </div>
            </section>
            <section class="ds-panel wrap-anywhere">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="ds-title">{{ selected ? topicName(selected) : privateView?'Notas del oficial':'Mensajes recientes' }}</h2>
                    <TButton v-if="selected && canWrite && !composing" size="sm" @click="compose"><template #icon><Plus/></template>{{ privateView?'Nueva nota':'Nuevo mensaje' }}</TButton>
                </div>
                <div v-if="selected" class="mt-2 flex flex-wrap items-center gap-3 text-sm text-muted">
                    <button class="font-semibold text-brand hover:underline" :disabled="form.processing" @click="choose('')">Volver a todos los registros</button>
                    <span>{{ privateView ? 'Notas privadas' : 'Hilo del registro' }}</span>
                </div>
                <p v-if="privateView" class="ds-description">Solo el oficial puede ver estas notas. Se conserva el autor de cada entrada.</p>
                <p v-else-if="!settings.chat && !settings.slack" class="ds-description">Los canales están desactivados. Puedes consultar el historial.
                    <button v-if="officer" class="font-semibold text-brand" @click="choose(selected,'channels')">Configurar canales</button>
                </p>
                <p v-if="!selected && canWrite && Object.keys(topics).length" class="ds-description">Elige un registro para {{ privateView?'añadir una nota privada':'escribir en su hilo' }}.</p>
                <p v-if="composing && unavailable" role="status" class="mt-3 rounded-lg bg-warning-soft p-3 text-warning">
                    El canal del borrador está desactivado. Actívalo de nuevo o cancela el borrador para escribir otro mensaje.
                    <button v-if="!canWrite" type="button" class="font-semibold underline" @click="discard">Cancelar borrador</button>
                </p>
                <form v-if="canWrite && selected && composing" class="my-5 grid gap-4 rounded-xl bg-soft p-4" @submit.prevent="send">
                    <label v-if="!privateView" class="grid gap-2 font-medium">Canal
                        <select class="ds-input font-normal" v-model="form.kind" :disabled="unavailable" @change="form.clearErrors()">
                            <option v-if="unavailable" :value="form.kind">{{ form.kind==='chat' ? 'Chat interno' : 'Compromiso en Slack' }} · Desactivado</option>
                            <option v-if="settings.chat" value="chat">Chat interno</option>
                            <option v-if="settings.slack" value="slack">Compromiso en Slack</option>
                        </select>
                    </label>
                    <template v-if="!privateView && form.kind==='slack'">
                        <TField label="Enlace al compromiso" :error="form.errors.slack_url" v-model="form.slack_url" placeholder="https://equipo.slack.com/archives/…" required/>
                        <label class="grid gap-2">Recordatorio personal<input type="date" class="ds-input" :min="new Date().toISOString().slice(0,10)" v-model="form.remind_on"/></label>
                    </template>
                    <label class="grid gap-2 font-medium">{{ privateView?'Nota privada':'Mensaje' }}<textarea ref="message" v-model="form.body" required maxlength="6000" class="ds-input h-24 py-2"></textarea></label>
                    <p v-if="form.errors.body" role="alert" class="text-danger">{{ form.errors.body }}</p>
                    <div class="flex flex-wrap gap-2">
                        <TButton type="submit" :loading="form.processing" :disabled="unavailable || !form.body.trim()"><template #icon><Send/></template>{{ privateView?'Guardar nota':'Registrar mensaje' }}</TButton>
                        <TButton variant="ghost" :disabled="form.processing" @click="discard">Cancelar</TButton>
                    </div>
                </form>
                <p v-if="!visible.length && !composing" class="mt-5 border-t border-line py-8 text-center text-muted">{{ privateView?'Todavía no hay notas.':'Todavía no hay mensajes.' }}</p>
                <article v-for="item in visible" :key="item.id" :id="'mensaje-' + item.id" tabindex="-1"
                    :class="item.id===target?.id ? 'rounded-lg border border-brand bg-teal-50 px-4' : 'border-t border-line'"
                    class="mt-4 pt-4">
                    <p v-if="item.id===target?.id" class="mb-2 text-xs font-semibold text-brand">Compromiso del aviso</p>
                    <h3 v-if="!selected" class="font-bold">
                        <button class="text-left text-brand hover:underline" @click="choose(keyOf(item))">{{ topicName(keyOf(item)) }}</button>
                    </h3>
                    <p class="my-1 text-xs text-muted">{{ item.author }} · {{ dateTime(item.created_at) }}</p>
                    <p class="my-3 whitespace-pre-wrap wrap-anywhere">{{ item.body }}</p>
                    <a v-if="item.slack_url" class="font-semibold text-brand" :href="item.slack_url" target="_blank" rel="noreferrer noopener">Abrir compromiso en Slack <ExternalLink class="inline" :size="14"/></a>
                    <span v-if="item.remind_on" class="ml-3 text-muted">Recordatorio del autor · {{ calendarDate(item.remind_on) }}</span>
                </article>
            </section>
        </div>
    </template>
</template>
