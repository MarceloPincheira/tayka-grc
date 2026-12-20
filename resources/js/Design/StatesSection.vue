<script setup lang="ts">
import { ref } from 'vue'
import { CircleCheck, FileSearch, LoaderCircle, RefreshCw, TriangleAlert } from 'lucide-vue-next'
import TButton from './TButton.vue'
import TCode from './TCode.vue'
import TProgress from './TProgress.vue'
import TStatus from './TStatus.vue'

const scenarios = ['Cuatro filiales', 'Cinco filiales', 'Evidencia vencida'] as const
const scenario = ref<typeof scenarios[number]>('Cuatro filiales')
const responses = ['Vacío', 'Carga', 'Error', 'Éxito'] as const
const response = ref<typeof responses[number]>('Vacío')
const example = `<TStatus tone="warning">Por vencer</TStatus>
<TProgress :value="80" label="Implementación corporativa" />`
</script>

<template>
    <div class="grid gap-5">
        <section class="ds-panel">
            <h2 class="ds-title">Cobertura del control</h2>
            <p class="ds-description">Compara tres situaciones para un control que aplica a cinco filiales.</p>
            <div class="my-5 flex flex-wrap gap-2" role="group" aria-label="Situación del control">
                <button v-for="item in scenarios" :key="item" type="button" :aria-pressed="scenario === item"
                    class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50 aria-pressed:border-brand aria-pressed:bg-teal-50 aria-pressed:text-teal-900"
                    @click="scenario = item">{{ item }}</button>
            </div>
            <div aria-live="polite" aria-atomic="true">
                <dl class="grid gap-5 rounded-xl border border-slate-200 p-5 md:grid-cols-3">
                    <div>
                        <dt class="ds-label mb-2">Implementación</dt>
                        <dd v-if="scenario === 'Cuatro filiales'"><TStatus tone="info">En proceso</TStatus></dd>
                        <dd v-else><TStatus tone="success">Implementado</TStatus></dd>
                        <dd class="mt-3 max-w-52">
                            <TProgress :value="scenario === 'Cuatro filiales' ? 80 : 100" label="Implementación corporativa" />
                        </dd>
                    </div>
                    <div>
                        <dt class="ds-label mb-2">Verificación</dt>
                        <dd v-if="scenario === 'Cinco filiales'"><TStatus tone="success">Verificado</TStatus></dd>
                        <dd v-else><TStatus tone="warning">Pendiente</TStatus></dd>
                        <dd class="mt-3 text-xs text-slate-600">{{ scenario === 'Cinco filiales' ? 5 : 4 }} de 5 filiales con respaldo</dd>
                    </div>
                    <div>
                        <dt class="ds-label mb-2">Riesgo residual</dt>
                        <dd><TStatus tone="danger">Alto · 15/25</TStatus></dd>
                        <dd class="mt-3 text-xs text-slate-600">Evaluado el 12 nov 2026</dd>
                    </div>
                </dl>
                <p v-if="scenario === 'Evidencia vencida'" class="mt-4 flex gap-3 rounded-lg bg-amber-50 p-4 text-sm text-amber-950">
                    <TriangleAlert class="shrink-0" :size="18" aria-hidden="true" />
                    Venció el único respaldo de México. La verificación vuelve a quedar pendiente. Se conservan el avance y la última evaluación de riesgo.
                </p>
                <p v-else-if="scenario === 'Cinco filiales'" class="mt-4 flex gap-3 rounded-lg bg-emerald-50 p-4 text-sm text-emerald-900">
                    <CircleCheck class="shrink-0" :size="18" aria-hidden="true" />
                    Todas las filiales tienen respaldo vigente. El riesgo se actualiza al realizar una nueva evaluación.
                </p>
                <p v-else class="mt-4 flex gap-3 rounded-lg bg-sky-50 p-4 text-sm text-sky-900">
                    <FileSearch class="shrink-0" :size="18" aria-hidden="true" />
                    México aún debe implementar el control. El avance se calcula sobre las cinco filiales del grupo.
                </p>
            </div>
        </section>

        <section class="ds-panel">
            <h2 class="ds-title">Etiquetas de estado</h2>
            <p class="ds-description">Combina un icono con una descripción breve para que el significado se entienda sin distinguir el color.</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <TStatus tone="neutral">Sin evaluar</TStatus>
                <TStatus tone="info">En revisión</TStatus>
                <TStatus tone="success">Aprobado</TStatus>
                <TStatus tone="warning">Por vencer</TStatus>
                <TStatus tone="danger">Vencido</TStatus>
            </div>
            <TCode :code="example" />
        </section>

        <section class="ds-panel">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <h2 class="ds-title">Respuesta de la interfaz</h2>
                <div role="group" aria-label="Respuesta simulada" class="flex flex-wrap rounded-lg bg-slate-100 p-1">
                    <button v-for="item in responses" :key="item" type="button" :aria-pressed="response === item"
                        class="rounded-md px-2.5 py-2 text-xs font-semibold text-slate-600 hover:text-teal-900 aria-pressed:bg-white aria-pressed:text-teal-800 aria-pressed:shadow-sm"
                        @click="response = item">{{ item }}</button>
                </div>
            </div>
            <div class="mt-5 grid min-h-48 place-items-center rounded-xl border border-dashed border-slate-300 p-5 text-center" aria-live="polite">
                <div v-if="response === 'Vacío'">
                    <FileSearch class="mx-auto mb-3 text-slate-500" :size="26" aria-hidden="true" />
                    <h3 class="font-semibold">Sin evidencias</h3>
                    <p class="ds-description">Las evidencias aparecerán aquí cuando una filial las presente.</p>
                </div>
                <div v-else-if="response === 'Carga'" role="status">
                    <LoaderCircle class="mx-auto mb-3 text-teal-700 motion-safe:animate-spin" :size="26" aria-hidden="true" />
                    Consultando evidencias…
                </div>
                <div v-else-if="response === 'Error'" role="alert">
                    <TriangleAlert class="mx-auto mb-3 text-rose-700" :size="26" aria-hidden="true" />
                    <h3 class="font-semibold">No se pudieron cargar las evidencias</h3>
                    <TButton variant="secondary" class="mt-3" @click="response = 'Éxito'">
                        <RefreshCw :size="15" aria-hidden="true" /> Reintentar
                    </TButton>
                </div>
                <div v-else>
                    <CircleCheck class="mx-auto mb-3 text-teal-700" :size="26" aria-hidden="true" />
                    <h3 class="font-semibold">Se cargaron 5 evidencias</h3>
                    <p class="ds-description">Todas están disponibles para revisión.</p>
                </div>
            </div>
        </section>
    </div>
</template>
