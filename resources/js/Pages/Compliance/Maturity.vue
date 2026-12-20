<script setup lang="ts">
import {onBeforeUnmount,onMounted,ref,watch} from 'vue'
import {Chart,RadarController,RadialLinearScale,PointElement,LineElement,Filler,Tooltip,Legend} from 'chart.js'
import {colors} from '../../Design/tokens'
import type {Controls} from './types'
const props=defineProps<{maturity:Controls['maturity']}>()
defineEmits<{open:[decisionId:number]}>()
Chart.register(RadarController,RadialLinearScale,PointElement,LineElement,Filler,Tooltip,Legend)
const canvas=ref<HTMLCanvasElement>()
let chart:Chart<'radar'>|undefined
function draw(){
    chart?.destroy()
    if(!canvas.value) return
    const data=props.maturity.radar
    chart=new Chart(canvas.value,{
        type:'radar',
        data:{labels:data.map((_,i)=>String(i+1)),datasets:[
            {label:'Actual',data:data.map(item=>item.current),borderColor:colors.brand,backgroundColor:colors.brand+'20',pointRadius:4,fill:true},
            {label:'Objetivo',data:data.map(item=>item.target),borderColor:colors.info,pointStyle:'rectRot',borderDash:[6,4],pointRadius:5,fill:false}
        ]},
        options:{responsive:true,maintainAspectRatio:false,animation:false,scales:{r:{min:0,max:5,ticks:{stepSize:1}}},
            plugins:{tooltip:{callbacks:{title:items=>data[items[0].dataIndex].label}}}}
    })
}
onMounted(draw)
watch(()=>props.maturity,draw,{flush:'post'})
onBeforeUnmount(()=>chart?.destroy())
</script>
<template>
    <section>
        <h2>Madurez por control</h2>
        <p class="ds-description">{{maturity.average===null?'Sin promedio':'Promedio '+maturity.average+' de 5'}} · {{maturity.unrated}} sin evaluar y fuera del promedio</p>
        <div v-if="maturity.radar.length" class="mt-5 grid items-center gap-6 xl:grid-cols-[2fr_3fr]">
            <div class="relative h-80 min-w-0">
                <canvas ref="canvas" role="img" aria-label="Radar de nivel actual y objetivo. Consulta los valores en la tabla."></canvas>
            </div>
            <div class="matrix-scroll" tabindex="0" role="region" aria-label="Niveles de madurez por control">
                <table class="record-table">
                    <thead><tr><th>Control y alcance</th><th>Actual</th><th>Objetivo</th><th>Brecha</th><th>Justificación y evidencia</th></tr></thead>
                    <tbody><tr v-for="(point,i) in maturity.radar" :key="point.decision_id">
                        <td>
                            <button type="button" class="text-left font-semibold text-brand hover:underline" aria-haspopup="dialog" @click="$emit('open',point.decision_id)">
                                {{i+1}}. {{point.label}}
                            </button>
                        </td><td data-label="Actual">{{point.current}}</td><td data-label="Objetivo">{{point.target}}</td><td data-label="Brecha">{{point.gap}}</td>
                        <td data-label="Justificación y evidencia">{{point.reason}} <a v-if="point.version_id" :href="'/evidencias/versiones/'+point.version_id">Evidencia #{{point.version_id}}</a></td>
                    </tr></tbody>
                </table>
            </div>
        </div>
        <p v-else class="empty mt-5">Registra una evaluación con ambos niveles y una evidencia aprobada para comparar la madurez.</p>
        <details v-if="maturity.unrated_controls.length" class="mt-4">
            <summary>Controles sin evaluar</summary>
            <ul class="grid gap-2"><li v-for="(item,i) in maturity.unrated_controls" :key="i">{{item}}</li></ul>
        </details>
    </section>
</template>
