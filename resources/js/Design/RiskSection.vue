<script setup lang="ts">
import { ref } from 'vue'
import { Info, RotateCcw } from 'lucide-vue-next'
import TButton from './TButton.vue'
import TRiskMatrix from './TRiskMatrix.vue'
import { sameCell } from './riskMatrix'

const inherent = { likelihood: 4, impact: 5, scale: 5 }
const residual = { likelihood: 3, impact: 5, scale: 5, assessed_on: '2026-11-12' }
const initial = { likelihood: 2, impact: 5, scale: 5 }
const projection = ref(initial)
</script>

<template>
    <section class="ds-panel @container" aria-labelledby="risk-scenario">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold tracking-wide text-brand uppercase">Escenario de ejemplo</p>
                <h2 id="risk-scenario" class="ds-title mt-1">Acceso no autorizado a la nómina</h2>
            </div>
            <TButton size="sm" variant="secondary" :disabled="sameCell(initial, projection)" @click="projection = initial">
                <template #icon><RotateCcw /></template>Restablecer proyección
            </TButton>
        </div>
        <TRiskMatrix :scale="5" :inherent="inherent" :residual="residual" :projected="projection"
                     editable @select="projection = $event" />
        <p class="mt-4 flex gap-2 rounded-lg bg-soft p-3 text-[13px] leading-5 text-muted">
            <Info :size="16" aria-hidden="true" class="mt-0.5 shrink-0 text-brand" />
            La proyección es una estimación. Aunque se apruebe la mejora, el residual actual se mantiene en 15 hasta la próxima evaluación con evidencia.
        </p>
    </section>
</template>
