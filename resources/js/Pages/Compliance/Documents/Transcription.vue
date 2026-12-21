<script setup lang="ts">
import { computed, onScopeDispose, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { Download, FileText } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import MarkdownPreview from '../Editor/MarkdownPreview.vue'
import WorkDialog from '../Shared/WorkDialog.vue'
import MarkdownDownloads from './MarkdownDownloads.vue'

type Revision = { revision:number; author:string; date:string; automatic:boolean }
type RecordSet = {
    current: (Revision & { markdown:string; notice:string }) | null
    history: Revision[]
    can_manage: boolean
    logo_available?: boolean
}
const props=defineProps<{id:number; transcribed:boolean; readOnly?:boolean}>()
const url='/evidencias/versiones/'+props.id+'/transcripciones'
const controller = new AbortController()
onScopeDispose(()=>controller.abort())
const result=ref<RecordSet>()
const current=computed(()=>result.value?.current)
const available=computed(()=>props.transcribed || !!current.value)
const pending=ref(false)
const error=ref('')
const opened=ref(false)
const editing=ref(false)
const text=ref('')

function close(){
    opened.value=false
    editing.value=false
    error.value=''
    text.value=''
}

async function load(action:'read'|'generate'|'correct', revision?:number) {
    if(pending.value) return
    const correction=action==='correct'
    const suffix=correction?'/correcciones':revision?'/'+revision:''
    const token=document.cookie.split('; ').find(c=>c.startsWith('XSRF-TOKEN='))?.slice('XSRF-TOKEN='.length)
    pending.value=true
    error.value=''
    try{
        const response=await fetch(url+suffix,{
            signal:controller.signal, cache:'no-store', redirect:'error',
            headers:{Accept:'application/json','Content-Type':'application/json','X-XSRF-TOKEN':decodeURIComponent(token??'')},
            method:action==='read'?'GET':'POST',
            body:correction?JSON.stringify({base_revision:current.value?.revision,markdown:text.value}):undefined,
        })
        if(!response.ok){
            if(response.status===422){
                const data=await response.json()
                error.value=data.errors?.file?.[0]??data.errors?.markdown?.[0]??'Revisa el texto y vuelve a intentarlo.'
            }else if(response.status===409){
                error.value='No se pudo verificar el original o hay una revisión más reciente. Actualiza la ficha antes de continuar.'
            }else if(response.status===429){
                error.value='Espera un minuto para volver a intentarlo.'
            }else{
                close()
                result.value=undefined
                error.value='No se pudo abrir la transcripción. Comprueba tu acceso a esta versión.'
            }
            return
        }
        const data:RecordSet=await response.json()
        if(!data.current){
            error.value='No hay transcripción disponible.'
            return
        }
        result.value=data
        if(action==='generate') router.reload({only:['versions','readings']})
        opened.value=true
        editing.value=false
        text.value=''
    }catch{
        error.value='No se completó la consulta. Revisa tu conexión y vuelve a intentarlo.'
    }finally{
        pending.value=false
    }
}
</script>

<template>
    <div class="grid justify-items-start gap-2">
        <TButton variant="secondary" size="sm" :loading="pending && !opened" aria-haspopup="dialog"
            @click="load(available?'read':'generate')">
            <template #icon><FileText/></template>{{available?'Ver transcripción':'Generar transcripción'}}
        </TButton>
        <p v-if="!available" class="text-xs text-muted">Crea una copia Markdown para cotejar con el original. No afecta su vigencia ni su aprobación.</p>
        <p v-if="!opened && error" class="text-danger" role="alert">{{error}}</p>
    </div>
    <WorkDialog v-if="opened && current && result" title="Transcripción Markdown" :dirty="editing && text!==current.markdown" panel @close="close">
        <div class="grid min-w-0 grid-cols-1 gap-4">
            <div class="flex flex-wrap items-center gap-3">
                <a class="inline-flex items-center gap-1.5 font-semibold text-brand hover:underline" :href="'/evidencias/versiones/'+id">
                    <Download :size="16" aria-hidden="true"/>Descargar original
                </a>
                <p v-if="editing" class="text-sm text-muted">Guarda o cancela la corrección para descargar el Markdown.</p>
                <MarkdownDownloads v-else-if="!pending" :url="url+'/'+current.revision+'/descarga'" :logo="result.logo_available" transcription/>
            </div>
            <div class="rounded-lg bg-soft p-4">
                <p class="font-semibold">{{current.automatic?'Extracción automática':'Corrección manual'}} · Revisión {{current.revision}}</p>
                <p class="mt-1 text-xs text-muted">{{current.author}} · {{current.date.slice(0,10)}}</p>
                <p class="mt-2 text-sm">{{current.notice}}</p>
                <p class="mt-1 text-xs text-muted">Esta copia de consulta no sustituye el original.</p>
            </div>
            <form v-if="editing" class="grid gap-3" @submit.prevent="load('correct')">
                <label>Texto de la transcripción
                    <textarea v-model="text" class="min-h-64 font-mono" rows="14" required :disabled="pending"/>
                </label>
                <div class="flex flex-wrap gap-2">
                    <TButton type="submit" :loading="pending" :disabled="!text.trim()||text===current.markdown">Guardar corrección</TButton>
                    <TButton variant="ghost" :disabled="pending" @click="editing=false; text=''">Cancelar</TButton>
                </div>
            </form>
            <div v-else class="flex flex-wrap items-end gap-3">
                <label v-if="result.history.length>1" class="grow">Historial de transcripción
                    <select :value="current.revision" :disabled="pending" @change="load('read',Number(($event.target as HTMLSelectElement).value))">
                        <option v-for="item in result.history" :key="item.revision" :value="item.revision">
                            Revisión {{item.revision}} · {{item.date.slice(0,10)}}
                        </option>
                    </select>
                </label>
                <TButton v-if="!readOnly && result.can_manage && current.revision===result.history[0]?.revision"
                    variant="secondary" :disabled="pending" @click="text=current.markdown; editing=true">Corregir texto</TButton>
            </div>
            <p v-if="error" role="alert" class="text-danger">{{error}}</p>
            <p v-if="pending" role="status">Consultando revisión…</p>
            <article v-else class="min-w-0 border-t border-line pt-4">
                <h3 v-if="editing" class="mb-3">Vista previa</h3>
                <MarkdownPreview :source="editing?text:current.markdown"/>
            </article>
        </div>
    </WorkDialog>
</template>
