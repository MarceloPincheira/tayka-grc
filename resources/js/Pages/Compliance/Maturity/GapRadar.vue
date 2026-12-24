<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { SlidersHorizontal } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import TField from '../../../Design/TField.vue'
import WorkDialog from '../Shared/WorkDialog.vue'
import { matches } from '../types'
import MaturityRadar from './MaturityRadar.vue'
import { radarControls, radarLimit, radarMinimum, radarSelection, type RadarObservation } from './radarControls'

const props = defineProps<{ points: RadarObservation[]; view: 'dashboard' | 'maturity' }>()
const page = usePage<{ auth: { id: number } | null }>()
const storageKey = computed(() => page.props.auth ? 'tayka.gap.radar.' + page.props.auth.id + '.' + props.view : null)
const controls = computed(() => radarControls(props.points))
const selected = ref<RadarObservation['key'][] | null>(null)
const draft = ref<RadarObservation['key'][]>([])
const picking = ref(false)
const search = ref('')
const custom = computed(() => controls.value.filter(control => selected.value?.includes(control.key)).length >= radarMinimum)
const canConfigure = computed(() => controls.value.length >= radarMinimum)
const limit = computed(() => Math.min(radarLimit, controls.value.length))
const chart = computed(() => radarSelection(controls.value, selected.value))
const axes = computed(() => {
    const used = new Map<string, number>()
    return chart.value.map(control => {
        const repeated = chart.value.filter(item => item.code === control.code).length > 1
        const ordinal = (used.get(control.code) ?? 0) + 1
        used.set(control.code, ordinal)
        const code = repeated ? control.code + ' (' + ordinal + ')' : control.code
        return { ...control, code, label: code + ' · ' + control.name }
    })
})
const filtered = computed(() => controls.value.filter(control =>
    matches([control.code, control.name, control.framework].join(' '), search.value)))
watch(storageKey, key => {
    selected.value = null
    if (!key) return
    try {
        const saved: unknown = JSON.parse(localStorage.getItem(key) ?? 'null')
        if (Array.isArray(saved)) {
            selected.value = saved.filter(key => typeof key === 'string' || Number.isSafeInteger(key)).slice(0, radarLimit)
        }
    } catch {
        // La selección predeterminada sigue disponible si el navegador bloquea el almacenamiento.
    }
}, { immediate: true })

function saveSelection(selection: RadarObservation['key'][] | null) {
    selected.value = selection
    if (!storageKey.value) return
    try {
        if (selection) localStorage.setItem(storageKey.value, JSON.stringify(selection))
        else localStorage.removeItem(storageKey.value)
    } catch {
        // El radar conserva la selección aplicada en esta vista.
    }
}

function choose() {
    draft.value = chart.value.map(control => control.key)
    search.value = ''
    picking.value = true
}

function useLargestGaps() {
    saveSelection(null)
    picking.value = false
}

function applySelection() {
    saveSelection([...draft.value])
    picking.value = false
}
</script>

<template>
    <div v-if="chart.length" class="min-w-0">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h4 class="text-sm font-semibold">{{ canConfigure ? 'Radar por control' : 'Niveles por control' }}</h4>
                <p class="text-xs text-muted" role="status">
                    <template v-if="canConfigure">{{ custom ? 'Selección personalizada' : 'Mayores brechas' }} · {{ chart.length }} de {{ controls.length }} controles evaluados</template>
                    <template v-else>El radar requiere al menos {{ radarMinimum }} controles evaluados.</template>
                </p>
            </div>
            <TButton v-if="canConfigure" variant="secondary" size="sm" @click="choose">
                <template #icon><SlidersHorizontal aria-hidden="true" /></template>
                Configurar radar
            </TButton>
        </div>
        <MaturityRadar v-if="canConfigure" class="mt-2" :points="axes" />
        <WorkDialog v-if="picking" title="Controles del radar" @close="picking = false">
            <div class="grid gap-3">
                <TField v-model="search" label="Buscar por código o nombre" type="search" />
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="ds-label" role="status">{{ draft.length }} seleccionados · Elige entre {{ radarMinimum }} y {{ limit }}</span>
                    <TButton variant="ghost" size="sm" :disabled="!draft.length" @click="draft = []">Quitar selección</TButton>
                </div>
                <div class="max-h-[42dvh] overflow-y-auto rounded-lg border border-line">
                    <label v-for="control in filtered" :key="control.key" class="flex items-start gap-2 border-b border-line p-3 last:border-b-0">
                        <input v-model="draft" type="checkbox" :value="control.key"
                            :disabled="draft.length >= limit && !draft.includes(control.key)" class="mt-0.5">
                        <span><strong>{{ control.code }}</strong> · {{ control.name }}
                            <span v-if="control.framework" class="block text-xs text-muted">{{ control.framework }}</span>
                        </span>
                    </label>
                    <p v-if="!filtered.length" class="p-3 text-sm text-muted">Sin coincidencias</p>
                </div>
                <div class="sticky bottom-0 flex flex-wrap justify-end gap-2 border-t border-line bg-white py-3">
                    <TButton variant="secondary" @click="useLargestGaps">Usar mayores brechas</TButton>
                    <TButton :disabled="draft.length < radarMinimum" @click="applySelection">Aplicar al radar</TButton>
                </div>
            </div>
        </WorkDialog>
    </div>
</template>
