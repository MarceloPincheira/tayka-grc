<script setup lang="ts">
import { onBeforeUnmount, ref, useId, watch } from 'vue'
import { Bookmark, ChevronDown } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import { useSavedEvidenceQueries } from './savedEvidenceQueries'

const props = defineProps<{ q: string; company: number | null }>()
const id = useId()
const expanded = ref(false)
const deleting = ref<number>()
const { searches, result, message, busy, error, load, save, compare, remove, reset } = useSavedEvidenceQueries()
const labels = {
    added: 'Nuevas', changed: 'Modificadas', removed: 'Ya no coinciden', unchanged: 'Sin cambios',
}

function close() {
    reset()
    expanded.value = false
    deleting.value = undefined
}

function toggle() {
    if (expanded.value) return close()
    expanded.value = true
    load()
}

watch(() => [props.q, props.company], close)
onBeforeUnmount(reset)
</script>

<template>
    <div class="mb-4 min-w-0">
        <TButton variant="secondary" :aria-controls="id" :aria-expanded="expanded" @click="toggle">
            <template #icon><Bookmark /></template>
            Consultas de evidencias
            <ChevronDown :class="{ 'rotate-180': expanded }" aria-hidden="true" />
        </TButton>
        <section v-show="expanded" :id class="ds-panel mt-2 min-w-0 space-y-3 wrap-anywhere"
            aria-label="Consultas privadas de evidencias" :aria-busy="busy">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="ds-title">Mis consultas de evidencias</h2>
                    <p class="text-sm text-muted">Solo tú puedes verlas. Revalida para comparar con las coincidencias del día en que guardaste la consulta.</p>
                </div>
                <TButton :disabled="busy || !!error" @click="deleting = undefined; save(q, company)">Guardar consulta actual</TButton>
            </div>
            <p class="text-sm font-medium">«{{ q }}» · {{ company ? 'Empresa #' + company : 'Todas las empresas' }} · Solo evidencias</p>
            <p v-if="error" role="alert" class="text-danger">
                {{ error }} <TButton size="sm" variant="secondary" @click="load">Actualizar lista</TButton>
            </p>
            <p v-else role="status" class="text-sm text-muted">
                {{ busy ? 'Consultando…' : message || (searches.length ? '' : 'Aún no has guardado consultas.') }}
            </p>
            <section v-for="item in searches" :key="item.id" class="border-t border-line pt-3"
                :aria-labelledby="id + '-' + item.id">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <h3 :id="id + '-' + item.id" class="font-semibold">{{ item.q }}</h3>
                        <p class="text-xs text-muted">{{ item.created }} · {{ item.company ? 'Empresa #' + item.company : 'Todas las empresas' }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <template v-if="deleting === item.id">
                            <TButton size="sm" variant="secondary" :disabled="busy" @click="deleting = undefined">Cancelar</TButton>
                            <TButton size="sm" variant="danger" :disabled="busy" @click="remove(item.id)">Confirmar eliminación</TButton>
                        </template>
                        <template v-else>
                            <TButton size="sm" variant="secondary" :disabled="busy" @click="deleting = undefined; compare(item.id)">Revalidar</TButton>
                            <TButton size="sm" variant="ghost" :disabled="busy" @click="deleting = item.id">Eliminar</TButton>
                        </template>
                    </div>
                </div>
                <div v-if="result?.id === item.id" class="mt-3 space-y-2 rounded-lg bg-soft p-3 text-sm">
                    <p class="text-muted">Solo se comparan los archivos que puedes consultar ahora. Las modificaciones indican una nueva revisión del texto extraído.</p>
                    <div v-for="(label, group) in labels" :key="group">
                        <details v-if="result.changes[group].length" :open="group !== 'unchanged'">
                            <summary class="cursor-pointer py-1 font-semibold">{{ label }} ({{ result.changes[group].length }})</summary>
                            <ul>
                                <li v-for="file in result.changes[group]" :key="file.url">
                                    <a class="ds-touch-target inline-flex max-w-full items-center py-1 font-medium text-brand underline" :href="file.url">{{ file.name }}</a>
                                </li>
                            </ul>
                        </details>
                        <p v-else class="py-1 text-muted">{{ label }} (0)</p>
                    </div>
                </div>
            </section>
        </section>
    </div>
</template>
