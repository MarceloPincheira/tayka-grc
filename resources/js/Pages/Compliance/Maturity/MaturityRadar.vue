<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, useId, watch } from 'vue'
import { Chart, RadarController, RadialLinearScale, PointElement, LineElement, Filler, Legend, type ChartArea } from 'chart.js'
import { currentColors } from '../../../Design/tokens'
import { accessibility } from '../../../Design/accessibility'
import { useAppearance } from '../../../useAppearance'

type RadarPoint = {
    code: string
    label: string
    current: number
    projected: number | null
    target: number
    gap: number
    count: number
    projections: number
}
const props = defineProps<{ points: RadarPoint[] }>()
Chart.register(RadarController, RadialLinearScale, PointElement, LineElement, Filler, Legend)
const canvas = ref<HTMLCanvasElement>()
const { mode } = useAppearance()
let chart: Chart<'radar'> | undefined
const labels = ref<ChartArea[]>([])
const active = ref<{ index: number; x: number; y: number } | null>(null)
const point = computed(() => active.value && props.points[active.value.index])
const tooltipId = useId()
const dataId = useId()
const formatter = new Intl.NumberFormat('es-CL', { maximumFractionDigits: 2 })
const format = (value: number | null) => value === null ? '—' : formatter.format(value)

function showLabel(index: number) {
    const label = labels.value[index]
    if (label) active.value = { index, x: (label.left + label.right) / 2, y: (label.top + label.bottom) / 2 }
}

function showPoint(event: MouseEvent) {
    if (!chart) return
    const [hit] = chart.getElementsAtEventForMode(event, 'nearest', { intersect: true }, false)
    if (!hit) return
    const marker = chart.getDatasetMeta(hit.datasetIndex).data[hit.index]
    active.value = { index: hit.index, x: marker.x, y: marker.y }
}

function hoverLabel(event: PointerEvent, index: number) {
    if (event.pointerType === 'mouse') showLabel(index)
}

function leave(event: PointerEvent) {
    if (event.pointerType === 'mouse') active.value = null
}
function draw() {
    chart?.destroy()
    active.value = null
    if (!canvas.value) return
    const data = props.points
    const colors = currentColors()
    chart = new Chart(canvas.value, {
        type: 'radar',
        plugins: [{
            id: 'radar-labels',
            afterDraw(instance) {
                const radial = instance.scales.r as RadialLinearScale
                labels.value = data.map((_, index) => radial.getPointLabelPosition(index))
            },
            resize() {
                active.value = null
            },
        }],
        data: {
            labels: data.map(item => item.code),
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
            elements: { point: { hitRadius: 9 } },
            scales: {
                r: {
                    min: 0, max: 5,
                    ticks: { stepSize: 1, color: colors.muted, backdropColor: colors.white },
                    pointLabels: { color: colors.ink, padding: 8, font: { size: 12 } },
                    angleLines: { color: colors.control },
                    grid: { color: colors.control },
                },
            },
            plugins: {
                legend: { labels: { usePointStyle: true, boxHeight: 7, color: colors.ink } },
            },
        },
    })
}
onMounted(draw)
watch([() => props.points, mode, () => accessibility.contrast], draw, { flush: 'post' })
onBeforeUnmount(() => chart?.destroy())
</script>

<template>
    <div class="min-w-0">
        <div class="relative min-w-0 overflow-x-clip" :class="points.length > 7 ? 'h-80 sm:h-96' : 'h-72 sm:h-80'"
            @pointerleave="leave" @keydown.esc.stop="active = null">
            <canvas ref="canvas" class="max-w-full" role="img" :data-controls="points.map(point => point.code).join(',')"
                aria-label="Radar de nivel actual, proyectado y objetivo. Cada eje identifica un control por su código." :aria-details="dataId"
                @pointermove="showPoint" @click="showPoint" />
            <button v-for="(label, index) in labels.slice(0, points.length)" :key="points[index].code" type="button"
                class="absolute min-h-6 min-w-8 -translate-x-1/2 -translate-y-1/2 cursor-pointer rounded focus-visible:outline-2 focus-visible:outline-brand"
                :aria-label="points[index].label" :aria-describedby="active?.index === index ? tooltipId : undefined"
                :style="{
                    left: (label.left + label.right) / 2 + 'px',
                    top: (label.top + label.bottom) / 2 + 'px',
                    width: label.right - label.left + 8 + 'px',
                    height: label.bottom - label.top + 6 + 'px',
                }"
                @pointerenter="hoverLabel($event, index)" @focus="showLabel(index)" @blur="active = null" @click="showLabel(index)" />
            <div v-if="active && point" :id="tooltipId" role="tooltip"
                class="absolute z-10 w-[min(16rem,100%)] rounded-lg bg-inverse p-3 text-xs text-on-inverse shadow-lg"
                :class="active.y > 130 ? '-mt-2 -translate-y-full' : 'mt-4'"
                :style="{ top: active.y + 'px', left: 'clamp(0px, calc(' + active.x + 'px - 8rem), calc(100% - min(16rem, 100%)))' }">
                <p class="font-semibold">{{ point.label }}</p>
                <dl class="mt-2 grid grid-cols-[1fr_auto] gap-x-3 gap-y-0.5 tabular-nums">
                    <dt>Actual</dt><dd>{{ format(point.current) }}</dd>
                    <dt>Proyectado</dt><dd>{{ format(point.projected) }}</dd>
                    <dt>Objetivo</dt><dd>{{ format(point.target) }}</dd>
                    <dt>Brecha</dt><dd>{{ format(point.gap) }}</dd>
                </dl>
                <p class="mt-2">
                    {{ point.count }} {{ point.count === 1 ? 'alcance evaluado' : 'alcances evaluados · Promedio por alcance' }}
                    <template v-if="point.projections && point.projections < point.count"> · {{ point.projections }} con proyección</template>
                </p>
            </div>
        </div>
        <details :id="dataId" class="mt-2">
            <summary class="cursor-pointer py-2 font-semibold text-brand">Tabla de niveles del radar</summary>
            <div tabindex="0" role="region" aria-label="Comparación de controles del radar" class="overflow-x-auto">
                <table class="w-full text-right text-sm tabular-nums [&_td]:px-2 [&_th]:p-2">
                    <caption class="py-2 text-left text-xs text-muted">Promedios por control en el orden del radar. El guion indica que falta la proyección.</caption>
                    <thead class="bg-soft"><tr>
                        <th scope="col" class="text-left">Control</th>
                        <th scope="col">Actual</th><th scope="col">Proyectado</th><th scope="col">Objetivo</th><th scope="col">Brecha</th>
                    </tr></thead>
                    <tbody>
                        <tr v-for="entry in points" :key="entry.code" class="border-t border-line">
                            <th scope="row" class="min-w-40 text-left font-medium wrap-anywhere">
                                {{ entry.label }}
                                <span class="block text-xs text-muted">{{ entry.count }} {{ entry.count === 1 ? 'alcance' : 'alcances' }} · {{ entry.projections }} con proyección</span>
                            </th>
                            <td>{{ format(entry.current) }}</td><td>{{ format(entry.projected) }}</td>
                            <td>{{ format(entry.target) }}</td><td>{{ format(entry.gap) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </details>
    </div>
</template>
