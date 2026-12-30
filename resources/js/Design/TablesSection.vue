<script setup lang="ts">
import { computed, nextTick, ref } from 'vue'
import { ChevronRight, Search, SearchX, X } from 'lucide-vue-next'
import Column from 'primevue/column'
import DataTable from 'primevue/datatable'
import TButton from './TButton.vue'
import TCode from './TCode.vue'
import TProgress from './TProgress.vue'
import TStatus from './TStatus.vue'

interface Control {
    id: string
    name: string
    owner: string
    coverage: number
    verification: 'Pendiente' | 'Verificado'
    evidence: string
}

const controls: Control[] = [
    { id: 'CT-001', name: 'Gestión de accesos', owner: 'OSI', coverage: 80, verification: 'Pendiente', evidence: 'Falta la revisión de permisos de México.' },
    { id: 'CT-002', name: 'Copias de seguridad', owner: 'CTO', coverage: 100, verification: 'Verificado', evidence: 'Las cinco filiales acreditaron la restauración de sus copias.' },
    { id: 'CT-003', name: 'Inventario de activos', owner: 'CFO', coverage: 60, verification: 'Pendiente', evidence: 'Tres filiales presentaron su inventario actualizado.' },
    { id: 'CT-004', name: 'Monitoreo de eventos', owner: 'Jefe de monitoreo', coverage: 100, verification: 'Pendiente', evidence: 'Venció el único respaldo de México. Se conserva la implementación.' },
    { id: 'CT-005', name: 'Gestión de cambios', owner: 'OSI', coverage: 100, verification: 'Verificado', evidence: 'Todas las filiales presentaron sus registros de aprobación.' },
    { id: 'CT-006', name: 'Continuidad operativa', owner: 'CTO', coverage: 40, verification: 'Pendiente', evidence: 'Dos filiales completaron el ejercicio de continuidad.' },
]

const detailKey = (control: Control) => control.name
const query = ref('')
const verification = ref<Control['verification'] | ''>('')
const search = ref<HTMLInputElement>()
const dialog = ref<HTMLDialogElement>()
const selected = ref<Control>()

function normalize(value: string) {
    return value.toLocaleLowerCase('es').normalize('NFD').replace(/\p{M}/gu, '')
}

const results = computed(() => {
    const term = normalize(query.value.trim())
    return controls.filter(control =>
        (!verification.value || control.verification === verification.value) &&
        normalize([control.id, control.name, control.owner].join(' ')).includes(term)
    )
})

function clearFilters() {
    query.value = ''
    verification.value = ''
    search.value?.focus()
}

async function openDetail(control: Control, event: MouseEvent) {
    if (event.currentTarget instanceof HTMLElement) event.currentTarget.focus()
    selected.value = control
    await nextTick()
    dialog.value?.showModal()
}

const tableStyles = {
    tableContainer: { class: 'overflow-x-auto rounded-xl border border-slate-200' },
    table: { class: 'w-full text-left text-sm', 'aria-label': 'Controles de ejemplo' },
    thead: { class: '@max-4xl:table-caption @max-4xl:bg-soft' },
    headerRow: { class: '@max-4xl:flex @max-4xl:flex-wrap @max-4xl:p-1' },
    bodyRow: { class: 'hover:bg-teal-50/40 focus-within:bg-teal-50/40' },
    column: {
        headerCell: { class: '@max-4xl:block @max-4xl:px-2 @max-4xl:py-2 bg-slate-50 px-3 py-3 text-xs font-semibold text-slate-600 data-[p-sortable-column=true]:cursor-pointer aria-[sort=ascending]:text-teal-800 aria-[sort=descending]:text-teal-800 focus-visible:-outline-offset-2' },
        columnHeaderContent: { class: 'flex items-center gap-2' },
        sort: { class: '[&_svg]:size-3' },
        bodyCell: { class: 'border-t border-slate-100 px-3 py-3' },
    },
}

const example = `<DataTable unstyled :value="controles" dataKey="id">
    <Column field="nombre" header="Control" sortable />
    <Column field="avance" header="Avance" sortable>
        <template #body="{ data }">
            <TProgress :value="data.avance" :label="data.nombre" />
        </template>
    </Column>
</DataTable>`
</script>

<template>
    <section class="ds-panel @container min-w-0">
        <h2 class="ds-title">Controles corporativos</h2>
        <p class="ds-description">Ordena las columnas o abre un control para consultar su respaldo. Todos los datos son ficticios.</p>
        <div class="my-5 flex flex-wrap items-center gap-3">
            <label class="relative min-w-0 basis-full @lg:max-w-96 @lg:flex-1">
                <Search :size="17" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-slate-500" aria-hidden="true" />
                <input ref="search" v-model="query" type="search" aria-label="Buscar controles" class="ds-input w-full pl-10"
                    placeholder="Buscar control o cargo" />
            </label>
            <select v-model="verification" aria-label="Filtrar por verificación" class="ds-input min-w-0 grow @lg:grow-0">
                <option value="">Toda verificación</option>
                <option value="Pendiente">Pendiente</option>
                <option value="Verificado">Verificado</option>
            </select>
            <TButton v-if="query || verification" variant="ghost" size="sm" @click="clearFilters">Limpiar filtros</TButton>
        </div>
        <DataTable unstyled :value="results" dataKey="id" :pt="tableStyles">
            <Column field="name" header="Control" sortable>
                <template #body="{ data }">
                    <p class="font-semibold text-ink [overflow-wrap:anywhere]">{{ data.name }}</p>
                    <p class="mt-0.5 text-xs text-slate-500">
                        {{ data.id }}<span class="@3xl:hidden"> · {{ data.owner }}</span>
                    </p>
                    <div class="mt-2 flex flex-wrap items-center gap-2 @xl:hidden">
                        <TProgress class="w-28" :value="data.coverage" :label="'Avance de ' + data.name" />
                        <TStatus :tone="data.verification === 'Verificado' ? 'success' : 'warning'">{{ data.verification }}</TStatus>
                    </div>
                </template>
            </Column>
            <Column field="owner" header="Cargo responsable" sortable body-class="hidden @3xl:table-cell" />
            <Column field="coverage" header="Avance" sortable body-class="hidden @xl:table-cell">
                <template #body="{ data }">
                    <TProgress class="min-w-24" :value="data.coverage" :label="'Avance de ' + data.name" />
                </template>
            </Column>
            <Column field="verification" header="Verificación" sortable body-class="hidden @xl:table-cell">
                <template #body="{ data }">
                    <TStatus :tone="data.verification === 'Verificado' ? 'success' : 'warning'">{{ data.verification }}</TStatus>
                </template>
            </Column>
            <Column field="id" :sort-field="detailKey" header="Acciones" class="w-24" sortable>
                <template #body="{ data }">
                    <button type="button" class="grid size-9 place-items-center rounded-lg text-brand hover:bg-teal-50"
                        :aria-label="'Ver detalle de ' + data.name" aria-haspopup="dialog" @click="openDetail(data, $event)">
                        <ChevronRight :size="18" aria-hidden="true" />
                    </button>
                </template>
            </Column>
            <template #empty>
                <div class="px-4 py-10 text-center">
                    <SearchX class="mx-auto mb-3 text-slate-500" :size="24" aria-hidden="true" />
                    <p class="font-semibold">Sin coincidencias</p>
                    <p class="ds-description">Cambia la búsqueda o limpia los filtros.</p>
                </div>
            </template>
        </DataTable>
        <p class="mt-4 text-xs text-slate-600" role="status">{{ results.length }} de {{ controls.length }} controles</p>
        <TCode :code="example" />

        <dialog ref="dialog" aria-labelledby="control-title"
            class="ds-dialog m-auto w-[min(92vw,28rem)] rounded-2xl bg-white text-sm text-slate-700 shadow-xl backdrop:bg-inverse/50">
            <template v-if="selected">
                <div class="ds-dialog-header">
                    <div>
                        <span class="ds-label">{{ selected.id }}</span>
                        <h2 id="control-title" class="ds-title">{{ selected.name }}</h2>
                    </div>
                    <button type="button" class="grid size-9 place-items-center rounded-lg hover:bg-slate-100"
                        aria-label="Cerrar detalle" @click="dialog?.close()">
                        <X :size="18" aria-hidden="true" />
                    </button>
                </div>
                <div class="ds-dialog-body">
                    <dl class="mb-5 grid grid-cols-2 items-center gap-y-4 border-y border-slate-200 py-5">
                        <dt>Cargo responsable</dt><dd>{{ selected.owner }}</dd>
                        <dt>Implementación</dt>
                        <dd>
                            <TStatus v-if="selected.coverage === 100" tone="success">Implementado</TStatus>
                            <TStatus v-else tone="info">En proceso</TStatus>
                        </dd>
                        <dt>Avance</dt><dd><TProgress :value="selected.coverage" /></dd>
                        <dt>Verificación</dt>
                        <dd><TStatus :tone="selected.verification === 'Verificado' ? 'success' : 'warning'">{{ selected.verification }}</TStatus></dd>
                    </dl>
                    <p>{{ selected.evidence }}</p>
                </div>
            </template>
        </dialog>
    </section>
</template>
