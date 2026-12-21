<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { origins, scoped, type Option } from '../models'
const props = defineProps<{ choices?: Record<string, Option[]>; company: number | null; initial?: string; id?: number; required?: boolean }>()
const type = ref(props.initial ?? '')
const selected = ref(props.id ?? null)
const items = computed(() => scoped(props.choices?.[type.value], props.company))
watch(() => props.company, () => selected.value = null)
watch(type, () => selected.value = null)
</script>

<template>
    <label class="grid gap-1.5 font-medium">Tipo de origen
        <select class="ds-input min-w-0" v-model="type" name="origin_type" :required="required">
            <option value="">{{ required ? 'Selecciona un tipo' : 'Vincular más adelante' }}</option>
            <option v-for="(_, key) in choices" :key="key" :value="key">{{ origins[key] }}</option>
        </select>
    </label>
    <label v-if="type" class="grid gap-1.5 font-medium">{{ origins[type] }}
        <select class="ds-input min-w-0" name="origin_id" v-model="selected" required>
            <option :value="null" disabled>{{ items.length ? 'Selecciona el registro' : 'Sin registros disponibles' }}</option>
            <option v-for="o in items" :key="o.id" :value="o.id">#{{ o.id }} · {{ o.name }}</option>
        </select>
    </label>
    <label v-if="type === 'risk'" class="grid gap-1.5 font-medium sm:col-span-2">Efecto evaluado sobre este riesgo
        <textarea class="ds-input h-auto py-2" rows="2" name="effect" maxlength="5000" />
    </label>
</template>
