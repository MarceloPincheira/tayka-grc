<script setup lang="ts">
import { computed } from 'vue'
import { controlFactor, formatRisk, type RiskFactors } from '../../../Design/guidedRisk'
import { dimensions, exposure, process, effectiveness, protectionTypes } from './factorFields'

const props = defineProps<{ factors: RiskFactors; baseline?: number | null }>()
const protection = computed(() => controlFactor(props.factors))
const fields = [...dimensions, ...exposure, ...process, ...effectiveness]
</script>

<template>
    <div class="grid gap-2 rounded-lg bg-soft p-3">
        <p v-if="baseline" class="font-medium">Inherente de referencia #{{ baseline }}</p>
        <p v-if="factors.control_type && protection">{{ protectionTypes[factors.control_type] }} · Factor {{ formatRisk(protection.factor) }}</p>
        <dl class="grid gap-x-6 gap-y-2 sm:grid-cols-2">
            <template v-for="item in fields" :key="item.key">
                <div v-if="factors[item.key] !== undefined" class="flex justify-between gap-2">
                    <dt class="text-muted">{{ item.label }}</dt>
                    <dd class="font-semibold">{{ item.binary ? item.options[factors[item.key]!] : factors[item.key] }}</dd>
                </div>
            </template>
        </dl>
    </div>
</template>
