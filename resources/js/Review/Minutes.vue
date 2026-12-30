<script setup lang="ts">
import { reactive, ref } from 'vue'
import TButton from '../Design/TButton.vue'
import type { Catalog, Follow } from './direction'

defineProps<{can:Record<string,boolean>;catalog:Catalog;follow:Follow;cut?:number}>()
const emit=defineEmits<{save:[op:string,data:object]}>()
const sections={participants:'Participantes',changes:'Cambios',risks:'Riesgos',objectives:'Objetivos',results:'Resultados de auditoría',performance:'Desempeño',opportunities:'Oportunidades',decisions:'Decisiones',resources:'Recursos acordados'}
const minutes=reactive<Record<string,string>>({})
const amendment=reactive<Record<number,string>>({}), evidence=reactive<Record<number,number>>({})
const origin=ref(''),agreement=reactive({text:'',action:0})
function create(){
    const [kind,id]=origin.value.split('.')
    emit('save','acuerdos',{...agreement,[kind]:Number(id)})
}
</script>
<template>
    <section class="ds-panel min-w-0 space-y-3">
        <h2 class="ds-title">Actas y compromisos</h2>
        <p class="ds-description">Los acuerdos pendientes se trasladan con la acción original y su avance.</p>
        <article v-for="a in follow.pending" :key="a.id" class="grid min-w-0 grid-cols-1 gap-2 rounded-lg bg-soft p-3">
            <strong>Acuerdo #{{a.id}} · {{a.text}}</strong>
            <p>{{a.committee?'Comité #'+a.committee:'Dirección #'+a.minute}} · {{a.owner_position_id?'Cargo #'+a.owner_position_id:'Responsable #'+a.owner_id}} · {{a.due_on}} {{a.late?'· Vencido':''}}</p>
            <a href="/acciones" class="text-brand underline">{{a.name}} · {{a.progress}} %</a>
            <form v-if="can.close" class="flex flex-wrap gap-2" @submit.prevent="emit('save','cerrar',{id:a.id,version_id:evidence[a.id]})">
                <label class="ds-label min-w-0 max-w-full">Versión de evidencia de cierre<input class="ds-input block w-full min-w-0 max-w-full" type="number" v-model.number="evidence[a.id]" required min="1"/></label>
                <TButton variant="secondary" class="self-end" type="submit" :disabled="a.progress!==100">Cerrar acuerdo</TButton>
            </form>
        </article>
        <p v-if="!follow.pending.length">Sin compromisos pendientes.</p>
        <p v-for="a in follow.closed" :key="a.id">Cerrado · {{a.text}} · Respaldo {{a.version_id??'restringido'}}</p>
        <details v-if="cut && can.minutes">
            <summary class="cursor-pointer font-semibold text-brand">Formalizar revisión del corte #{{cut}}</summary>
            <form class="mt-3 grid gap-3 sm:grid-cols-2" @submit.prevent="emit('save','actas',{cut,...minutes})">
                <label v-for="(label,key) in sections" :key="key" class="ds-label min-w-0 max-w-full grid">{{label}}<textarea class="ds-input block w-full min-w-0 max-w-full" v-model="minutes[key]" required/></label>
                <p class="ds-description">Al formalizar, las correcciones se registrarán como enmiendas.</p>
                <TButton type="submit">Confirmar y formalizar acta</TButton>
            </form>
        </details>
        <p v-else-if="can.minutes">Selecciona un corte completo para formalizar la revisión.</p>
        <details v-for="m in follow.minutes" :key="m.id">
            <summary class="cursor-pointer font-semibold text-brand">Acta #{{m.id}} · Corte #{{m.cut_id}} · {{m.created_at}}</summary>
            <p>Autor #{{m.author_id}} · Acuerdos previos {{m.details.previous||'—'}}</p>
            <p v-for="(label,key) in sections" :key="key"><strong>{{label}}</strong> · {{m.details[key]}}</p>
            <p v-for="a in m.amendments" :key="a.id">Enmienda #{{a.id}} · {{a.created_at}} · Autor #{{a.author_id}} · {{a.text}}</p>
            <form v-if="can.minutes" class="mt-3 flex flex-wrap items-end gap-2" @submit.prevent="emit('save','enmiendas',{minute:m.id,text:amendment[m.id]})">
                <label class="ds-label min-w-0 max-w-full">Texto de enmienda<input class="ds-input block w-full min-w-0 max-w-full" v-model="amendment[m.id]" required/></label>
                <TButton variant="secondary" type="submit">Registrar enmienda</TButton>
            </form>
        </details>
        <form v-if="can.agreement && (follow.minutes.length||catalog.committee.length)" @submit.prevent="create" class="grid min-w-0 grid-cols-1 gap-3">
            <label class="ds-label min-w-0 max-w-full">Acta de origen<select v-model="origin" class="ds-input block w-full min-w-0 max-w-full" required>
                <option v-for="m in follow.minutes" :key="m.id" :value="'minute.'+m.id">Dirección #{{m.id}}</option>
                <option v-for="m in catalog.committee" :key="m.id" :value="'committee.'+m.id">Comité #{{m.id}} · {{m.official_at}}</option>
            </select></label>
            <label class="ds-label min-w-0 max-w-full">Acción existente<select v-model="agreement.action" class="ds-input block w-full min-w-0 max-w-full" required><option v-for="a in catalog.actions" :key="a.id" :value="a.id">{{a.name}}</option></select></label>
            <label class="ds-label min-w-0 max-w-full">Acuerdo<input class="ds-input block w-full min-w-0 max-w-full" v-model="agreement.text" required/></label>
            <TButton type="submit">Vincular acuerdo</TButton>
        </form>
    </section>
</template>
