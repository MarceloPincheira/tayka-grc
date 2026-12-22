<script setup lang="ts">
import { reactive } from 'vue'
import TButton from '../Design/TButton.vue'
import type { Suggestion } from './review'
defineProps<{ suggestions:Suggestion[] }>()
const emit=defineEmits<{decide:[decision:{id:number;accept:boolean;text:string}]}>()
const drafts=reactive<Record<number,string>>({})
</script>
<template>
    <section class="ds-panel space-y-3">
        <h2 class="ds-title">Propuestas del asistente</h2>
        <p class="ds-description">Revisa las fuentes antes de decidir. Aceptar una propuesta conserva tu conclusión sin cambiar la versión ni emitir informes.</p>
        <a class="font-semibold text-brand underline" href="/asistencia-local">Autorizar fragmentos para el cotejo</a>
        <article v-for="item in suggestions" :key="item.id" class="space-y-2 border-t border-slate-200 py-3">
            <p>{{item.text}}</p>
            <blockquote v-for="(s,i) in item.sources" :key="i" class="rounded-lg bg-soft p-3">{{s.type}} #{{s.id}} · {{s.fragment}}</blockquote>
            <p v-if="item.unsupported">Faltan fuentes verificables. Solicita otra propuesta con respaldo.</p>
            <p v-if="item.accepted!=null">{{item.accepted?'Aceptada':'Descartada'}} · {{item.decision}}</p>
            <template v-else>
                <label class="ds-label min-w-0 max-w-full grid gap-1">Conclusión revisada<textarea class="ds-input block w-full min-w-0 max-w-full" :value="drafts[item.id]??item.text" @input="drafts[item.id]=($event.target as HTMLTextAreaElement).value"/></label>
                <div class="flex flex-wrap gap-2">
                    <TButton :disabled="item.unsupported" @click="emit('decide',{id:item.id,accept:true,text:drafts[item.id]??item.text})">Aceptar conclusión</TButton>
                    <TButton variant="secondary" @click="emit('decide',{id:item.id,accept:false,text:drafts[item.id]??item.text})">Descartar</TButton>
                </div>
            </template>
        </article>
    </section>
</template>
