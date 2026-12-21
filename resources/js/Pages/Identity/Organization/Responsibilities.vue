<script setup lang="ts">
import { computed, nextTick, ref, shallowRef } from 'vue'
import { Link } from '@inertiajs/vue3'
import { pendingRecordUrl } from '../../../navigation'
import { ClipboardList, ListChecks, Search } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import TField from '../../../Design/TField.vue'
import TStatus from '../../../Design/TStatus.vue'
import Activities from './Activities.vue'
import Assignments from './Assignments.vue'
import { nameOf, normalize, type Directory, type Vacancy } from './organization'

const props = defineProps<{ data: Directory, tab: 'raci' | 'reasignacion' }>()
defineEmits<{ select: [tab: 'raci' | 'reasignacion'] }>()
const views = [
    { key: 'raci', label: 'Matriz RACI', icon: ClipboardList },
    { key: 'reasignacion', label: 'Reasignar responsabilidades', icon: ListChecks },
] as const
const count = computed(() => props.data.pending.length + props.data.vacancies.length)
const search = ref('')
const term = computed(() => normalize(search.value.trim()))
const positions = computed(() => props.data.vacancies.filter(item =>
    normalize([item.position, item.company ?? 'Grupo · RACI corporativa'].join(' ')).includes(term.value)))
const tasks = computed(() => props.data.pending.filter(item =>
    normalize([item.kind, '#' + item.id, item.name, item.owner_id && nameOf(props.data.users, item.owner_id)].join(' ')).includes(term.value)))
const vacancy = shallowRef<Vacancy>()
const queue = ref<HTMLElement>()
let trigger: HTMLElement | null
function assign(item: Vacancy, event: MouseEvent) {
    trigger = event.currentTarget as HTMLElement
    vacancy.value = item
}
async function returnToQueue() {
    vacancy.value = undefined
    await nextTick()
    if (trigger?.isConnected) trigger.focus()
    else queue.value?.focus()
}
</script>

<template>
    <Assignments v-if="vacancy" :data :vacancy @close="returnToQueue" />
    <div class="grid min-w-0 gap-5">
        <nav aria-label="Responsabilidades" class="flex flex-wrap gap-x-5 border-b border-line">
            <button v-for="view in views" :key="view.key" :aria-current="tab === view.key ? 'page' : undefined"
                class="flex items-center gap-1.5 border-b-2 py-3 text-sm font-semibold"
                :class="tab === view.key ? 'border-brand text-brand' : 'border-transparent text-muted hover:text-ink'"
                @click="$emit('select', view.key)">
                <component :is="view.icon" :size="16" aria-hidden="true" />{{ view.label }}
                <span v-if="view.key === 'reasignacion' && count" class="rounded-full bg-warning-soft px-2 text-xs tabular-nums text-warning">{{ count }}</span>
            </button>
        </nav>
        <Activities v-show="tab === 'raci'" :data />
        <section v-show="tab === 'reasignacion'" ref="queue" class="ds-panel min-w-0 scroll-mt-24" tabindex="-1" aria-label="Reasignar responsabilidades">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <p class="max-w-3xl leading-6 text-muted">
                    Si un cargo quedó sin titular, asigna a una persona para esa empresa.
                    Si el registro aún depende de una persona, ábrelo en su módulo y elige el cargo responsable.
                </p>
                <Link href="/organizacion?tab=asignaciones" class="font-semibold text-brand hover:underline">Ver historial de asignaciones</Link>
            </div>
            <div v-if="count || search" class="mb-5 flex flex-wrap items-end gap-3">
                <div class="min-w-0 flex-auto sm:max-w-md">
                    <TField v-model="search" type="search" label="Buscar pendientes" placeholder="Cargo, empresa, tipo o registro"><template #icon><Search /></template></TField>
                </div>
                <TButton v-if="search" variant="ghost" @click="search = ''">Limpiar búsqueda</TButton>
                <p role="status" class="py-3 text-muted">{{ positions.length + tasks.length }} de {{ count }} pendientes</p>
            </div>
            <div v-if="!count" role="status" class="rounded-lg bg-soft p-4">
                <TStatus tone="success">Sin tareas pendientes de reasignación</TStatus>
                <p class="mt-2 text-sm text-muted">Aquí aparecerán los cargos en uso que queden vacantes al finalizar una asignación o dar de baja a una persona.</p>
            </div>
            <p v-else-if="!tasks.length && !positions.length" class="text-muted">Sin coincidencias. Prueba otra búsqueda.</p>
            <div v-if="positions.length">
                <h2 class="ds-title">Cargos sin titular</h2>
                <p class="ds-description">Las responsabilidades se mantienen en el cargo. Registra una asignación vigente para cubrir la vacante.</p>
                <ul class="divide-y divide-line wrap-anywhere">
                    <li v-for="item in positions" :key="item.company_id + '-' + item.position_id" class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div><strong>{{ item.position }}</strong><p class="text-sm text-muted">{{ item.company ?? 'Grupo · RACI corporativa' }}</p></div>
                        <TButton size="sm" variant="secondary" aria-haspopup="dialog" @click="assign(item, $event)">Asignar titular<span class="sr-only"> de {{ item.position }} en {{ item.company ?? 'el grupo' }}</span></TButton>
                    </li>
                </ul>
            </div>
            <div v-if="tasks.length" :class="{ 'mt-6': positions.length }">
                <h2 class="ds-title">Responsabilidades por reasignar</h2>
                <p class="ds-description mb-4">Abre el registro para revisar la responsabilidad. Si no hay enlace, usa su identificador en el módulo de origen.</p>
                <ul class="divide-y divide-line wrap-anywhere">
                    <li v-for="item in tasks" :key="item.kind + item.id" class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div><p class="ds-label">{{ item.kind }} #{{ item.id }}</p><strong>{{ item.name }}</strong></div>
                        <p class="text-muted">{{ item.owner_id ? nameOf(data.users, item.owner_id) : 'Cargo pendiente' }} <span v-if="item.due_on">· {{ item.due_on }}</span></p>
                        <Link v-if="pendingRecordUrl(item.kind,item.id)" :href="pendingRecordUrl(item.kind,item.id)!"
                            class="font-semibold text-brand hover:underline">Ver registro<span class="sr-only"> · {{item.kind}} #{{item.id}}</span></Link>
                        <TButton v-else-if="item.kind.startsWith('RACI')" size="sm" variant="secondary" @click="$emit('select', 'raci')">Ir a la matriz</TButton>
                    </li>
                </ul>
            </div>
        </section>
    </div>
</template>
