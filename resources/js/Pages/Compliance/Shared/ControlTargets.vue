<script setup lang="ts">
import { computed, ref, useId } from 'vue'
import { ChevronDown } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import { documentPeriod } from '../Documents/libraryContent'
import { type ControlTarget, type ControlGroup, targetState, toggleTargets } from './controlTargets'

const props = withDefaults(defineProps<{ groups: ControlGroup[]; limit?: number }>(), { limit: Infinity })
const selected = defineModel<number[]>({ required: true })
const selectedIds = computed(() => new Set(selected.value))
const prefix = useId()
const expanded = ref(new Set(props.groups.filter(group =>
    group.targets.some(row => row.required) || targetState(selectedIds.value, group.targets).partial
).map(group => group.id)))

function toggle(id: number) {
    if (expanded.value.has(id)) expanded.value.delete(id)
    else expanded.value.add(id)
}

const choices = computed(() => props.groups.map(group => ({
    ...group, state: targetState(selectedIds.value, group.targets, props.limit),
    action: group.companies.length === 1 ? 'Elegir alcances' : 'Elegir empresas',
    destinations: expanded.value.has(group.id) ? group.companies.map(company => ({
        ...company, state: targetState(selectedIds.value, company.targets, props.limit),
    })) : [],
})))

function change(rows: ControlTarget[], event: Event) {
    if (event.target instanceof HTMLInputElement) {
        selected.value = toggleTargets(selected.value, rows, event.target.checked, props.limit)
    }
}

function detail(row: ControlTarget) {
    return row.scope_label + ' · ' + documentPeriod(row.period_from, row.period_until)
}
</script>

<template>
    <div class="divide-y divide-line">
        <div v-for="group in choices" :key="group.id" class="py-1">
            <div class="flex flex-wrap items-center gap-x-2">
                <label class="min-h-11 flex-1 basis-56 rounded-lg p-2 has-enabled:cursor-pointer has-enabled:hover:bg-soft">
                    <input type="checkbox" :aria-label="group.label" :aria-describedby="prefix+'-summary-'+group.id"
                        :checked="group.state.checked" :indeterminate="group.state.partial" :disabled="group.state.disabled"
                        @change="change(group.targets, $event)">
                    <span>
                        <span>{{ group.label }}</span>
                        <span :id="prefix+'-summary-'+group.id" class="block text-xs font-normal text-muted">
                            <template v-if="group.targets.length === 1">{{ detail(group.targets[0]) }}</template>
                            <template v-else>
                                {{ group.companies.length === 1 ? '1 empresa' : group.companies.length + ' empresas' }}
                                · {{ group.state.count }} de {{ group.targets.length }} alcances seleccionados
                                <span v-if="group.state.exceeds && selected.length < limit"> · Elige por separado para no superar {{ limit }}.</span>
                            </template>
                        </span>
                    </span>
                </label>
                <TButton v-if="group.targets.length > 1" size="sm" variant="ghost" class="min-h-11"
                    :aria-label="group.action+' de '+group.label" :aria-expanded="expanded.has(group.id)"
                    :aria-controls="prefix+'-targets-'+group.id" @click="toggle(group.id)">
                    {{ group.action }}
                    <ChevronDown aria-hidden="true" class="size-4" :class="{ 'rotate-180': expanded.has(group.id) }" />
                </TButton>
            </div>
            <div v-if="group.targets.length > 1" v-show="expanded.has(group.id)" role="group"
                :id="prefix+'-targets-'+group.id" :aria-label="'Destinos de '+group.label"
                class="ms-2 grid gap-1 rounded-lg border border-line bg-soft p-1 sm:ms-6">
                <div v-for="company in group.destinations" :key="company.id">
                    <label v-if="company.targets.length > 1 && group.companies.length > 1"
                        class="min-h-11 rounded-lg p-2 has-enabled:cursor-pointer has-enabled:hover:bg-white">
                        <input type="checkbox" :checked="company.state.checked" :indeterminate="company.state.partial"
                            :disabled="company.state.disabled" @change="change(company.targets, $event)">
                        {{ company.label }}
                    </label>
                    <label v-for="row in company.targets" :key="row.id"
                        :class="{ 'ms-4': company.targets.length > 1 && group.companies.length > 1 }"
                        class="min-h-11 rounded-lg p-2 has-enabled:cursor-pointer has-enabled:hover:bg-white">
                        <input type="checkbox" :checked="selectedIds.has(row.id)"
                            :disabled="row.required || (selected.length >= limit && !selectedIds.has(row.id))"
                            @change="change([row], $event)">
                        <span>{{ row.scope_label }}
                            <span class="block text-xs font-normal text-muted">{{ documentPeriod(row.period_from, row.period_until) }}</span>
                        </span>
                    </label>
                </div>
            </div>
        </div>
    </div>
</template>
