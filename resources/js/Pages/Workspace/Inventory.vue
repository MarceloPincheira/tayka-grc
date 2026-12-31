<script setup lang="ts">
import { allowedCompanies } from './scopedPermissions'
import ContextPanel from './Operations/ContextPanel.vue'
import AssetDraft from './Inventory/AssetDraft.vue'
import AssetCodingEditor from './Inventory/AssetCodingEditor.vue'
import DependencyEditor from './Inventory/DependencyEditor.vue'
import WorkDialog from '../Compliance/Shared/WorkDialog.vue'
import Batch from './Inventory/Batch.vue'
import { filterPeople, type PersonAsset } from './Inventory/people'
import SavedViews from './Inventory/SavedViews.vue'
import History from './Shared/History.vue'
import { scopeFrom, useSavedSort, type Options } from './Shared/space'
import { computed, ref, nextTick, watch } from 'vue'
import { Link, router, useForm, usePage } from '@inertiajs/vue3'
import { CirclePlus, GitFork, ArrowRight, ChevronRight, Search, X } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TStatus from '../../Design/TStatus.vue'
import TField from '../../Design/TField.vue'
import TSortHeader from '../../Design/TSortHeader.vue'
import { useTableSort } from '../../Design/tableSort'
import PositionHint from '../../Design/PositionHint.vue'
import DocumentLink from '../Compliance/Documents/DocumentLink.vue'
import { inventorySections, partyField, type NavigationAccess } from '../../navigation'
import PageTitle from './Shared/PageTitle.vue'
import IdentityDialog from '../Identity/Shared/IdentityDialog.vue'
import { clientFieldGroups, clientFields, editDraft, editTitle, inventoryHeading as heading, positionConflict, type AssetCoding, type InventoryEdge } from './Inventory/inventoryEditor'
import SupplierProfile from './Suppliers/SupplierProfile.vue'
import SupplierLegalName from './Suppliers/SupplierLegalName.vue'
import { supplierFields, supplierLabel, supplierOption, supplierMatches, supplierPositions, serviceSummary, type SupplierService } from './Suppliers/supplierServices'
import { calendarDate, lookup, searchText, type Company } from './types'

type Named={id:number;name:string}
type InventoryItem=Named & Record<string,string|number> & {evidence_ids?: number[]}
type InventoryListEntry = { key: string; name: string } & (
    { person: PersonAsset; record?: never } | { record: InventoryItem; person?: never }
)
type GraphNode={company_id:number|null;owner_position_id?:number|null;custodian_position_id?:number|null;name:string}
const props=defineProps<{
    companies:Company[];rows:Record<string, InventoryItem[]>; manageable:number[];global:boolean; inventoryPermissions?:Record<string,number[]>
    peopleAssets?:PersonAsset[]
    assetOptions: { sensitivity: string[]; criticality: string[] }
    assetCodings: AssetCoding[]
    positions:Named[];staffed:Record<number,number[]>
    supplierServices:SupplierService[];today:string
    nodes:Record<string,GraphNode>;edges:InventoryEdge[];versions:(Named & {company_id:number;previewable:boolean})[]
    origin?:string; impact:{key:string;name:string;path:string[]}[]
}>()
const types:Record<string,string>={assets:'Activos',services:'Servicios',processes:'Procesos',suppliers:'Proveedores',contracts:'Contratos',clients:'Clientes',integrations:'Integraciones'}
const names:Record<string,string>={name:'Nombre',company_id:'Empresa',owner_position_id:'Propietario (cargo)',custodian_position_id:'Custodio (cargo)',kind:'Tipo',sensitivity:'Sensibilidad',criticality:'Criticidad',supplier_id:'Proveedor',service:'Servicio contratado',evaluation:'Evaluación',starts_on:'Inicio',ends_on:'Término',document_version_id:'Evidencia',client_id:'Cliente',service_id:'Servicio',api:'API',environment:'Entorno',permissions:'Permisos',data:'Datos expuestos',operations:'Operaciones',...Object.fromEntries(clientFields.map(({key,label}) => [key,label]))}
const base=['company_id','name','owner_position_id']
const fields:Record<string,string[]>={
    assets:[...base,'custodian_position_id','kind','sensitivity','criticality'],services:base,processes:[...base,'custodian_position_id'],suppliers:supplierFields,clients:clientFields.map(field => field.key),
    contracts:['company_id','supplier_id','service','service_id','owner_position_id','criticality','starts_on','ends_on','evaluation','document_version_id'],
    integrations:['company_id','client_id','service_id','api','environment','data','operations','permissions']
}
const page = usePage<{auth: NavigationAccess}>()
const operationsQuery = computed(() => new URL(page.url, window.location.origin).searchParams)
const sgsiGroup = computed(() => page.props.auth.sgsiGroup)
const initial = props.origin?.split(':')[0] ?? new URL(page.url, window.location.origin).searchParams.get('tab') ?? ''
const allowedTypes = computed(() => page.props.auth.inventoryTypes)
const inventory = computed(() => inventorySections('assets', allowedTypes.value))
const partners = computed(() => inventorySections('contracts', allowedTypes.value))
const canViewServices = computed(() => allowedTypes.value.includes('services'))
const canOpenInitial = [...inventory.value, ...partners.value].includes(initial) || (initial === 'services' && canViewServices.value)
const tab = ref(canOpenInitial ? initial : inventory.value[0] ?? (canViewServices.value ? 'services' : partners.value[0] ?? 'assets'))
const thirdParty = computed(() => partners.value.includes(tab.value))
const categories = computed(() => thirdParty.value ? partners.value : inventory.value)
const search = ref('')
const company = ref(tab.value === 'clients' ? '' : String(scopeFrom(page.url).company ?? ''))
const showCompany=ref(true)
const selected=ref<number[]>([])
watch([company,search,tab],()=>{ selected.value=[] })
function applyView(options:Options) {
    company.value=String(options.company??'')
    search.value=options.search??''
    showCompany.value=options.detail
    sort.value=options.sort??''
}
const hasCompany = computed(() => fields[tab.value].includes('company_id'))
const addTitle: Record<string,string> = {
    assets:'Nuevo activo', services:'Nuevo servicio', processes:'Nuevo proceso', suppliers:'Nuevo proveedor',
    contracts:'Nuevo contrato', clients:'Nuevo cliente', integrations:'Nueva integración',
}
const editing = ref<{ id: number, version: number | string, context: string, draft: Record<string, string> }>()
const listTitle = ref<HTMLElement>()
const impactTitle=ref<HTMLElement>()
const dependencyEditor = ref<InventoryEdge | null>()
const closing=ref<number>()
const servicesBySupplier = computed(() => {
    const grouped = new Map<number, SupplierService[]>()
    for (const row of props.supplierServices) {
        if (company.value && row.company_id !== Number(company.value)) continue
        if (!grouped.has(row.supplier_id)) grouped.set(row.supplier_id, [])
        grouped.get(row.supplier_id)!.push(row)
    }
    return grouped
})
function servicesOf(id: number) {
    return servicesBySupplier.value.get(id) ?? []
}
function serviceCount(id: number) {
    const { services, companies, pending } = serviceSummary(servicesOf(id), props.today)
    if (!services) return servicesOf(id).length ? 'Solo historial' : 'Sin servicios registrados'
    return services + (services === 1 ? ' servicio' : ' servicios') + ' · ' + companies + (companies === 1 ? ' empresa' : ' empresas')
        + (pending ? ' · ' + pending + ' sin evaluar' : '')
}
async function editEnd(row: InventoryItem, event: MouseEvent) {
    const record = (event.currentTarget as HTMLElement).closest('details')
    closing.value = row.id
    assigning.value = attaching.value = undefined
    end.resetAndClearErrors()
    await nextTick()
    record?.querySelector<HTMLInputElement>('input[type=date]')?.focus()
}
async function finishEnd(record: HTMLDetailsElement | null, saved: boolean) {
    closing.value = undefined
    end.resetAndClearErrors()
    await nextTick()
    const target = saved ? record?.querySelector('summary') : record?.querySelector<HTMLButtonElement>('[data-term]')
    target?.focus()
    target?.scrollIntoView({ block: 'nearest' })
}
function saveEnd(row: InventoryItem, event: Event) {
    const record = (event.currentTarget as HTMLElement).closest('details')
    end.post('/contratos/' + row.id + '/terminar', {
        preserveScroll: true,
        onSuccess: () => finishEnd(record, true),
    })
}
const assigning=ref<number>()
const attaching=ref<number>()
// El valor inicial vacío no implica la retirada explícita (null).
const roleChange=useForm({field:'owner_position_id',previous_id:null as number|null,new_id:'' as number|null|''})
const evidence=useForm({version_id:null as number|null})
const isPosition=(field:string)=>field==='owner_position_id' || field==='custodian_position_id'
const candidates=computed(()=>props.positions.filter(item=>item.id!==roleChange.previous_id))
const permitted = (operation: string) => allowedCompanies(props.manageable, props.inventoryPermissions, operation)
const corporate = (operation: string) => props.global || !!props.inventoryPermissions?.[operation]?.length
function editable(row:InventoryItem, operation = 'reassign') {
    return ['assets','services','processes','contracts'].includes(tab.value)
        && permitted(tab.value+'.'+operation).includes(Number(row.company_id))
        && (tab.value!=='contracts'||contractStatus(row)!=='Finalizado')
}
function assign(row:InventoryItem,field:string) {
    closing.value=attaching.value=undefined
    assigning.value=row.id
    roleChange.clearErrors()
    roleChange.field=field
    roleChange.previous_id=Number(row[field])||null
    roleChange.new_id=''
}
function attach(row:InventoryItem) {
    closing.value=assigning.value=undefined
    attaching.value=row.id
    evidence.reset()
    evidence.clearErrors()
}
function choices(row:InventoryItem) {
    return props.versions.filter(v=>v.company_id===row.company_id&&!row.evidence_ids?.includes(v.id))
}
const linkable=computed(()=>Object.keys(props.nodes).filter(key=>{
    const company=props.nodes[key].company_id
    return company ? permitted('inventory.link').includes(company) : props.global
}))
const dependencyChoices = computed(() => linkable.value.filter(id => id !== props.origin)
    .map(id => ({ id, name: nodeName(id) })))
const directEdges = computed(() => {
    const edges = new Map<string, InventoryEdge[]>()
    if (!props.origin) return edges
    for (const edge of props.edges) {
        const other = edge.source === props.origin ? edge.target : edge.target === props.origin ? edge.source : undefined
        if (!other) continue
        const group = edges.get(other) ?? []
        group.push(edge)
        edges.set(other, group)
    }
    return edges
})

function title(field:string){
    if (field==='service_id' && tab.value==='contracts') return 'Servicio del inventario (opcional)'
    if (field==='owner_position_id' && !['assets','processes','suppliers'].includes(tab.value)) return 'Responsable (cargo)'
    return names[field]
}
function optional(field:string){
    return field==='document_version_id' || (field==='service_id' && tab.value==='contracts')
        || (field==='custodian_position_id' && tab.value==='processes')
}
function contractStatus(item:InventoryItem){
    if(String(item.starts_on)>props.today) return 'Programado'
    return item.ends_on && String(item.ends_on)<props.today ? 'Finalizado' : 'Vigente'
}
const active=ref(false)
const form=useForm({ fields: Object.fromEntries([...Object.keys(names), 'legal_name', 'trade_name'].map(key=>[key,''])) as Record<string,string> })
const codingCatalogOpen = ref(false)
const codingEditor = ref<AssetCoding | null>()
const codingForAsset = ref(false)
const prefixes = computed(() => new Map(props.assetCodings.map(coding => [coding.name, coding.prefix])))
const selectableCodings = computed(() => props.assetCodings.filter(coding => coding.active))
const previousUnavailableKind = computed(() => {
    const kind = editing.value?.draft.kind
    return kind && !selectableCodings.value.some(coding => coding.name === kind) ? kind : undefined
})
const assetPrefix = computed(() => prefixes.value.get(form.fields.kind))
function editCoding(coding: AssetCoding | null, selectForAsset = false) {
    codingForAsset.value = selectForAsset
    codingEditor.value = coding
}
function codingSaved(name: string) {
    if (codingForAsset.value) form.fields.kind = name
    codingEditor.value = undefined
}
const assetCodePreview = computed(() => {
    if (!assetPrefix.value) return ''
    const row = editing.value
    return row ? assetPrefix.value + '-' + String(row.id).padStart(4, '0') : assetPrefix.value + '-'
})
function previousAssetLevel(field: 'sensitivity' | 'criticality') {
    const previous = editing.value?.draft[field]
    return previous && !props.assetOptions[field].includes(previous) ? previous : undefined
}
const supplierChoices = computed(() => props.rows.suppliers.map(supplier => ({ id: supplier.id, name: supplierOption(supplier) })))
const end=useForm({ends_on:''})
const creatable = computed(() => permitted(tab.value+'.create'))
const canCreate=computed(()=>['suppliers','clients'].includes(tab.value)?corporate(tab.value+'.create'):creatable.value.length>0)
const missingPositions=computed(()=>!editing.value && tab.value!=='suppliers' && fields[tab.value].includes('owner_position_id') && !props.positions.length)
const options=computed<Record<string,Named[]>>(()=>({
    owner_position_id:props.positions,custodian_position_id:props.positions,company_id:props.companies,
    client_id:props.rows.clients,supplier_id:supplierChoices.value,
    service_id:props.rows.services,document_version_id:props.versions,
}))
function available(field:string){
    const entries=options.value[field]
    if(field==='company_id')return entries.filter(item=>creatable.value.includes(item.id))
    if(['service_id','document_version_id'].includes(field))return entries.filter(row=>Number((row as Named & {company_id:number}).company_id)===Number(form.fields.company_id))
    return entries
}
const prerequisite = computed(() => {
    if (editing.value) return ''
    if (tab.value === 'contracts' && !props.rows.suppliers.length) {
        return props.global ? 'Crea un proveedor en Proveedores antes de registrar el contrato.' : 'Solicita el alta de un proveedor al responsable del inventario del grupo.'
    }
    if (tab.value === 'integrations') {
        if (!props.rows.clients.length) return props.global ? 'Crea un cliente en Clientes antes de registrar la integración.' : 'Solicita el alta de un cliente al responsable del inventario del grupo.'
        if (form.fields.company_id && !available('service_id').length) return 'La empresa elegida no tiene servicios disponibles para vincular.'
    }
    return ''
})
function openCategory(key: string) {
    if (key === tab.value && !props.origin) return
    switchTab(key)
    router.replace({
        url: '/inventario?tab=' + key, preserveState: true, preserveScroll: true,
        props: current => ({ ...current, origin: null, impact: [], success: null, errors: {} }),
    })
}
function closeForm() {
    active.value = false
    editing.value = undefined
    dependencyEditor.value = undefined
    form.resetAndClearErrors()
}
function createRecord() {
    closing.value = assigning.value = attaching.value = undefined
    if (company.value && creatable.value.includes(Number(company.value))) form.fields.company_id = company.value
    const relation = partyField(tab.value)
    if (relation && related.value) form.fields[relation] = String(linkedParty.value)
    active.value = true
}
function editRecord(row: Record<string, unknown>, context: string) {
    closing.value = assigning.value = attaching.value = undefined
    const supplier = tab.value === 'suppliers'
    const draft = editDraft(tab.value, row)
    editing.value = {
        id: Number(row.id), version: supplier ? Number(row.revision) : String(row.edit_version), context, draft,
    }
    Object.assign(form.fields, draft)
    active.value = true
}
const formFields = computed(() => editing.value ? Object.keys(editing.value.draft)
    : fields[tab.value].filter(key => !missingPositions.value || !isPosition(key)))
const submitLabel = computed(() => !editing.value ? 'Guardar registro' : tab.value === 'suppliers' ? 'Guardar identidad' : 'Guardar cambios')
const changes = computed(() => Object.fromEntries(formFields.value
    .filter(key => editing.value?.draft[key] !== form.fields[key]).map(key => [key, form.fields[key] || null])))
const originalNameOnly = computed(() => editing.value && !editing.value.draft.legal_name && !editing.value.draft.trade_name)
const missingSupplierName = computed(() => !originalNameOnly.value && !form.fields.legal_name.trim() && !form.fields.trade_name.trim())
const roleWarning = 'El propietario y el custodio deben ocupar cargos distintos. Cambia uno de los cargos.'
const conflictingRoles = computed(() => formFields.value.includes('custodian_position_id') &&
    positionConflict(form.fields.owner_position_id, form.fields.custodian_position_id, editing.value?.draft))
const disabled = computed(() => conflictingRoles.value || missingPositions.value || !!prerequisite.value || (!!editing.value &&
    (!Object.keys(changes.value).length || (tab.value === 'suppliers' && missingSupplierName.value))))
function switchTab(key:string){
    sort.value=''
    showCompany.value=true
    linkedParty.value = 0
    search.value = company.value = ''
    closing.value=assigning.value=attaching.value=undefined
    tab.value=key
    closeForm()
}
function save() {
    const options = {
        preserveScroll: true,
        onSuccess: async () => {
            closeForm()
            await nextTick()
            if (document.activeElement === document.body) listTitle.value?.focus({ preventScroll: true })
        },
    }
    const row = editing.value
    if (!row) {
        form.transform(() => changes.value).post('/inventario/' + tab.value, options)
    } else if (tab.value === 'suppliers') {
        const identity = 'legal_name' in changes.value || 'trade_name' in changes.value
            ? { legal_name: form.fields.legal_name.trim() || null, trade_name: form.fields.trade_name.trim() || null }
            : {}
        form.transform(() => ({ ...changes.value, ...identity, revision: row.version }))
            .patch('/inventario/proveedores/' + row.id, options)
    } else {
        form.transform(() => ({ edit_version: row.version, fields: changes.value }))
            .patch('/inventario/' + tab.value + '/' + row.id, options)
    }
}
function nodeName(key:string){
    const node=props.nodes[key]
    const [type,id]=key.split(':')
    return [types[type]+' #'+id,node.name,node.company_id ? lookup(props.companies,node.company_id) : null].filter(Boolean).join(' · ')
}
function owner(key:string){
    const node=props.nodes[key]
    if (!('owner_position_id' in node)) return ''
    const position=(id?:number|null)=>id ? lookup(props.positions,id) : 'Pendiente de asignar cargo'
    if ('custodian_position_id' in node) {
        return 'Propietario · '+position(node.owner_position_id)+' · Custodio · '+position(node.custodian_position_id)
    }
    return 'Responsable · '+position(node.owner_position_id)
}
function explore(key:string){
    router.get('/inventario',{impact:key},{preserveState:true,preserveScroll:true,onSuccess:async()=>{
        switchTab(key.split(':')[0])
        await nextTick()
        impactTitle.value?.focus()
        impactTitle.value?.scrollIntoView({block:'center'})
    }})
}
const positionsById = computed(() => new Map(props.positions.map(p => [p.id, p.name])))
const companyById = computed(() => new Map(props.companies.map(c => [c.id, c.name])))
const parties = computed(() => new Map(
    (tab.value === 'contracts' ? supplierChoices.value : props.rows.clients).map(p => [p.id, p.name]),
))
const party = (row: InventoryItem) => parties.value.get(Number(row.supplier_id ?? row.client_id))
const linkedParty = ref(Number(new URL(page.url, window.location.origin).searchParams.get('party')))
const related = computed(() => ['contracts','integrations'].includes(tab.value) && parties.value.get(linkedParty.value))
function clearRelated() {
    linkedParty.value = 0
    router.replace({url:'/inventario?tab='+tab.value, preserveState:true, preserveScroll:true})
}
const term = computed(() => searchText(search.value))
const entries = computed(() => props.rows[tab.value] ?? [])
const editingItem = computed(() => editing.value && entries.value.find(row => row.id === editing.value?.id))
const assigningItem = computed(() => assigning.value !== undefined ? entries.value.find(row => row.id === assigning.value && editable(row)) : undefined)
const canRemoveCustody = computed(() => tab.value === 'processes' && roleChange.field === 'custodian_position_id' && roleChange.previous_id !== null)
const conflictingReassignment = computed(() => positionConflict(
    roleChange.field === 'owner_position_id' ? roleChange.new_id : assigningItem.value?.owner_position_id,
    roleChange.field === 'custodian_position_id' ? roleChange.new_id : assigningItem.value?.custodian_position_id,
))
const canReassign = computed(() => !conflictingReassignment.value &&
    (roleChange.new_id === null ? canRemoveCustody.value : roleChange.new_id !== ''))
function reassign() {
    if (!assigning.value || !canReassign.value) return
    roleChange.post('/inventario/'+tab.value+'/'+assigning.value+'/reasignar', {
        preserveScroll: true,
        onSuccess: () => { assigning.value = undefined },
    })
}
const clientIntegrationCounts = computed(() => {
    const counts = new Map<number, number>()
    for (const integration of props.rows.integrations) {
        const id = Number(integration.client_id)
        counts.set(id, (counts.get(id) ?? 0) + 1)
    }
    return counts
})
const matchingRecords = computed(() => entries.value.filter(row => {
    if (tab.value === 'suppliers') {
        const services = servicesOf(row.id)
        if (company.value && !services.length) return false
        return !term.value || supplierMatches(row, term.value, positionsById.value) || services.some(item => searchText(item.service).includes(term.value))
    }
    if (related.value && Number(row.supplier_id ?? row.client_id) !== linkedParty.value) return false
    if (hasCompany.value && company.value && Number(company.value) !== row.company_id) return false
    return !term.value || searchText([heading(tab.value,row), row.code, '#' + row.id, companyById.value.get(Number(row.company_id)),
        positionsById.value.get(Number(row.owner_position_id)), positionsById.value.get(Number(row.custodian_position_id)),
        party(row), row.criticality, row.environment, row.kind, row.legal_name, row.tax_id].join(' ')).includes(term.value)
}))
const people = computed(() => tab.value === 'assets' ? props.peopleAssets ?? [] : [])
const matchingRows = computed<InventoryListEntry[]>(() => {
    const personRows = filterPeople(people.value, company.value, search.value, companyById.value).map(person => ({
        name: person.name,
        key: 'person:' + person.person_id + ':' + person.company_id,
        person,
    }))
    const registeredRows = matchingRecords.value.map(record => ({
        name: heading(tab.value, record),
        key: tab.value + ':' + record.id,
        record,
    }))
    return [...registeredRows, ...personRows]
})
const order = useTableSort(() => matchingRows.value, {
    record: entry => entry.name,
    company: ({ person, record }) => companyById.value.get(person ? person.company_id : Number(record.company_id)),
    contact: ({ person, record }) => {
        if (person) return person.positions.join(' · ')
        if (tab.value === 'integrations') return party(record)
        return positionsById.value.get(Number(record.owner_position_id)) ?? 'Sin asignar'
    },
    dimension: ({ record }) => {
        if (!record) return null
        if (tab.value === 'contracts') return [contractStatus(record), record.ends_on]
        if (tab.value === 'processes') return positionsById.value.get(Number(record.custodian_position_id)) ?? 'Sin asignar'
        return record.criticality ?? record.environment
    },
    connections: ({ record }) => {
        if (!record) return null
        if (tab.value === 'clients') return clientIntegrationCounts.value.get(record.id) ?? 0
        const { services, companies, pending } = serviceSummary(servicesOf(record.id), props.today)
        return [services, companies, pending]
    },
    actions: ({ record, name }) => record && canEdit(record) ? 'Editar ' + name : null,
})
const canEdit = (row: InventoryItem) => !!row.edit_version || (tab.value === 'suppliers' && corporate('suppliers.update'))
const total = computed(() => entries.value.length + people.value.length)
const count = computed(() => matchingRows.value.length)
const contactHeading = computed(() => {
    if (tab.value === 'processes') return 'Propietario'
    if (tab.value === 'assets') return people.value.length ? 'Propietario o cargo vigente' : 'Propietario'
    return tab.value === 'integrations' ? 'Cliente' : 'Responsable'
})
const dimension = computed(() => tab.value === 'contracts' ? 'Estado' : tab.value === 'integrations' ? 'Entorno' : tab.value === 'assets' ? 'Criticidad' : tab.value === 'processes' ? 'Custodio' : '')
const sortColumns = computed(() => {
    const labels: Record<string, string> = {}
    if (showCompany.value) labels.company = 'Empresa'
    labels.contact = contactHeading.value
    if (dimension.value) labels.dimension = dimension.value
    if (canCreate.value) labels.actions = 'Acciones'
    return labels
})
const sort = useSavedSort(order, () => sortColumns.value)
watch(sortColumns, labels => {
    const key = order.active.value
    if (hasCompany.value && key && key !== 'record' && !Object.hasOwn(labels, key)) order.reset()
})
const columns = computed(() => !hasCompany.value ? '' : !showCompany.value
    ? dimension.value ? 'md:grid-cols-[2fr_1fr_1fr]' : 'md:grid-cols-[2fr_1fr]'
    : dimension.value
    ? 'md:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)_minmax(0,1fr)_minmax(0,.8fr)]'
    : 'md:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)_minmax(0,1fr)]')
</script>
<template>
<PageTitle :title="thirdParty ? 'Terceros' : 'Inventario'"
    :description="[sgsiGroup, thirdParty ? 'Relaciones comerciales, servicios contratados e integraciones.' : 'Activos, procesos y sus dependencias.'].filter(Boolean).join(' · ')">
    <div class="flex flex-wrap items-center gap-2">
        <TButton v-if="tab==='assets' && corporate('inventory.coding')" variant="secondary" aria-haspopup="dialog" @click="codingCatalogOpen=true">Codificaciones</TButton>
        <TButton v-if="canCreate" aria-haspopup="dialog" @click="createRecord">
            <template #icon><CirclePlus/></template>{{ tab === 'clients' ? 'Nuevo cliente' : 'Nuevo registro' }}
        </TButton>
    </div>
</PageTitle>
<nav :aria-label="thirdParty ? 'Registros de terceros' : 'Categorías del inventario'" class="mb-5 flex flex-wrap gap-x-5 border-b border-line">
    <button v-for="key in categories" :key="key" :disabled="form.processing" @click="openCategory(key)" :aria-pressed="tab===key"
        class="border-b-2 border-transparent py-3 font-semibold text-muted hover:text-ink aria-pressed:border-brand aria-pressed:text-brand">{{ types[key] }}</button>
    <Link v-if="thirdParty && page.props.auth.nav.includes('/terceros')" href="/terceros"
        class="ml-auto flex items-center gap-1 py-3 font-semibold text-brand hover:underline">Debida diligencia <ArrowRight :size="15" aria-hidden="true"/></Link>
</nav>
<div class="grid min-w-0 gap-5 wrap-anywhere">
    <div v-if="related" class="flex flex-wrap items-center gap-3">
        <strong>{{ related }}</strong>
        <TButton variant="ghost" size="sm" @click="clearRelated">Quitar filtro <X :size="14" aria-hidden="true"/></TButton>
    </div>
    <IdentityDialog v-if="active" :title="editing ? editTitle[tab] : addTitle[tab]" :submit="submitLabel"
        :busy="form.processing" :disabled :errors="form.errors" @save="save" @close="closeForm">
        <AssetDraft v-if="editing && tab==='assets'" :key="editing.id" :id="editing.id" :version="String(editing.version)" :original="editing.draft" :fields="form.fields" @restore="Object.assign(form.fields,$event)" />
        <div v-if="editing" class="grid gap-1 rounded-lg bg-soft p-3">
            <p class="font-semibold">{{ editing.context }}</p>
            <p v-if="['suppliers','clients'].includes(tab)" class="text-sm text-muted">Los cambios se aplican a todas las empresas que comparten esta ficha.</p>
            <p v-else-if="tab==='contracts'" class="text-sm text-muted">Para vincular evidencia o registrar el término, abre la ficha del contrato.</p>
        </div>
        <p v-if="prerequisite" role="status" class="mb-4 rounded-lg bg-warning-soft p-3 text-warning">{{ prerequisite }}</p>
        <PositionHint v-if="missingPositions" :positions :staffed/>
        <div v-if="tab === 'suppliers'" class="grid gap-4 sm:grid-cols-2">
            <p v-if="originalNameOnly" class="text-muted sm:col-span-full">Puedes conservar el nombre de origen y completar los cargos por separado.</p>
            <p v-else class="text-muted sm:col-span-full">Completa al menos uno de los dos nombres. Puedes confirmar el otro más adelante.</p>
            <SupplierLegalName v-model="form.fields.legal_name" :suppliers="rows.suppliers" :current-id="editing?.id" :required="missingSupplierName" />
            <TField v-model="form.fields.trade_name" label="Nombre de fantasía" maxlength="180" />
            <fieldset class="grid min-w-0 gap-3 sm:col-span-full sm:grid-cols-2">
                <legend class="mb-2 w-full border-b border-line pb-2 font-semibold">Cargos del proveedor</legend>
                <p class="text-sm text-muted sm:col-span-full">Ambos son opcionales. Cada servicio y contrato conserva su propio responsable.</p>
                <label v-for="field in supplierPositions" :key="field" class="grid min-w-0 gap-1.5 font-medium">
                    {{ names[field] }}
                    <select v-model="form.fields[field]" :name="field" class="ds-input min-w-0" :disabled="!positions.length">
                        <option value="">Sin asignar</option>
                        <option v-for="position in positions" :key="position.id" :value="String(position.id)">{{ position.name }}</option>
                    </select>
                </label>
                <PositionHint v-if="!positions.length" class="sm:col-span-full" :positions :staffed />
            </fieldset>
        </div>
        <div v-else-if="tab === 'clients'" class="grid gap-5">
            <fieldset v-for="group in clientFieldGroups" :key="group.legend" class="grid min-w-0 gap-3 sm:grid-cols-2">
                <legend class="mb-3 w-full border-b border-line pb-2 font-semibold">{{ group.legend }}</legend>
                <TField v-for="field in group.fields" :key="field.key" v-model="form.fields[field.key]" :label="field.label"
                    :type="field.key === 'contact_email' ? 'email' : 'text'" :inputmode="field.key === 'contact_phone' ? 'tel' : undefined"
                    :required="field.key === 'name'" :maxlength="field.max"
                    :error="(form.errors as Record<string, string>)[editing ? 'fields.' + field.key : field.key]" />
            </fieldset>
        </div>
        <div v-else class="grid gap-4" :class="{'sm:grid-cols-2':formFields.length>1}">
            <template v-for="k in formFields" :key="k">
                <div v-if="options[k]" class="grid min-w-0 gap-1.5 self-start">
                    <label class="grid min-w-0 gap-1.5 font-medium">{{ title(k) }}
                        <select v-model="form.fields[k]" :name="k" class="ds-input min-w-0" :disabled="(k==='service_id' || k==='document_version_id') && !form.fields.company_id" :required="!optional(k)" @change="k==='company_id' && (form.fields.service_id=form.fields.document_version_id='')">
                            <option v-if="(k==='service_id' || k==='document_version_id') && !form.fields.company_id" value="">Selecciona la empresa primero</option>
                            <option v-else-if="k==='custodian_position_id' && tab==='processes'" value="">Sin asignar (opcional)</option>
                            <option v-else value="">{{ optional(k)?(k==='document_version_id'?'Sin evidencia':'Sin vínculo'):'Seleccionar' }}</option>
                            <option v-for="o in available(k)" :key="o.id" :value="o.id">{{ o.name }}</option>
                        </select>
                    </label>
                    <PositionHint v-if="isPosition(k)" :positions :staffed :company-id="form.fields.company_id" :position-id="form.fields[k]"/>
                    <a v-if="k==='service_id' && canViewServices"
                        :href="'/inventario?tab=services' + (form.fields.company_id ? '&company=' + encodeURIComponent(form.fields.company_id) : '')"
                        target="_blank" rel="noopener" class="w-fit text-sm font-medium text-brand underline">
                        Abrir servicios vinculados en otra pestaña
                    </a>
                </div>
                <div v-else-if="k==='kind'" class="grid min-w-0 gap-1.5 self-start">
                    <label class="grid gap-1.5 font-medium">
                        Tipo
                        <select v-model="form.fields.kind" class="ds-input" aria-describedby="asset-code-help" :required="!editing || !!editing.draft.kind">
                            <option value="">Selecciona el tipo</option>
                            <option v-if="previousUnavailableKind" :value="previousUnavailableKind">{{ previousUnavailableKind }}</option>
                            <option v-for="coding in selectableCodings" :key="coding.id" :value="coding.name">{{ coding.name }}</option>
                        </select>
                    </label>
                    <p id="asset-code-help" class="text-sm text-muted" aria-live="polite">
                        <template v-if="editing && assetCodePreview">Código del activo · <strong>{{ assetCodePreview }}</strong></template>
                        <template v-else-if="assetCodePreview">Prefijo <strong>{{ assetCodePreview }}</strong>. El código se completa al guardar.</template>
                        <template v-else-if="editingItem?.code">Código del activo · <strong>{{ editingItem.code }}</strong></template>
                        <template v-else>El tipo determina el prefijo del código.</template>
                    </p>
                    <TButton v-if="global" size="sm" variant="ghost" class="justify-self-start" aria-haspopup="dialog"
                        :disabled="form.processing" @click="editCoding(null, true)">Nueva codificación</TButton>
                </div>
                <label v-else-if="tab==='assets' && (k==='sensitivity' || k==='criticality')" class="grid min-w-0 gap-1.5 self-start font-medium">
                    {{ names[k] }}
                    <select v-model="form.fields[k]" :name="k" class="ds-input min-w-0" :required="!editing || !!editing.draft[k]">
                        <option value="">Selecciona un nivel</option>
                        <option v-if="previousAssetLevel(k)" :value="previousAssetLevel(k)">{{ previousAssetLevel(k) }}</option>
                        <option v-for="level in assetOptions[k]" :key="level" :value="level">{{ level }}</option>
                    </select>
                </label>
                <label v-else-if="k.endsWith('_on')" class="grid gap-1.5 font-medium">{{ k==='ends_on' ? 'Término (opcional)' : names[k] }}<input type="date" class="ds-input" v-model="form.fields[k]" :min="k==='ends_on'?form.fields.starts_on:undefined" :required="k==='starts_on'"/></label>
                <label v-else-if="k==='evaluation'" class="grid gap-1.5 font-medium sm:col-span-full">Evaluación
                    <textarea v-model="form.fields[k]" class="ds-input min-h-24 py-2" maxlength="4000" required></textarea>
                </label>
                <TField v-else v-model="form.fields[k]" :label="names[k]" :required="!editing || !!editing.draft[k]"
                    :maxlength="k==='name' ? 180 : 255" :error="(form.errors as Record<string, string>)[editing ? 'fields.'+k : k]" />
            </template>
        </div>
        <p v-if="conflictingRoles" role="alert" class="rounded-lg bg-danger-soft p-3 text-sm text-danger">{{ roleWarning }}</p>
        <div v-if="editingItem && editable(editingItem)" class="grid gap-2 border-t border-line pt-3">
            <p class="text-sm text-muted">Cada cambio de cargo se confirma por separado.</p>
            <div v-for="field in fields[tab].filter(isPosition)" :key="field" class="flex flex-wrap items-center justify-between gap-2">
                <span class="font-medium">{{ title(field) }} · {{ lookup(positions, editingItem[field]) }}</span>
                <TButton size="sm" variant="secondary" aria-haspopup="dialog" :disabled="form.processing"
                    @click="editingItem && assign(editingItem,field)">Cambiar {{ title(field).toLowerCase() }}</TButton>
            </div>
        </div>
    </IdentityDialog>
    <WorkDialog v-if="codingCatalogOpen" title="Codificaciones de activos" @close="codingCatalogOpen=false">
        <div class="grid gap-4">
            <TButton variant="secondary" class="justify-self-start" aria-haspopup="dialog" @click="editCoding(null)">Nueva codificación</TButton>
            <p v-if="!assetCodings.length" class="text-muted">Todavía no hay codificaciones.</p>
            <ul v-else class="divide-y divide-line">
                <li v-for="coding in assetCodings" :key="coding.id" class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <span class="grid min-w-0 gap-0.5 wrap-anywhere">
                        <strong>{{ coding.name }}</strong>
                        <span class="text-sm text-muted">{{ coding.prefix }}-{{ coding.active ? '' : ' · Desactivada' }}</span>
                    </span>
                    <TButton size="sm" variant="secondary" aria-haspopup="dialog" :aria-label="'Editar codificación de ' + coding.name"
                        @click="editCoding(coding)">Editar</TButton>
                </li>
            </ul>
        </div>
    </WorkDialog>
    <AssetCodingEditor v-if="codingEditor !== undefined" :coding="codingEditor"
        @saved="codingSaved" @close="codingEditor=undefined" />
    <IdentityDialog v-if="assigningItem" :title="'Cambiar '+title(roleChange.field).toLowerCase()" submit="Confirmar reasignación"
        :busy="roleChange.processing" :disabled="!canReassign" :errors="roleChange.errors" @save="reassign" @close="assigning=undefined">
        <div class="rounded-lg bg-soft p-3">
            <p class="font-semibold">{{ heading(tab,assigningItem) }} · {{ lookup(companies,assigningItem.company_id) }}</p>
            <p class="text-muted">Cargo actual · {{ lookup(positions,roleChange.previous_id ?? '') }}</p>
        </div>
        <label v-if="candidates.length || canRemoveCustody" class="grid gap-1.5 font-medium">Nuevo cargo
            <select v-model="roleChange.new_id" class="ds-input w-full min-w-0" :required="!canRemoveCustody">
                <option value="" disabled>Seleccionar</option>
                <option v-if="canRemoveCustody" :value="null">Sin asignar</option>
                <option v-for="candidate in candidates" :key="candidate.id" :value="candidate.id">{{ candidate.name }}</option>
            </select>
        </label>
        <p v-else-if="positions.length" class="text-muted">Se necesita otro cargo en el catálogo para realizar el cambio.</p>
        <p v-if="conflictingReassignment" role="alert" class="rounded-lg bg-danger-soft p-3 text-sm text-danger">{{ roleWarning }}</p>
        <PositionHint v-else :positions :staffed :company-id="assigningItem.company_id" :position-id="roleChange.new_id"/>
        <p class="text-sm text-muted" v-if="editing">Al confirmar, el cargo se actualiza aunque luego canceles la edición de los demás datos.</p>
    </IdentityDialog>
    <DependencyEditor v-if="origin && dependencyEditor !== undefined" :origin :origin-name="nodeName(origin)"
        :choices="dependencyChoices" :edge="dependencyEditor"
        :context="dependencyEditor ? nodeName(dependencyEditor.source) + ' → ' + nodeName(dependencyEditor.target) : undefined"
        @close="dependencyEditor=undefined" />
    <section v-if="origin" class="ds-panel">
        <div class="flex flex-wrap items-start justify-between gap-2">
            <h2 ref="impactTitle" tabindex="-1" class="ds-title wrap-anywhere">Impacto y relaciones · {{ nodeName(origin) }}</h2>
            <div class="flex flex-wrap items-center gap-2">
                <TButton v-if="linkable.includes(origin) && dependencyChoices.length" size="sm" variant="secondary"
                    aria-haspopup="dialog" @click="dependencyEditor=null">Vincular registro</TButton>
                <button type="button" class="flex size-10 shrink-0 items-center justify-center rounded-lg text-brand hover:bg-soft"
                    aria-label="Cerrar recorrido" @click="openCategory(tab)"><X :size="18"/></button>
            </div>
        </div>
        <p v-if="owner(origin)" class="mt-2 text-muted wrap-anywhere">{{ owner(origin) }}</p>
        <p v-if="!impact.length" class="ds-description">Este registro aún no tiene relaciones visibles.</p>
        <div v-for="item in impact" :key="item.key" class="flex flex-wrap items-center gap-2 border-b border-line py-3">
            <button class="min-w-0 flex-1 basis-56 text-left wrap-anywhere" @click="explore(item.key)">
                <span class="text-xs text-muted">{{ item.path.join(' → ') }}</span>
                <span class="mt-1 flex items-center gap-2 font-semibold text-brand">{{ nodeName(item.key) }}<ArrowRight :size="15" aria-hidden="true" class="shrink-0"/></span>
                <span v-if="owner(item.key)" class="text-sm text-muted">{{ owner(item.key) }}</span>
            </button>
            <template v-for="edge in directEdges.get(item.key)" :key="edge.id ?? edge.source + ':' + edge.target">
                <TButton v-if="edge.edit_version" size="sm" variant="secondary" aria-haspopup="dialog"
                    :aria-label="'Editar dependencia entre ' + nodeName(edge.source) + ' y ' + nodeName(edge.target)"
                    @click="dependencyEditor=edge">Editar vínculo</TButton>
            </template>
        </div>
        <ContextPanel :key="origin" kind="impacto" :source="origin.split(':')[0]" :id="Number(origin.split(':')[1])"
            label="Mapa de impacto entre módulos" class="mt-4" :auto="operationsQuery.get('panel') === 'impacto'" />
    </section>
    <section class="ds-panel">
        <div class="mb-4 flex flex-wrap items-center gap-3">
            <h2 ref="listTitle" tabindex="-1" class="ds-title mr-auto focus:outline-none">{{ types[tab] }}
                <span role="status" class="text-sm font-medium text-muted">· {{ count }}{{ count!==total ? ' de '+total : '' }}</span>
            </h2>
            <template v-if="total">
                <label class="relative w-full sm:w-72">
                    <span class="sr-only">Buscar en {{ types[tab] }}</span>
                    <Search class="absolute top-3.5 left-3 text-muted" :size="16" aria-hidden="true"/>
                    <input type="search" class="ds-input w-full pl-9" v-model="search"
                        :placeholder="tab==='suppliers'?'Nombre, servicio o cargo':tab==='clients' && global?'Nombre, razón social o ID fiscal':tab==='contracts'?'Servicio, proveedor o cargo':tab==='integrations'?'API, cliente o entorno':tab==='assets'?'Nombre, código, tipo o cargo':fields[tab].includes('owner_position_id')?'Nombre, número o cargo':'Nombre o número'"/>
                </label>
                <label v-if="(hasCompany || tab==='suppliers') && companies.length > 1 && (!sgsiGroup || company)" class="w-full sm:w-56">
                    <span class="sr-only">{{tab==='suppliers'?'Filtrar por empresa usuaria':'Filtrar por empresa'}}</span>
                    <select v-model="company" class="ds-input w-full">
                        <option value="">{{tab==='suppliers'?'Todas las usuarias':'Todas las empresas'}}</option>
                        <option v-for="c in companies" :key="c.id" :value="String(c.id)">{{ c.name }}</option>
                    </select>
                </label>
                <TButton v-if="term || company" size="sm" variant="ghost" @click="search=company=''">Limpiar filtros</TButton>
            </template>
        </div>
        <SavedViews v-if="hasCompany" v-model:sort="sort" v-model:detail="showCompany" :module="tab" :columns="sortColumns" :company :search @apply="applyView" @block="company='-1'" />
        <Batch v-if="tab==='assets' && selected.length" :positions :ids="selected" :assets="rows.assets"/>
        <p v-if="total && !count"  class="border-t border-line py-6 text-center text-muted">Sin coincidencias. Cambia la búsqueda o limpia los filtros.</p>
        <template v-else>
            <p v-if="!total" class="ds-description">
                {{ tab === 'clients' ? (canCreate ? 'Registra un cliente para guardar sus datos y vincular sus integraciones.' : 'Aún no hay clientes visibles para tu cuenta.') : 'Aún no hay registros visibles en esta categoría.' }}
            </p>
            <div v-if="count" class="ds-label relative flex flex-wrap items-center gap-x-3 gap-y-1 rounded-t-lg bg-soft px-3 py-2"
                :class="[columns, { 'md:grid': hasCompany, 'md:pr-24': canCreate }]">
                <TSortHeader as="div" :order column="record" label="Registro" />
                <template v-if="hasCompany">
                    <TSortHeader v-if="showCompany" as="div" :order column="company" label="Empresa" />
                    <TSortHeader as="div" :order column="contact" :label="contactHeading" />
                    <TSortHeader v-if="dimension" as="div" :order column="dimension" :label="dimension" />
                </template>
                <TSortHeader v-else as="div" :order column="connections" :label="tab === 'clients' ? 'Integraciones' : 'Servicios'" class="md:ml-auto" />
                <TSortHeader v-if="canCreate" as="div" :order column="actions" label="Acciones" class="md:absolute md:right-3" />
            </div>
            <template v-for="{ key, person, record: row } in order.rows.value" :key>
            <article v-if="person"
                class="grid min-h-12 gap-2 border-t border-line py-3 pl-3 md:items-center md:gap-3"
                :class="[columns,manageable.length?'pr-3 md:pr-24':'pr-3']">
                <span class="min-w-0">
                    <Link :href="'/organizacion?tab=personas&persona=' + person.person_id" :aria-label="'Ver ficha de ' + person.name"
                        class="inline-flex items-center gap-2 font-semibold text-brand hover:underline">
                        {{ person.name }} <ArrowRight :size="16" class="shrink-0" aria-hidden="true"/>
                    </Link>
                    <span class="block text-xs text-muted">Persona</span>
                </span>
                <span v-if="showCompany" class="text-muted">{{ companyById.get(person.company_id) }}</span>
                <span>
                    <span class="mr-2 text-xs text-muted md:sr-only">{{ person.positions.length === 1 ? 'Cargo vigente' : 'Cargos vigentes' }}</span>
                    {{ person.positions.join(' · ') }}
                </span>
                <span class="hidden text-muted md:inline">—</span>
            </article>
            <article v-else-if="row" class="relative border-t border-line">
                <TButton v-if="canEdit(row)" size="sm" variant="secondary" aria-haspopup="dialog"
                    class="absolute top-2 right-2" :aria-label="'Editar '+heading(tab,row)+' · #'+row.id"
                    @click="editRecord(row,[heading(tab,row),companyById.get(Number(row.company_id)),party(row)].filter(Boolean).join(' · '))">Editar</TButton>
                <label v-if="tab==='assets' && editable(row)" class="absolute left-2 top-3 z-10 p-1">
                    <input v-model="selected" type="checkbox" :value="row.id" :aria-label="'Seleccionar '+row.name"/>
                </label>
                <details class="group" :open="tab==='suppliers' && Number(operationsQuery.get('proveedor')) === row.id ? true : undefined" :class="{'pl-7':tab==='assets' && editable(row)}">
                <summary class="flex min-h-12 flex-wrap items-center gap-3 py-3 pl-3 hover:bg-soft group-open:bg-soft"
                    :class="[columns,{'md:grid':hasCompany},(hasCompany ? manageable.length : canEdit(row)) ? 'pr-24':'pr-3']">
                    <span class="flex min-w-0 items-center gap-2">
                        <ChevronRight class="shrink-0 text-brand group-open:rotate-90" :size="16" aria-hidden="true"/>
                        <span class="min-w-0 wrap-anywhere">
                            <strong class="text-brand">{{ heading(tab,row) }}</strong>
                            <span v-if="tab==='assets' && row.kind" class="block text-xs text-muted">{{ row.kind }}</span>
                            <span v-if="tab==='suppliers' && row.trade_name && row.legal_name" class="block text-xs text-muted">{{ row.legal_name }}</span>
                            <span v-if="tab==='suppliers'" class="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-xs text-muted">
                                <span>Propietario · {{ positionsById.get(Number(row.owner_position_id)) ?? 'Sin asignar' }}</span>
                                <span>Custodio · {{ positionsById.get(Number(row.custodian_position_id)) ?? 'Sin asignar' }}</span>
                            </span>
                            <span v-if="tab==='clients' && (row.legal_name || row.country)" class="block text-xs text-muted">
                                {{ [row.legal_name !== row.name ? row.legal_name : null, row.country].filter(Boolean).join(' · ') }}
                            </span>
                            <span v-if="tab==='contracts'" class="block text-xs text-muted">{{ party(row) }}</span>
                        </span>
                        <span class="text-xs text-muted">{{ row.code ?? '#' + row.id }}</span>
                    </span>
                    <template v-if="tab==='suppliers'">
                        <span class="text-sm text-muted md:ml-auto">{{ serviceCount(row.id) }}</span>
                        <TStatus v-if="!row.legal_name" tone="warning">Razón social pendiente</TStatus>
                    </template>
                    <span v-if="tab==='clients'" class="text-sm text-muted md:ml-auto">
                        {{ clientIntegrationCounts.get(row.id) ?? 0 }} {{ clientIntegrationCounts.get(row.id) === 1 ? 'integración' : 'integraciones' }}
                    </span>
                    <span v-if="hasCompany && showCompany" class="text-muted">{{ companyById.get(Number(row.company_id)) }}</span>
                    <span v-if="hasCompany" class="flex flex-wrap items-center gap-2 max-md:w-full">
                        <span class="text-xs text-muted md:sr-only">{{ contactHeading }}</span>
                        <template v-if="tab==='integrations'">{{ lookup(rows.clients,row.client_id) }}</template>
                        <template v-else-if="row.owner_position_id">{{ positionsById.get(Number(row.owner_position_id)) ?? 'Sin asignar' }}</template>
                        <TStatus v-else tone="warning">Sin asignar</TStatus>
                    </span>
                    <span v-if="tab==='contracts'" class="grid justify-items-start gap-1">
                        <TStatus class="justify-self-start" :tone="contractStatus(row)==='Vigente'?'success':'neutral'">{{ contractStatus(row) }}</TStatus>
                        <span class="text-xs text-muted">{{ row.ends_on ? 'Término · ' + calendarDate(String(row.ends_on)) : 'Sin fecha de término' }}</span>
                    </span>
                    <span v-else-if="tab==='processes'" class="flex w-full flex-wrap items-center gap-2">
                        <span class="text-xs text-muted md:sr-only">Custodio</span>
                        <span v-if="row.custodian_position_id">{{ positionsById.get(Number(row.custodian_position_id)) }}</span>
                        <TStatus v-else tone="warning">Sin asignar</TStatus>
                    </span>
                    <span v-else-if="dimension" class="font-medium" :class="{'max-md:hidden': !row.criticality && !row.environment}">
                        <span class="mr-2 text-xs text-muted md:sr-only">{{ dimension }}</span>{{ row.criticality ?? row.environment ?? '—' }}
                    </span>
                </summary>
                <div class="flex flex-wrap items-center gap-3 px-3 py-2">
                    <History v-if="['assets','services','processes'].includes(tab)" :reference="tab+':'+row.id+':'+row.company_id"/>
                    <p v-if="hasCompany && !row.edit_version" class="text-muted">Solo lectura. La edición requiere permiso de gestión y un registro vigente.</p>
                    <TButton variant="ghost" size="sm" @click="explore(tab+':'+row.id)"><template #icon><GitFork/></template>Explorar dependencias</TButton>
                    <Link v-if="tab==='suppliers' || tab==='clients'" :href="'/inventario?tab='+(tab==='suppliers'?'contracts':'integrations')+'&party='+row.id"
                        class="inline-flex items-center gap-1 text-sm font-semibold text-brand hover:underline">{{tab==='suppliers'?'Ver contratos':'Ver integraciones'}} <ArrowRight :size="15" aria-hidden="true"/></Link>
                </div>
                <SupplierProfile v-if="tab==='suppliers'" :supplier="row" :services="servicesOf(row.id)" :companies :manageable="permitted('suppliers.service')" :positions :staffed :can-edit="canEdit(row)" :today
                    @edit="editRecord(row,supplierLabel(row))" />
                <dl v-else-if="tab !== 'clients' || global" class="grid gap-3 rounded-xl bg-soft p-4 sm:grid-cols-2 xl:grid-cols-3">
                    <div v-for="f in tab === 'clients' ? fields.clients.filter(field => field !== 'name') : fields[tab]" :key="f">
                        <dt class="ds-label">{{ f==='document_version_id'?'Evidencias disponibles':title(f) }}</dt>
                        <dd class="mt-1 grid gap-2 wrap-anywhere">
                            <template v-if="f==='document_version_id'">
                                <DocumentLink v-for="version in row.evidence_ids" :key="version" :id="version"
                                    :previewable="!!versions.find(v=>v.id===version)?.previewable">{{ lookup(versions,version) }}</DocumentLink>
                                <span v-if="!row.evidence_ids?.length">Sin evidencias visibles</span>
                                <TButton v-if="editable(row,'proof')" class="justify-self-start" size="sm" variant="secondary" @click="attach(row)">Vincular evidencia</TButton>
                            </template>
                            <template v-else>
                                <TStatus v-if="isPosition(f) && !row[f]" tone="warning" class="justify-self-start">Pendiente de asignar cargo</TStatus>
                                <template v-else>{{ !row[f]?'—':options[f]?lookup(options[f],row[f]):f.endsWith('_on')?calendarDate(String(row[f])):row[f] }}</template>
                                <template v-if="editable(row) && isPosition(f)">
                                    <TButton size="sm" variant="secondary" class="justify-self-start" aria-haspopup="dialog" @click="assign(row,f)">Cambiar {{ title(f).toLowerCase() }}</TButton>
                                </template>
                            </template>
                        </dd>
                    </div>
                </dl>
                <form v-if="attaching===row.id && editable(row,'proof')" class="mt-3 grid gap-3 rounded-lg border border-line p-4"
                    @submit.prevent="evidence.post('/contratos/'+row.id+'/evidencias',{preserveScroll:true,onSuccess:()=>{attaching=undefined}})">
                    <label class="grid gap-1.5 font-medium">Evidencia de {{ heading(tab,row) }}
                        <select v-model="evidence.version_id" class="ds-input w-full min-w-0" required>
                            <option :value="null" disabled>Seleccionar</option>
                            <option v-for="version in choices(row)" :key="version.id" :value="version.id">{{ version.name }}</option>
                        </select>
                    </label>
                    <p class="text-muted">{{ choices(row).length?'Las evidencias anteriores se conservan.':'No hay otras versiones vigentes y accesibles para esta empresa.' }}</p>
                    <p v-if="evidence.hasErrors" role="alert" class="text-danger">{{ Object.values(evidence.errors).join(' · ') }}</p>
                    <div class="flex flex-wrap gap-2">
                        <TButton type="submit" :disabled="!evidence.version_id" :loading="evidence.processing">Confirmar vínculo</TButton>
                        <TButton variant="secondary" @click="attaching=undefined">Cancelar</TButton>
                    </div>
                </form>

                <TButton v-if="tab==='contracts' && closing!==row.id && editable(row,'terminate') && row.ends_on!==row.starts_on" variant="secondary" data-term
                    @click="editEnd(row, $event)">{{ row.ends_on ? 'Anticipar término' : 'Registrar término' }}</TButton>
                <form v-if="tab==='contracts' && closing===row.id && editable(row,'terminate')" class="mb-4 grid gap-3 rounded-xl border border-line p-4"
                      @keydown.esc.prevent="!end.processing && finishEnd(($event.currentTarget as HTMLElement).closest('details'), false)"
                      @submit.prevent="saveEnd(row, $event)">
                    <h3 class="font-semibold">Término del contrato · {{ heading(tab,row) }}</h3>
                    <p class="text-muted">La fecha elegida es el último día de vigencia. Después solo podrás consultar el contrato.</p>
                    <div class="flex flex-wrap items-end gap-3">
                        <label class="grid gap-2 font-medium">Fecha de término
                            <input type="date" v-model="end.ends_on" :min="String(row.starts_on)" :max="row.ends_on?String(row.ends_on):undefined" class="ds-input" required/>
                        </label>
                        <TButton type="submit" :disabled="!end.ends_on || end.ends_on===row.ends_on" :loading="end.processing">Confirmar término</TButton>
                        <TButton variant="ghost" :disabled="end.processing" @click="finishEnd(($event.currentTarget as HTMLElement).closest('details'), false)">Cancelar</TButton>
                    </div>
                    <p v-if="end.ends_on && end.ends_on < today" role="status" class="font-medium text-warning">El contrato quedará finalizado al confirmar.</p>
                    <p v-if="end.hasErrors" role="alert" class="text-danger">{{ Object.values(end.errors).join(' · ') }}</p>
                </form>
                </details>
            </article>
            </template>
        </template>
    </section>
</div>
</template>
