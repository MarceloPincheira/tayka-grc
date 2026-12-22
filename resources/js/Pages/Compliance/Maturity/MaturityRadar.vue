<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Chart, RadarController, RadialLinearScale, PointElement, LineElement, Filler, Tooltip, Legend } from 'chart.js'
import { currentColors } from '../../../Design/tokens'
import { useAppearance } from '../../../useAppearance'

const props = defineProps<{ points: { current: number; projected: number | null; target: number; label: string }[] }>()
Chart.register(RadarController, RadialLinearScale, PointElement, LineElement, Filler, Tooltip, Legend)
const canvas = ref<HTMLCanvasElement>()
const { mode } = useAppearance()
let chart: Chart<'radar'> | undefined
function draw() {
    chart?.destroy()
    if (!canvas.value) return
    const data = props.points
    const colors = currentColors()
    chart = new Chart(canvas.value, {
        type: 'radar',
        data: {
            labels: data.map((_, i) => String(i + 1)),
            datasets: [
                { label: 'Actual', data: data.map(item => item.current), borderColor: colors.brand,
                    backgroundColor: colors.brand + '20', pointRadius: 3, fill: true },
                ...data.some(item => item.projected !== null) ? [{
                    label: 'Proyectado', data: data.map(item => item.projected ?? Number.NaN),
                    borderColor: colors.warning, pointStyle: 'triangle' as const, pointRadius: 5,
                    borderDash: [2, 4], fill: false, spanGaps: false,
                }] : [],
                { label: 'Objetivo', data: data.map(item => item.target), borderColor: colors.info,
                    pointStyle: 'rectRot', borderDash: [6, 4], pointRadius: 5, fill: false },
            ],
        },
        options: {
            responsive: true, maintainAspectRatio: false, animation: false,
            scales: {
                r: {
                    min: 0, max: 5,
                    ticks: { stepSize: 1, color: colors.muted, backdropColor: colors.white },
                    pointLabels: { color: colors.muted },
                    angleLines: { color: colors.line },
                    grid: { color: colors.line },
                },
            },
            plugins: {
                legend: { labels: { usePointStyle: true, boxHeight: 7, color: colors.ink } },
                tooltip: {
                    backgroundColor: colors.inverse,
                    titleColor: colors['on-inverse'],
                    bodyColor: colors['on-inverse'],
                    callbacks: { title: items => data[items[0].dataIndex].label },
                },
            },
        },
    })
}
onMounted(draw)
watch([() => props.points, mode], draw, { flush: 'post' })
onBeforeUnmount(() => chart?.destroy())
</script>

<template>
    <div class="relative h-64 min-w-0">
        <canvas ref="canvas" class="max-w-full" role="img" aria-label="Radar de nivel actual, proyectado y objetivo. Los números corresponden a la tabla de controles." />
    </div>
</template>
