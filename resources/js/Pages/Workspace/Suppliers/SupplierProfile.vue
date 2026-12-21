<script setup lang="ts">
import { computed, ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { Plus } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import TStatus from '../../../Design/TStatus.vue'
import TField from '../../../Design/TField.vue'
import PositionHint from '../../../Design/PositionHint.vue'
import IdentityDialog from '../../Identity/Shared/IdentityDialog.vue'
import SupplierLegalName from './SupplierLegalName.vue'
import { calendarDate, lookup } from '../types'
import { serviceStatus, supplierLabel, type Supplier, type SupplierService } from './supplierServices'

type Entry = { id: number, name: string }
const props = defineProps<{
    supplier: Supplier
    suppliers: Supplier[]
    services: SupplierService[]
    companies: Entry[]
    manageable: number[]
    positions: Entry[]
    staffed: Record<number, number[]>
    global: boolean
    today: string
}>()
const url = '/inventario/proveedores/' + props.supplier.id
const allowed = computed(() => props.companies.filter(company => props.manageable.includes(company.id)))
const identifying = ref(false)
const identity = useForm({ legal_name: '', trade_name: '', revision: 0 })
function editIdentity() {
    identity.clearErrors()
    identity.legal_name = props.supplier.legal_name ?? ''
    identity.trade_name = props.supplier.trade_name ?? ''
    identity.revision = props.supplier.revision ?? 1
    identifying.value = true
}
function saveIdentity() {
    identity.patch(url, { preserveScroll: true, onSuccess: () => { identifying.value = false } })
}

const editing = ref<SupplierService | null>()
const form = useForm({
    company_ids: [] as number[], contracting_company_id: null as number | null,
    service: '', owner_position_id: null as number | null,
    starts_on: '', ends_on: '', criticality: '', evaluation: '', revision: 0,
})
function editService(item: SupplierService | null) {
    form.clearErrors()
    form.company_ids = item ? [item.company_id] : allowed.value.length === 1 ? [allowed.value[0].id] : []
    form.contracting_company_id = item?.contracting_company_id ?? null
    form.owner_position_id = item?.owner_position_id ?? null
    form.service = item?.service ?? ''
    form.starts_on = item?.starts_on ?? ''
    form.ends_on = item?.ends_on ?? ''
    form.criticality = item?.criticality ?? ''
    form.evaluation = item?.evaluation ?? ''
    form.revision = item?.revision ?? 0
    editing.value = item
}
function saveService() {
    const target = url + '/servicios'
    const options = { preserveScroll: true, onSuccess: () => { editing.value = undefined } }
    if (editing.value) form.patch(target + '/' + editing.value.id, options)
    else form.post(target, options)
}
const status = (service: SupplierService) => serviceStatus(service, props.today)
</script>

<template>
    <div class="grid gap-4 px-3 pb-5">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-soft p-4">
            <dl class="grid min-w-0 flex-1 gap-3 sm:grid-cols-2">
                <div><dt class="ds-label">Razón social</dt><dd>{{ supplier.legal_name || 'Por confirmar' }}</dd></div>
                <div><dt class="ds-label">Nombre de fantasía</dt><dd>{{ supplier.trade_name || 'Por confirmar' }}</dd></div>
                <div v-if="supplier.name !== supplier.legal_name && supplier.name !== supplier.trade_name">
                    <dt class="ds-label">Nombre de origen</dt><dd>{{ supplier.name }}</dd>
                </div>
            </dl>
            <TButton v-if="global" size="sm" variant="secondary" aria-haspopup="dialog" @click="editIdentity">Editar identidad</TButton>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="font-semibold">Servicios por empresa usuaria</h3>
            <TButton v-if="allowed.length" size="sm" aria-haspopup="dialog" @click="editService(null)">
                <template #icon><Plus /></template>Registrar servicio
            </TButton>
        </div>
        <p v-if="!services.length" class="text-sm text-muted">Sin usos registrados en tu alcance. Puedes asociar un servicio antes de contar con el contrato.</p>
        <ul v-else class="divide-y divide-line">
            <li v-for="item in services" :key="item.id" class="grid items-start gap-3 py-4 md:grid-cols-[1.2fr_1fr_1fr_auto]">
                <div class="min-w-0">
                    <p class="font-semibold">{{ item.service }}</p>
                    <p>{{ lookup(companies, item.company_id) }}</p>
                    <p class="text-xs text-muted">Contratante · {{ item.contracting_restricted ? 'Acceso restringido' : item.contracting_company_id ? lookup(companies, item.contracting_company_id) : 'Sin informar' }}</p>
                </div>
                <div class="grid justify-items-start gap-1 text-sm">
                    <TStatus :tone="status(item) === 'Vigente' ? 'success' : 'neutral'">{{ status(item) }}</TStatus>
                    <span class="text-xs text-muted">{{ item.starts_on ? 'Desde ' + calendarDate(item.starts_on) : 'Inicio por confirmar' }} · {{ item.ends_on ? 'Hasta ' + calendarDate(item.ends_on) : 'Sin término informado' }}</span>
                    <span>{{ lookup(positions, item.owner_position_id) }}</span>
                </div>
                <div class="min-w-0 text-sm">
                    <p class="font-medium">Criticidad · {{ item.criticality || 'Por confirmar' }}</p>
                    <p class="whitespace-pre-line text-muted">{{ item.evaluation || 'Sin evaluar' }}</p>
                </div>
                <TButton v-if="manageable.includes(item.company_id) && status(item) !== 'Finalizado'" size="sm" variant="secondary"
                    class="justify-self-start" aria-haspopup="dialog" @click="editService(item)">Editar o cerrar</TButton>
            </li>
        </ul>
    </div>

    <IdentityDialog v-if="identifying" title="Identidad del proveedor" submit="Guardar identidad" :busy="identity.processing"
        :disabled="!identity.legal_name.trim() && !identity.trade_name.trim()" :errors="identity.errors" @save="saveIdentity" @close="identifying = false">
        <p class="text-muted">Los cambios se aplican a todas las empresas que comparten esta ficha.</p>
        <SupplierLegalName v-model="identity.legal_name" :suppliers :current-id="supplier.id" />
        <TField v-model="identity.trade_name" label="Nombre de fantasía" maxlength="180" />
    </IdentityDialog>

    <IdentityDialog v-if="editing !== undefined" :title="editing ? 'Editar servicio' : 'Registrar servicio'" submit="Guardar servicio"
        :busy="form.processing" :disabled="!form.company_ids.length || !positions.length" :errors="form.errors"
        @save="saveService" @close="editing = undefined">
        <p class="font-semibold">{{ supplierLabel(supplier) }}</p>
        <TField v-model="form.service" label="Servicio provisto" required maxlength="255" />
        <p v-if="editing">Empresa usuaria · {{ lookup(companies, editing.company_id) }}</p>
        <fieldset v-else class="min-w-0 rounded-lg bg-soft p-3">
            <legend class="font-semibold">Empresas usuarias</legend>
            <div v-if="allowed.length > 1" class="mb-2 flex flex-wrap items-center justify-between gap-2 text-xs">
                <span>{{ form.company_ids.length }} de {{ allowed.length }} seleccionadas</span>
                <button type="button" class="font-semibold text-brand hover:underline"
                    @click="form.company_ids = form.company_ids.length === allowed.length ? [] : allowed.map(c => c.id)">
                    {{ form.company_ids.length === allowed.length ? 'Quitar selección' : 'Seleccionar todas' }}
                </button>
            </div>
            <div class="grid max-h-40 gap-1 overflow-auto sm:grid-cols-2">
                <label v-for="company in allowed" :key="company.id" class="flex items-center gap-2 py-1">
                    <input v-model="form.company_ids" type="checkbox" :value="company.id" class="shrink-0 accent-brand" />{{ company.name }}
                </label>
            </div>
            <p class="mt-2 text-xs text-muted">Cada empresa tendrá su propio responsable, vigencia y evaluación. Puedes ajustarlos por separado.</p>
        </fieldset>
        <div class="grid min-w-0 gap-4 sm:grid-cols-2">
            <label class="grid min-w-0 gap-1.5 font-medium">Empresa contratante
                <select v-model="form.contracting_company_id" class="ds-input w-full" :disabled="editing?.contracting_restricted || (!!editing?.contracting_company_id && !manageable.includes(editing.contracting_company_id))">
                    <option :value="null">{{ editing?.contracting_restricted ? 'Acceso restringido' : 'Sin confirmar' }}</option>
                    <option v-for="company in companies.filter(c => manageable.includes(c.id) || c.id === editing?.contracting_company_id)" :key="company.id" :value="company.id">{{ company.name }}</option>
                </select>
            </label>
            <label class="grid min-w-0 gap-1.5 font-medium">Responsable (cargo)
                <select v-model="form.owner_position_id" required class="ds-input w-full">
                    <option :value="null" disabled>Seleccionar</option>
                    <option v-for="position in positions" :key="position.id" :value="position.id">{{ position.name }}</option>
                </select>
            </label>
            <label class="grid min-w-0 gap-1.5 font-medium">Inicio
                <input v-model="form.starts_on" type="date" class="ds-input min-w-0 w-full" />
            </label>
            <label class="grid min-w-0 gap-1.5 font-medium">Término
                <input v-model="form.ends_on" type="date" class="ds-input min-w-0 w-full" :min="form.starts_on || undefined" />
            </label>
        </div>
        <p v-if="editing" class="text-xs text-muted">Para cerrar el servicio en esta empresa, indica su último día de uso. Al finalizar, la relación quedará en el historial.</p>
        <PositionHint :positions :staffed :position-id="form.owner_position_id" :company-id="form.company_ids.length === 1 ? form.company_ids[0] : null" />
        <TField v-model="form.criticality" label="Criticidad" maxlength="255" />
        <label class="grid gap-1.5 font-medium">Evaluación del servicio
            <textarea v-model="form.evaluation" class="ds-input min-h-20 py-2" maxlength="4000" placeholder="Deja en blanco si la evaluación está pendiente." />
        </label>
    </IdentityDialog>
</template>
