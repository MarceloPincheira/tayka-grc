<script setup lang="ts">
import { computed } from 'vue'
import { actionProgressNote, scopeSignature, thresholdStatus, type Snapshot } from './direction'
import { evolution } from './review'
const props=defineProps<{snapshot:Snapshot;previous?:Snapshot}>()
const compatible=computed(()=>!!props.previous&&!props.previous.partial&&!props.snapshot.partial&&scopeSignature(props.previous)===scopeSignature(props.snapshot))
function change(left:number|null|undefined,right:number|null,unit:string,comparable=true){
    const delta=evolution(left??null,right,'igual',compatible.value&&comparable?'igual':'distinto')
    return delta==null?'Sin variación calculable':(delta>0?'+':'')+delta+' '+unit
}
function priorControl(id:number,service:string){
    return props.previous?.controls.find(c=>c.control_id===id&&c.service===service)
}
function priorRisk(id:number){return props.previous?.risks.find(r=>r.id===id)}
</script>
<template>
    <section class="ds-panel min-w-0 space-y-3">
        <h2 class="ds-title">{{snapshot.id?'Corte #'+snapshot.id:'Diagnóstico actual'}}</h2>
        <p>{{snapshot.company_name}} · {{snapshot.country}} · {{snapshot.date}} · {{snapshot.framework||'Todos los marcos'}}</p>
        <p class="ds-description">Preparado por #{{snapshot.author_id}} · {{snapshot.captured_at}}. {{snapshot.rule}}</p>
        <p class="ds-description">{{ actionProgressNote(snapshot) }}</p>
        <p v-if="snapshot.partial" class="rounded-lg bg-soft p-3">Vista parcial. Hay registros fuera de tu acceso. Este resultado no acredita la preparación completa.</p>
        <p v-if="previous">Comparación con corte #{{previous.id}} · {{previous.date}}. {{compatible?'Mismo alcance y regla.':'Cambió el alcance, la regla o el acceso. Se muestran los valores por separado.'}}</p>
        <div v-if="snapshot.metrics" class="grid min-w-0 grid-cols-1 gap-3 md:grid-cols-2">
            <article v-for="m in snapshot.metrics" :key="m.key" class="rounded-lg bg-soft p-4">
                <h3 class="font-semibold">{{m.label}}</h3>
                <p class="my-1 text-xl font-bold">{{m.value??'Sin valor'}} {{m.unit}}</p>
                <p v-if="previous">{{change(previous.metrics?.find(v=>v.key===m.key)?.value,m.value,m.unit==='%'?'puntos':m.unit)}}</p>
                <p v-if="m.goal!=null">Objetivo {{m.goal}} · {{m.met==null?'Sin medición':m.met?'Cumplido':'Pendiente'}}</p>
                <p v-if="m.threshold!=null">Umbral {{m.threshold}} · {{thresholdStatus(m)}}</p>
                <p class="ds-description">{{m.formula}}</p>
            </article>
        </div>
        <p v-if="!snapshot.controls.length">Sin requisitos aplicables visibles. Revisa el alcance y la fecha.</p>
        <article v-for="c in snapshot.controls" :key="c.id" class="min-w-0 space-y-1 border-t border-slate-200 pt-3">
            <a class="font-semibold text-brand underline" :href="'/controles?scope_id='+c.scope_id+'&control_id='+c.control_id+'&date='+snapshot.date">{{c.code}} · {{c.name}}</a>
            <p>{{c.framework}} {{c.edition}} · {{c.service}} · {{c.owner}} · {{c.verified?'Verificado':c.implemented?'Implementado':'Pendiente'}}</p>
            <p>Cobertura {{c.implemented_count}}/{{c.company_count}} · {{c.coverage}} %</p>
            <p v-if="previous">Anterior {{priorControl(c.control_id,c.service)?.coverage??'—'}} % · {{change(priorControl(c.control_id,c.service)?.coverage,c.coverage,'puntos porcentuales')}}</p>
            <ul class="list-inside list-disc"><li v-for="g in c.gaps" :key="g">{{g}}</li></ul>
            <a v-for="test in c.tests" :key="'test'+test.id" class="block text-brand underline" :href="'/controles?scope_id='+c.scope_id+'&control_id='+c.control_id">Prueba #{{test.id}} · Medida #{{test.measure_id}} · {{test.performed_on}}</a>
            <a v-for="v in c.files" :key="v.id" class="block text-brand underline" :href="'/evidencias/versiones/'+v.id">{{v.title}} · v{{v.number}} · Vence {{v.valid_until}}</a>
        </article>
        <h3 class="font-bold">Riesgos y acciones</h3>
        <p v-if="!snapshot.risks.length&&!snapshot.actions.length">Sin riesgos ni acciones abiertos en esta selección.</p>
        <p v-for="r in snapshot.risks" :key="'r'+r.id">
            <a class="text-brand underline" href="/riesgos">{{r.name}}</a> · {{r.score??'Sin puntaje'}} · {{r.method}} · Escala {{r.scale??'—'}}
            <span v-if="previous"> · Anterior {{priorRisk(r.id)?.score??'—'}} en escala {{priorRisk(r.id)?.scale??'—'}} · {{r.scale!==priorRisk(r.id)?.scale||r.method!==priorRisk(r.id)?.method||r.kind!==priorRisk(r.id)?.kind?'Métodos o escalas incompatibles':change(priorRisk(r.id)?.score,r.score,'puntos')}}</span>
        </p>
        <p v-for="a in snapshot.actions" :key="'a'+a.id"><a class="text-brand underline" href="/acciones">{{a.name}}</a> · {{a.progress}} % · {{a.due_on}} <span v-if="previous">· Antes {{previous.actions.find(old=>old.id===a.id)?.progress??'—'}} %</span></p>
    </section>
</template>
