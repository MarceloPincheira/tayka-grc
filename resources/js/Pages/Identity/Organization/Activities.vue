<script setup lang="ts">
import { computed, nextTick, ref, shallowRef } from 'vue'
import { ArrowLeftRight, Pencil, Plus, Search, Table2 } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import TField from '../../../Design/TField.vue'
import TSortHeader from '../../../Design/TSortHeader.vue'
import ExcludePosition from './ExcludePosition.vue'
import InventoryRaciEditor from './InventoryRaciEditor.vue'
import RaciEditor from './RaciEditor.vue'
import { interval, nameOf, type Activity, type Directory, type Entry, type Kind } from './organization'
import { allOthersLabel, buildMatrix, kinds, roles, useRaciSort, type InventoryItem, type MatrixItem, type RoleKey } from './raci'

const props = defineProps<{ data: Directory }>()
const colors: Record<RoleKey, string> = {
    responsible_position_id: 'bg-brand text-on-brand',
    accountable_position_id: 'bg-inverse text-on-inverse',
    consulted_position_id: 'bg-warning-soft text-warning',
    informed_position_id: 'bg-info-soft text-info',
}
const historicalFields = {
    responsible_position_id: 'responsible_id', accountable_position_id: 'accountable_id',
    consulted_position_id: 'consulted_id', informed_position_id: 'informed_id',
} as const
function pendingLabel(item: MatrixItem, role: RoleKey) {
    if (item.automatic) return role === 'responsible_position_id' ? 'Custodio sin asignar' : 'Propietario sin asignar'
    const person = item[historicalFields[role]]
    if (!item.ends_at) return 'Cargo pendiente'
    return person ? nameOf(props.data.people, person) + ' · Registro anterior' : 'Sin cargo registrado'
}
const editor = shallowRef<{ item?: Activity }>()
const inventory = shallowRef<{ item: InventoryItem, resource: string, company: string | null }>()
const exclusion = shallowRef<{ item: MatrixItem, resource: string, company: string | null, position: Entry }>()
const query = ref('')
const reviewOnly = ref(false)
const history = ref(false)
const kind = ref<Kind | ''>('')
const matrix = computed(() => buildMatrix(props.data, query.value, history.value, kind.value, reviewOnly.value))
const order = useRaciSort(matrix)
const rowLabel = computed(() => {
    const inventory = matrix.value.rows.filter(row => row.item.automatic).length
    const manual = matrix.value.rows.length - inventory
    const labels = []
    if (inventory) labels.push(inventory === 1 ? '1 fila de inventario' : inventory + ' filas de inventario')
    if (manual || !inventory) labels.push(history.value
        ? (manual === 1 ? '1 versión' : manual + ' versiones')
        : (manual === 1 ? '1 actividad vigente' : manual + ' actividades vigentes'))
    const conflicts = matrix.value.rows.filter(row => row.conflict).length
    if (conflicts) labels.push(conflicts + ' por revisar')
    return labels.join(' · ')
})
const region = ref<HTMLElement>()
function revealHeader(event: FocusEvent) {
    const viewport = region.value
    const button = event.target
    if (!viewport || !(button instanceof HTMLButtonElement) || !button.matches(':focus-visible')) return
    const fixed = button.closest('tr')?.cells[0]
    if (!fixed || fixed.contains(button)) return
    // El navegador puede considerar visible el botón aunque lo tape la columna fija.
    const box = button.getBoundingClientRect()
    const left = fixed.getBoundingClientRect().right + 4
    const right = viewport.getBoundingClientRect().right - 4
    if (box.left < left) viewport.scrollLeft += Math.floor(box.left - left)
    else if (box.right > right) viewport.scrollLeft += Math.ceil(box.right - right)
}
function clearFilters() {
    query.value = ''
    kind.value = ''
    reviewOnly.value = false
}
async function saved() {
    if (!editor.value?.item) clearFilters()
    await nextTick()
    region.value?.scrollTo({ top: 0, left: 0 })
    region.value?.focus({ preventScroll: true })
}
</script>

<template>
    <section aria-label="Responsabilidades por actividad" class="ds-panel grid min-w-0 gap-5">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="ds-title">Matriz RACI</h2>
                <p role="status" class="mt-1 text-sm text-muted">
                    {{ rowLabel }}
                    · {{ matrix.columns.length }} {{ matrix.columns.length === 1 ? 'cargo' : 'cargos' }}
                </p>
            </div>
            <TButton @click="editor = {}"><template #icon><Plus /></template>Nueva actividad</TButton>
        </header>
        <div class="flex min-w-0 flex-wrap items-end gap-x-4 gap-y-3">
            <div class="w-full sm:w-80">
                <TField v-model="query" type="search" label="Buscar por actividad, elemento o cargo" placeholder="Buscar en la matriz">
                    <template #icon><Search /></template>
                </TField>
            </div>
            <label class="grid min-w-0 grow gap-1.5 font-medium sm:max-w-52">Tipo de elemento
                <select v-model="kind" class="ds-input font-normal">
                    <option value="">Todos</option>
                    <option v-for="(label, key) in kinds" :key="key" :value="key">{{ label }}</option>
                </select>
            </label>
            <label class="flex min-h-11 cursor-pointer items-center gap-2 font-medium sm:ml-auto">
                <input v-model="reviewOnly" type="checkbox" class="size-4 accent-brand">Solo por revisar
            </label>
            <label class="flex min-h-11 cursor-pointer items-center gap-2 font-medium">
                <input v-model="history" type="checkbox" class="size-4 accent-brand">Incluir historial
            </label>
        </div>
        <div class="grid gap-2">
            <p v-if="matrix.rows.some(row => row.item.automatic)" class="text-sm text-muted">
                En cada activo, proceso o proveedor puedes asignar al custodio (R) y al propietario (A), e indicar a quién se consulta (C) y a quién se informa (I).
            </p>
            <ul aria-label="Significado de las letras" class="flex flex-wrap items-center gap-x-5 gap-y-2">
                <li v-for="(label, role) in roles" :key="role" class="flex items-center gap-2 text-[13px] font-medium">
                    <span class="grid size-6 shrink-0 place-items-center rounded-md text-xs font-bold" :class="colors[role]">{{ label[0] }}</span>
                    {{ label.slice(4) }}
                </li>
            </ul>
        </div>
        <div v-if="!matrix.rows.length" class="grid justify-items-center gap-2 rounded-xl border border-dashed border-line px-4 py-8 text-center text-muted">
            <Table2 :size="26" aria-hidden="true" />
            <template v-if="query || kind || reviewOnly">
                <p>No hay elementos ni actividades que coincidan con estos filtros.</p>
                <TButton variant="ghost" @click="clearFilters">Limpiar filtros</TButton>
            </template>
            <p v-else-if="data.raci.length && !history">No hay actividades vigentes. Activa «Incluir historial» para consultar versiones anteriores.</p>
            <p v-else>Usa «Nueva actividad» para asignar los roles de un activo, proceso, proveedor o cliente.</p>
        </div>
        <div v-else class="min-w-0">
            <p v-if="matrix.columns.length > 1" class="mb-2 flex items-center gap-2 text-xs text-muted sm:hidden">
                <ArrowLeftRight :size="16" aria-hidden="true" />Desliza la tabla para ver los cargos.
            </p>
            <div ref="region" role="region" @focusin="revealHeader" aria-label="Responsabilidades por cargo" tabindex="0"
                class="max-h-[65vh] overflow-auto scroll-pl-[var(--activity-width)] rounded-xl border border-line [--activity-width:9rem] sm:[--activity-width:18rem] xl:[--activity-width:24rem]">
                <table aria-label="Matriz RACI" :style="{ '--columns': matrix.columns.length }"
                    class="relative w-full min-w-[calc(var(--activity-width)+var(--columns)*5.5rem)] table-fixed border-separate border-spacing-0 text-center sm:min-w-[calc(var(--activity-width)+var(--columns)*7rem)]">
                    <thead>
                        <tr>
                            <TSortHeader :order column="activity" label="Actividad y elemento"
                                class="sticky top-0 left-0 z-30 w-[var(--activity-width)] border-b border-line bg-soft px-2.5 py-3 text-left text-[13px] font-semibold sm:px-4" />
                            <TSortHeader v-for="column in matrix.columns" :key="column.id" :order :column="String(column.id)" :label="column.name"
                                class="sticky top-0 z-20 border-b border-l border-line bg-soft px-2 py-3 text-[13px] font-semibold wrap-anywhere" />
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="{ item, resource, company, cells, pending, conflict } in order.rows.value" :key="item.id"
                            class="group bg-white hover:bg-soft focus-within:bg-soft">
                            <th scope="row" class="sticky left-0 z-10 border-line bg-inherit px-2.5 py-3 text-left align-middle font-normal wrap-anywhere group-not-last:border-b sm:px-4">
                                <template v-if="item.automatic">
                                    <p class="mb-1 text-xs font-medium text-muted">Inventario · {{ kinds[item.type] }} #{{ item.resource_id }}</p>
                                    <p class="text-sm leading-5 font-semibold">{{ resource }}</p>
                                    <p v-if="company" class="mt-1 text-xs leading-5 text-muted">{{ company }}</p>
                                    <TButton size="sm" variant="ghost" class="mt-1 px-1! text-left" aria-haspopup="dialog"
                                        :aria-label="'Cambiar responsables de ' + resource" @click="inventory = { item, resource, company }">
                                        <template #icon><Pencil /></template>Cambiar responsables
                                    </TButton>
                                </template>
                                <template v-else>
                                    <p class="mb-1 text-xs font-medium text-muted">#{{ item.id }} · {{ kinds[item.type] }}</p>
                                    <p class="text-sm leading-5 font-semibold">{{ item.activity }}</p>
                                    <p class="mt-1 text-xs leading-5 text-muted">{{ resource }}<template v-if="company"> · {{ company }}</template></p>
                                    <TButton v-if="!item.ends_at" size="sm" variant="ghost" class="mt-1 px-1! text-left" aria-haspopup="dialog"
                                        :aria-label="'Cambiar responsables de ' + item.activity" @click="editor = { item }">
                                        <template #icon><Pencil /></template>Cambiar responsables
                                    </TButton>
                                    <div v-if="history" class="mt-1 text-xs leading-5 text-muted">
                                        <strong :class="item.ends_at ? 'text-muted' : 'text-brand'">{{ item.ends_at ? 'Anterior' : 'Vigente' }}</strong>
                                        · {{ interval(item) }}
                                    </div>
                                </template>
                                <p v-if="item.inform_all_others" class="mt-1 w-fit rounded-md bg-info-soft px-2 py-1 text-xs font-medium text-info">
                                    I · {{ allOthersLabel }}
                                    <template v-if="item.excluded_position_ids?.length">
                                        · {{ item.excluded_position_ids.length }} {{ item.excluded_position_ids.length === 1 ? 'excepción' : 'excepciones' }}
                                    </template>
                                </p>
                                <p v-else-if="item.informed_position_ids?.length" class="mt-1 text-xs font-medium text-muted">
                                    I · {{ item.informed_position_ids.length }} {{ item.informed_position_ids.length === 1 ? 'cargo específico' : 'cargos específicos' }}
                                </p>
                                <p v-if="conflict" class="mt-1 w-fit rounded-md bg-warning-soft px-2 py-1 text-xs font-semibold text-warning">
                                    Por revisar · R y A coinciden
                                </p>
                                <p v-for="role in pending" :key="role" class="mt-1 text-xs font-semibold text-warning">
                                    {{ roles[role][0] }} · {{ pendingLabel(item, role) }}
                                </p>
                            </th>
                            <td v-for="(cell, index) in cells" :key="matrix.columns[index].id"
                                class="border-l border-line px-1 py-2 group-not-last:border-b">
                                <button v-if="item.inform_all_others && (item.automatic || !item.ends_at) && cell.includes('informed_position_id')"
                                    type="button" :aria-label="'Excluir a ' + matrix.columns[index].name" aria-haspopup="dialog"
                                    :title="'Excluir a ' + matrix.columns[index].name + ' de los informados'"
                                    class="inline-grid size-10 place-items-center rounded-lg hover:ring-2 hover:ring-brand"
                                    @click="exclusion = { item, resource, company, position: matrix.columns[index] }">
                                    <span role="img" :aria-label="roles.informed_position_id"
                                        class="inline-grid size-8 place-items-center rounded-lg bg-info-soft text-sm font-bold text-info">I</span>
                                </button>
                                <div v-else-if="cell.length" class="flex flex-wrap justify-center gap-1">
                                    <span v-for="role in cell" :key="role" role="img" :aria-label="roles[role]" :title="roles[role]" :class="colors[role]"
                                        class="inline-grid size-8 place-items-center rounded-lg text-sm font-bold">{{ roles[role][0] }}</span>
                                </div>
                                <span v-else-if="item.excluded_position_ids?.includes(matrix.columns[index].id)" class="grid gap-0.5 text-xs font-semibold text-warning">
                                    <span aria-hidden="true" class="text-base">—</span>Excluido
                                </span>
                                <span v-else class="text-muted"><span aria-hidden="true">—</span><span class="sr-only">Sin rol</span></span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <ExcludePosition v-if="exclusion" v-bind="exclusion" :positions="data.catalogs.positions" @close="exclusion = undefined" />
        <InventoryRaciEditor v-if="inventory" v-bind="inventory" :positions="data.catalogs.positions" @close="inventory = undefined" />
        <RaciEditor v-if="editor" :data :item="editor.item" :kind @saved="saved" @close="editor = undefined" />
    </section>
</template>
