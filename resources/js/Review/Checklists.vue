<script setup lang="ts">
import { reactive, ref } from 'vue'
import TButton from '../Design/TButton.vue'
import type { Catalog,Checklist } from './direction'
const props=defineProps<{can:Record<string,boolean>;catalog:Catalog; list?:Checklist}>()
const emit=defineEmits<{save:[op:string,input:object];open:[id:number]}>()
const blank=()=>({question:'',criterion:'',expected:''})
const form=reactive({name:'',framework:'annex',scope_id:props.catalog.scopes[0]?.id,questions:[blank()]})
const template=ref<number>()
const response=reactive({point:0,text:'',result:'cumple',version_id:null as number|null,finding_id:null as number|null})
</script>
<template>
    <section class="ds-panel min-w-0 space-y-4">
        <h2 class="ds-title">Listas de comprobación</h2>
        <details v-if="can.template">
            <summary class="cursor-pointer font-semibold text-brand">Preparar una versión de plantilla</summary>
            <form class="mt-3 grid gap-3" @submit.prevent="emit('save','plantillas',form)">
                <p class="ds-description">Usa el mismo nombre, marco y alcance para registrar otra versión.</p>
                <label class="ds-label min-w-0 max-w-full">Nombre<input class="ds-input block w-full min-w-0 max-w-full" v-model="form.name" required/></label>
                <label class="ds-label min-w-0 max-w-full">Marco<input class="ds-input block w-full min-w-0 max-w-full" v-model="form.framework" required/></label>
                <label class="ds-label min-w-0 max-w-full">Alcance<select class="ds-input block w-full min-w-0 max-w-full" v-model="form.scope_id" required><option v-for="s in catalog.scopes" :key="s.id" :value="s.id">{{s.service}} · {{s.period_from}}</option></select></label>
                <div v-for="(q,i) in form.questions" :key="i" class="grid min-w-0 grid-cols-1 gap-2 md:grid-cols-3">
                    <label class="ds-label min-w-0 max-w-full">Pregunta {{i+1}}<input class="ds-input block w-full min-w-0 max-w-full" v-model="q.question" required/></label>
                    <label class="ds-label min-w-0 max-w-full">Criterio<input class="ds-input block w-full min-w-0 max-w-full" v-model="q.criterion" required/></label>
                    <label class="ds-label min-w-0 max-w-full">Evidencia esperada<input class="ds-input block w-full min-w-0 max-w-full" v-model="q.expected" required/></label>
                    <TButton v-if="form.questions.length>1" variant="ghost" @click="form.questions.splice(i,1)">Quitar pregunta</TButton>
                </div>
                <TButton variant="secondary" @click="form.questions.push(blank())">Añadir pregunta</TButton>
                <TButton type="submit">Guardar plantilla</TButton>
            </form>
        </details>
        <div v-if="can.checklist && catalog.templates.length" class="flex flex-wrap items-end gap-2">
            <label class="ds-label min-w-0 max-w-full">Versión de plantilla<select class="ds-input block w-full min-w-0 max-w-full" v-model="template"><option v-for="t in catalog.templates" :key="t.id" :value="t.id">{{t.name}} · {{t.framework}} · v{{t.revision}}</option></select></label>
            <TButton :disabled="!template" @click="emit('save','listas',{template})">Iniciar lista</TButton>
        </div>
        <TButton v-for="l in catalog.lists" :key="l.id" variant="secondary" @click="emit('open',l.id)">Consultar lista #{{l.id}}</TButton>
        <form v-if="list" class="grid min-w-0 grid-cols-1 gap-3" @submit.prevent="emit('save','respuestas',{...response,list:list.id})">
            <h3>{{list.name}} · v{{list.revision}}</h3>
            <label class="ds-label min-w-0 max-w-full">Punto<select class="ds-input block w-full min-w-0 max-w-full" v-model="response.point"><option v-for="(q,i) in list.questions" :key="i" :value="i">{{q.question}}</option></select></label>
            <p>{{list.questions[response.point]?.criterion}} · {{list.questions[response.point]?.expected}}</p>
            <p v-for="a in list.answers.filter(a=>a.point===response.point)">{{a.result}} · {{a.text}} · Evidencia #{{a.version_id??'—'}} · Hallazgo #{{a.finding_id??'—'}}</p>
            <template v-if="can.checklist">
            <label class="ds-label min-w-0 max-w-full">Resultado<select class="ds-input block w-full min-w-0 max-w-full" v-model="response.result"><option v-for="r in ['cumple','parcial','no cumple','no aplica']">{{r}}</option></select></label>
            <label class="ds-label min-w-0 max-w-full">Observación<input class="ds-input block w-full min-w-0 max-w-full" v-model="response.text" required/></label>
            <label class="ds-label min-w-0 max-w-full">Evidencia<select class="ds-input block w-full min-w-0 max-w-full" v-model="response.version_id"><option :value="null">Sin evidencia</option><option v-for="v in catalog.versions" :value="v.id">{{v.title}} · v{{v.number}}</option></select></label>
            <label class="ds-label min-w-0 max-w-full">Hallazgo<select class="ds-input block w-full min-w-0 max-w-full" v-model="response.finding_id"><option :value="null">Sin hallazgo</option><option v-for="v in catalog.findings" :value="v.id">{{v.name}}</option></select></label>
            <TButton type="submit">Registrar respuesta</TButton>
            </template>
        </form>
    </section>
</template>
