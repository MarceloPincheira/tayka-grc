<script setup lang="ts">
import { computed } from 'vue'
import { ArrowUpRight, ChevronDown, History, Link2 } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import TStatus from '../../../Design/TStatus.vue'
import type { DocumentUse, DocumentVersion } from '../types'
import { formatName, versionChanges, versionDate } from './libraryContent'

const props = defineProps<{
    versions: DocumentVersion[]
    selected: number
    initial?: 'history' | 'uses'
    uses: Record<number, DocumentUse[]>
    state: (version: DocumentVersion) => string
}>()
defineEmits<{ view: [id: number] }>()

const entries = computed(() => props.versions.map((version, index) => ({
    version,
    changes: versionChanges(version, props.versions[index + 1]),
})))
const linked = computed(() => props.versions.filter(version => props.uses[version.id]?.length))
function assessment(link: DocumentUse) {
    const date = link.assessed_on < link.period_from ? link.period_from : link.assessed_on
    return '/controles?control_id=' + link.control_id + '&scope_id=' + link.scope_id + '&date=' + date
}
</script>

<template>
    <div class="divide-y divide-line rounded-xl border border-line">
        <details class="group px-4 py-3" :open="initial === 'history'">
            <summary class="flex list-none items-center gap-2 [&::-webkit-details-marker]:hidden">
                <History class="size-4 shrink-0" aria-hidden="true" />
                <span>Historial de cambios</span>
                <span class="ml-auto text-xs font-medium text-muted">
                    {{ versions.length }} {{ versions.length === 1 ? 'versión' : 'versiones' }}
                </span>
                <ChevronDown class="size-4 shrink-0 group-open:rotate-180" aria-hidden="true" />
            </summary>
            <ol aria-label="Versiones del documento" class="ml-1.5 grid">
                <li v-for="{ version, changes } in entries" :key="version.id"
                    :aria-current="version.id === selected ? 'true' : undefined"
                    class="relative border-l border-line pb-4 pl-4 text-sm last:border-transparent last:pb-1">
                    <span aria-hidden="true" class="absolute top-2 -left-1.5 size-3 rounded-full border-2"
                        :class="version.id === selected ? 'border-brand bg-brand' : 'border-line bg-white'" />
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                        <strong>Versión {{ version.number }}</strong>
                        <TStatus :tone="version.current ? 'success' : version.damaged_at ? 'danger' :
                            version.superseded ? 'neutral' : version.status === 'observed' ? 'warning' : 'info'">
                            {{ state(version) }}
                        </TStatus>
                        <span v-if="version.id === selected" class="ml-auto text-xs font-semibold text-brand">En pantalla</span>
                        <TButton v-else variant="secondary" size="sm" class="ml-auto"
                            :aria-label="'Ver versión '+version.number+' de '+version.title" @click="$emit('view', version.id)">
                            Ver versión
                        </TButton>
                    </div>
                    <p class="mt-1 text-xs leading-5 text-muted wrap-anywhere">
                        <time :datetime="version.created_at.slice(0,10)">{{ versionDate(version.created_at) }}</time>
                        <template v-if="version.sgsi_group_name"> · {{ version.sgsi_group_name }}</template>
                        · Elaboró {{ version.author_name || 'Sin registrar' }} · {{ formatName(version.mime) }}
                    </p>
                    <p v-if="version.approver_name" class="text-xs leading-5 text-muted">
                        Aprobó {{ version.approver_name }} · {{ versionDate(version.reviewed_at) }}
                    </p>
                    <p v-if="version.source_note?.trim()" class="mt-1 whitespace-pre-wrap">{{ version.source_note }}</p>
                    <p v-else class="mt-1 text-muted">Sin nota de cambio</p>
                    <p v-if="changes.length" class="mt-1 text-xs leading-5 text-muted">
                        Respecto de v{{ version.number - 1 }} · {{ changes.join(' · ') }}
                    </p>
                </li>
            </ol>
        </details>
        <details v-if="linked.length" class="group px-4 py-3" :open="initial === 'uses'">
            <summary class="flex list-none items-center gap-2 [&::-webkit-details-marker]:hidden">
                <Link2 class="size-4 shrink-0" aria-hidden="true" />Evaluaciones vinculadas por versión
                <ChevronDown class="ml-auto size-4 shrink-0 group-open:rotate-180" aria-hidden="true" />
            </summary>
            <div v-for="v in linked" :key="v.id" class="mb-3 grid gap-2 text-sm last:mb-0">
                <strong>Versión {{ v.number }}</strong>
                <a v-for="link in uses[v.id]" :key="link.scope_id+'-'+link.control_id+'-'+link.assessed_on"
                    class="w-fit" :href="assessment(link)">
                    <span>{{ link.code }} {{ link.name }} · {{ link.company }} · {{ link.service }}</span>
                    <ArrowUpRight class="size-4 shrink-0" aria-hidden="true" />
                </a>
            </div>
        </details>
    </div>
</template>
