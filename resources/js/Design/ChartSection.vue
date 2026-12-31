<script setup lang="ts">
import TSortHeader from './TSortHeader.vue'
import { useTableSort } from './tableSort'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { CategoryScale, Chart, Filler, LineController, LineElement, LinearScale, PointElement, Tooltip, type ChartDataset } from 'chart.js'
import { guideColors as colors } from './tokens'

Chart.register(CategoryScale, LinearScale, LineController, LineElement, PointElement, Filler, Tooltip)

const months = ['Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre']
const branches = 5
const samples = [
    { name: 'Gestión de accesos', implemented: [1, 2, 2, 3, 4, 4], verified: [0, 1, 1, 2, 2, 3] },
    { name: 'Copias de seguridad', implemented: [2, 3, 4, 4, 5, 5], verified: [1, 2, 2, 3, 5, 4] },
]
const selection = ref(0)
const control = computed(() => samples[selection.value])
const metrics = [
    { key: 'implemented', name: 'Implementación' },
    { key: 'verified', name: 'Verificación' },
] as const
const order = useTableSort(() => months.map((month, index) => ({ month, index })), {
    month: row => row.index, implemented: row => control.value.implemented[row.index], verified: row => control.value.verified[row.index],
})
const percent = (count: number) => count / branches * 100
const canvas = ref<HTMLCanvasElement>()
let chart: Chart<'line'> | undefined

function draw() {
    if (!canvas.value) return
    chart?.destroy()
    const font = { family: getComputedStyle(canvas.value).fontFamily }
    chart = new Chart<'line'>(canvas.value, {
        type: 'line',
        data: {
            labels: months.map(month => month.slice(0, 3)),
            datasets: metrics.map(({ key, name }): ChartDataset<'line'> => {
                const solid = key === 'implemented'
                const color = solid ? colors.brand : colors.info
                return {
                    label: name,
                    data: control.value[key].map(percent),
                    borderColor: color,
                    borderWidth: 2.5,
                    borderDash: solid ? [] : [6, 5],
                    fill: solid,
                    backgroundColor: solid ? colors.brand + '10' : colors.info,
                    pointStyle: solid ? 'circle' : 'rectRot',
                    pointBackgroundColor: colors.white,
                    pointRadius: 4,
                    pointHoverRadius: 5,
                }
            }),
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: false,
            interaction: { intersect: false, mode: 'index' },
            layout: { padding: { top: 6, right: 6 } },
            scales: {
                x: {
                    grid: { display: false },
                    border: { display: false },
                    ticks: { font, color: colors.muted, maxRotation: 0 },
                },
                y: {
                    min: 0, max: 100,
                    grid: { color: colors.control },
                    border: { display: false },
                    ticks: { font, color: colors.muted, stepSize: 20, callback: value => value + ' %' },
                },
            },
            plugins: {
                tooltip: {
                    titleFont: font,
                    bodyFont: font,
                    backgroundColor: colors.inverse,
                    titleColor: colors['on-inverse'],
                    bodyColor: colors['on-inverse'],
                    displayColors: false,
                    padding: 12,
                    callbacks: {
                        title: items => months[items[0].dataIndex],
                        label: item => item.dataset.label + ' · ' + item.formattedValue + ' %',
                    },
                },
            },
        },
    })
}

onMounted(draw)
watch(colors, draw)

watch(control, sample => {
    if (!chart) return
    chart.data.datasets.forEach((dataset, index) => {
        dataset.data = sample[metrics[index].key].map(percent)
    })
    chart.update()
})

onBeforeUnmount(() => chart?.destroy())
</script>

<template>
    <div class="grid min-w-0 gap-5">
        <section class="ds-panel @container" aria-labelledby="coverage-title">
            <h2 id="coverage-title" class="ds-title">Cobertura por control</h2>
            <p class="ds-description">Compara la implementación y la verificación en cinco filiales. Datos ficticios de julio a diciembre de 2026.</p>
            <div role="group" aria-label="Control de ejemplo" class="mt-4 inline-flex flex-wrap gap-1 rounded-xl bg-soft p-1">
                <button v-for="(sample, index) in samples" :key="sample.name" type="button"
                        class="min-h-10 grow rounded-lg px-3 py-2 text-[13px] font-semibold text-muted hover:text-brand aria-pressed:bg-white aria-pressed:text-brand aria-pressed:shadow-sm"
                        :aria-pressed="selection === index" @click="selection = index">
                    {{ sample.name }}
                </button>
            </div>
            <div class="my-6 grid grid-cols-2 gap-3 border-y border-line py-4 @xl:gap-6" role="status" aria-atomic="true">
                <span class="sr-only">{{ control.name }} en diciembre</span>
                <div v-for="metric in metrics" :key="metric.key">
                    <p class="flex items-center gap-2 text-xs font-semibold @sm:text-sm">
                        <span class="w-4 border-t-[3px] @sm:w-6" aria-hidden="true"
                              :class="metric.key === 'implemented' ? 'border-brand' : 'border-dashed border-info'"></span>
                        {{ metric.name }}
                    </p>
                    <p class="mt-1 flex flex-wrap items-baseline gap-x-3 tabular-nums">
                        <strong class="font-display text-2xl font-extrabold tracking-tight @sm:text-3xl">
                            {{ percent(control[metric.key][months.length - 1]) }} %
                        </strong>
                        <span class="text-xs text-muted">{{ control[metric.key][months.length - 1] }} de {{ branches }} filiales en diciembre</span>
                    </p>
                </div>
            </div>
            <div class="relative h-56 @xl:h-64">
                <canvas ref="canvas" role="img" :aria-label="'Cobertura mensual de ' + control.name" aria-describedby="coverage-caption" aria-details="coverage-data"></canvas>
            </div>
            <p id="coverage-caption" class="mt-4 text-xs leading-5 text-muted">
                La línea continua muestra la implementación y la discontinua, la verificación. La tabla recoge los valores de cada mes.
            </p>
        </section>

        <section class="ds-panel @container">
            <h2 class="ds-title">Detalle mensual</h2>
            <p class="ds-description">Indica siempre cuántas filiales representa el porcentaje y conserva la misma escala al cambiar de control.</p>
            <table id="coverage-data" class="mt-4 w-full table-fixed text-right text-xs tabular-nums @md:text-sm">
                <caption class="sr-only">Cobertura mensual de {{ control.name }}</caption>
                <thead class="bg-soft text-muted">
                    <tr>
                        <TSortHeader :order column="month" label="Mes" class="w-1/4 rounded-l-lg py-3 pl-2 text-left font-semibold @md:pl-4" />
                        <TSortHeader v-for="metric in metrics" :key="metric.key" :order :label="metric.name" :column="metric.key"
                            class="py-3 pr-1 font-semibold last:rounded-r-lg @md:pr-4">
                            <span class="hidden @sm:inline">{{ metric.name }}</span>
                            <span class="@sm:hidden">{{ metric.key === 'implemented' ? 'Implementan' : 'Verificadas' }}</span>
                        </TSortHeader>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <tr v-for="{ month, index } in order.rows.value" :key="month" :class="{ 'bg-soft font-semibold': index === months.length - 1 }">
                        <th scope="row" :aria-label="month" class="py-3 pl-2 text-left font-medium @md:pl-4">
                            <span class="hidden @sm:inline">{{ month }}</span>
                            <abbr class="no-underline @sm:hidden" :title="month">{{ month.slice(0, 3) }}</abbr>
                        </th>
                        <td v-for="metric in metrics" :key="metric.key" class="py-3 pr-1 @md:pr-4">
                            <span class="block text-muted @md:mr-3 @md:inline">{{ control[metric.key][index] }} de {{ branches }}</span>
                            <span class="inline-block min-w-11 font-semibold">{{ percent(control[metric.key][index]) }} %</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>
    </div>
</template>
