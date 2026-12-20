<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3'
import { BookOpen, Building2, ClipboardList, GitFork, KeyRound, ListChecks, Plus, Search, Users } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TField from '../../Design/TField.vue'
import TStatus from '../../Design/TStatus.vue'
import SelectEntry from './SelectEntry.vue'
import IdentityDialog from './IdentityDialog.vue'
import Profiles from './Profiles.vue'
import OrganizationCatalogs from './OrganizationCatalogs.vue'
import Assignments from './Assignments.vue'
import Activities from './Activities.vue'
import { catalogFromQuery, nameOf, normalize, type Directory } from './organization'

const data = defineProps<Directory>()
const page = usePage()
const params = new URL(page.url, 'https://tayka.local').searchParams
const catalog = ref(catalogFromQuery(params.get('catalog')))
const needsReview = computed(() => data.pending.length + data.vacancies.length)
const reviewSearch = ref('')
const reviewTerm = computed(() => normalize(reviewSearch.value.trim()))
const openPositions = computed(() => data.vacancies.filter(item => normalize([item.position, item.company ?? 'Grupo · RACI corporativa'].join(' ')).includes(reviewTerm.value)))
const openTasks = computed(() => data.pending.filter(item => normalize([item.kind, '#' + item.id, item.name, item.owner_id && nameOf(data.users, item.owner_id)].join(' ')).includes(reviewTerm.value)))
const sections = computed(() => [
    { key: 'personas', label: 'Personas', icon: Users },
    { key: 'empresas', label: 'Empresas', icon: Building2 },
    ...(data.functional ? [
        { key: 'catalogos', label: 'Catálogos', icon: BookOpen },
        { key: 'asignaciones', label: 'Asignaciones', icon: GitFork },
        { key: 'raci', label: 'Matriz RACI', icon: ClipboardList },
        { key: 'reasignacion', label: 'Reasignación', icon: ListChecks },
    ] : []),
])
const requested = params.get('tab') === 'asignaciones' && params.has('catalog') ? 'catalogos' : params.get('tab')
const tab = ref(sections.value.find(item => item.key === requested)?.label ?? 'Personas')
const selectedPerson = ref(data.people.find(person => person.id === Number(params.get('persona')))?.id)
function selectPerson(id: number) {
    selectedPerson.value = id
    openSection('Personas')
}
function openSection(label: string, kind = catalog.value) {
    const section = sections.value.find(item => item.label === label)
    if (!section) return
    tab.value = label
    catalog.value = kind
    const url = new URL(page.url, 'https://tayka.local')
    url.searchParams.set('tab', section.key)
    if (section.key === 'personas' && selectedPerson.value) url.searchParams.set('persona', String(selectedPerson.value))
    else url.searchParams.delete('persona')
    if (section.key === 'catalogos') url.searchParams.set('catalog', kind)
    else url.searchParams.delete('catalog')
    const path = url.pathname + url.search
    if (page.url !== path) router.replace({ url: path, preserveScroll: true, preserveState: true })
}
onMounted(() => {
    if (requested && !sections.value.some(item => item.key === requested)) openSection('Personas')
})
const company = useForm({ name: '', country: '' })
const person = useForm({ name: '', contact: '', company_id: null as number | null })
const showForm = ref(false)
const registering = ref(false)
const query = ref('')
const companiesFound = computed(() => data.companies.filter(item => normalize(item.name + ' ' + item.country).includes(normalize(query.value.trim()))))
function registerCompany() {
    company.post('/organizacion/empresas', { onSuccess() {
        registering.value = false
        company.reset()
        query.value = ''
    } })
}
const finish = useForm({})
const ready = computed(() => data.users.some(item => item.roles.includes('oficial') && item.active))

function createPerson() {
    const existing = new Set(data.people.map(p => p.id))
    person.post('/organizacion/personas', { onSuccess() {
        const created = data.people.filter(p => !existing.has(p.id) && p.name === person.name.trim())
        if (created.length === 1) selectPerson(created[0].id)
        person.reset()
        showForm.value = false
    } })
}
</script>

<template>
    <Head title="Organización" />
    <header class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-[32px] leading-10 font-extrabold">Organización</h1>
            <p class="ds-description">{{ functional ? 'Gestiona personas, empresas y responsabilidades del grupo.' : 'Gestiona las fichas personales y las cuentas del grupo.' }}</p>
        </div>
        <Link href="/accesos" class="flex items-center gap-2 font-semibold text-brand"><KeyRound :size="16" aria-hidden="true" />Gestionar accesos</Link>
    </header>
    <section v-if="bootstrap" class="ds-panel mt-5 border-info/30 bg-info-soft">
        <h2 class="ds-title">Configurar la instalación</h2>
        <p class="mt-2 leading-6">Crea la ficha y la cuenta del oficial. En Accesos, solicita el rol de oficial de seguridad y aprueba la solicitud.</p>
        <p class="mt-2 mb-4">Al finalizar se cerrará esta sesión y quedará desactivada la cuenta de arranque.</p>
        <TButton :disabled="!ready" :loading="finish.processing" @click="finish.post('/organizacion/finalizar')">Finalizar arranque</TButton>
    </section>
    <nav aria-label="Organización" class="my-5 grid grid-cols-2 gap-x-2 border-b border-line sm:flex sm:flex-wrap sm:gap-x-4">
        <button v-for="section in sections" :key="section.label" :aria-current="tab === section.label ? 'page' : undefined"
            class="flex items-center gap-1.5 border-b-2 py-3 text-left text-sm font-semibold"
            :class="tab === section.label ? 'border-brand text-brand' : 'border-transparent text-muted hover:text-ink'"
            @click="openSection(section.label)">
            <component :is="section.icon" :size="16" aria-hidden="true" />{{ section.label }}
            <span v-if="section.label === 'Reasignación' && needsReview" class="rounded-full bg-warning-soft px-1.5 text-xs tabular-nums text-warning">{{ needsReview }}</span>
        </button>
    </nav>
    <div v-if="tab === 'Personas'" class="grid gap-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="ds-title">Directorio · {{ people.length }}</h2>
            <TButton aria-haspopup="dialog" @click="showForm = true"><template #icon><Plus /></template>Crear ficha</TButton>
        </div>
        <IdentityDialog v-if="showForm" title="Nueva ficha personal" submit="Guardar ficha" :busy="person.processing"
            :errors="person.errors" @save="createPerson" @close="person.resetAndClearErrors(); showForm = false">
            <TField v-model="person.name" label="Nombre completo" required maxlength="255" />
            <TField v-model="person.contact" label="Contacto" hint="Correo o teléfono de la persona." maxlength="255" />
            <div class="grid gap-1.5">
                <SelectEntry v-model="person.company_id" label="Empresa contratante (opcional)" :options="companies" empty="Sin empresa contratante" />
                <p class="text-xs leading-5 text-muted">Puedes asignar la empresa más adelante. La ficha y la cuenta de acceso se crean por separado.</p>
            </div>
        </IdentityDialog>
        <Profiles v-if="people.length" :selected-person :people :users :companies :employments @select="selectPerson" />
        <p v-else class="ds-panel text-muted">Crea la primera ficha para registrar una persona. Después podrás habilitar su cuenta.</p>
    </div>
    <section v-else-if="tab === 'Empresas'" class="ds-panel grid gap-5">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="ds-title">Empresas del grupo · {{ companies.length }}</h2>
            <TButton aria-haspopup="dialog" @click="registering = true"><template #icon><Plus /></template>Registrar empresa</TButton>
        </header>
        <p class="text-muted">La certificación corresponde al grupo. Registrar una razón social no otorga la certificación.
            <Link v-if="functional" href="/controles?tab=grupo" class="font-semibold text-brand underline">Gestionar la declaración de alcance del grupo</Link>
            <span v-else>El oficial de seguridad gestiona la declaración de alcance en Controles.</span>
        </p>
        <div v-if="companies.length" class="max-w-md">
            <TField v-model="query" type="search" label="Buscar empresa" placeholder="Nombre o ubicación"><template #icon><Search /></template></TField>
        </div>
        <p v-if="!companies.length" class="rounded-lg bg-soft p-4 text-muted">Registra la primera empresa para asignar cargos en ella.</p>
        <div v-else-if="!companiesFound.length" role="status" class="flex flex-wrap items-center gap-3 text-muted">
            Sin coincidencias. <TButton variant="ghost" @click="query = ''">Limpiar búsqueda</TButton>
        </div>
        <ul v-else class="divide-y divide-line wrap-anywhere">
            <li v-for="item in companiesFound" :key="item.id" class="flex flex-wrap justify-between gap-2 py-3">
                <strong>{{ item.name }}</strong><span class="text-muted">{{ item.country }}</span>
            </li>
        </ul>
        <IdentityDialog v-if="registering" title="Registrar empresa" submit="Guardar empresa" :busy="company.processing"
            :errors="company.errors" @save="registerCompany" @close="company.resetAndClearErrors(); registering = false">
            <TField v-model="company.name" label="Razón social" required maxlength="255" />
            <TField v-model="company.country" label="País" maxlength="255" required />
        </IdentityDialog>
    </section>
    <OrganizationCatalogs v-else-if="tab === 'Catálogos'" :data="data" :kind="catalog" @select="openSection('Catálogos', $event)" />
    <Assignments v-else-if="tab === 'Asignaciones'" :data="data" @manage="openSection('Catálogos')" />
    <Activities v-else-if="tab === 'Matriz RACI'" :data="data" />
    <section v-else class="ds-panel">
        <div v-if="needsReview" class="mb-5 flex flex-wrap items-end gap-3">
            <div class="min-w-0 flex-auto sm:max-w-md">
                <TField v-model="reviewSearch" type="search" label="Buscar pendientes" placeholder="Cargo, empresa, tipo o registro"><template #icon><Search /></template></TField>
            </div>
            <TButton v-if="reviewSearch" variant="ghost" @click="reviewSearch = ''">Limpiar búsqueda</TButton>
            <p role="status" class="py-3 text-muted">{{ openPositions.length + openTasks.length }} de {{ needsReview }} pendientes</p>
        </div>
        <p v-if="needsReview && !openTasks.length && !openPositions.length" class="text-muted">Sin coincidencias. Prueba otra búsqueda.</p>
        <div v-if="openPositions.length" class="mb-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="ds-title">Cargos sin titular</h2>
                <TButton variant="secondary" size="sm" @click="openSection('Asignaciones')">Gestionar asignaciones</TButton>
            </div>
            <p class="ds-description">Las responsabilidades se mantienen en el cargo. Registra una asignación vigente para cubrir la vacante.</p>
            <ul class="divide-y divide-line wrap-anywhere">
                <li v-for="item in openPositions" :key="item.company_id + '-' + item.position_id" class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <div><strong>{{ item.position }}</strong><p class="text-muted">{{ item.company ?? 'Grupo · RACI corporativa' }}</p></div>
                    <TStatus tone="warning">Sin titular</TStatus>
                </li>
            </ul>
        </div>
        <h2 v-if="openTasks.length || !needsReview" class="ds-title">Responsabilidades por reasignar</h2>
        <p v-if="openTasks.length" class="ds-description mb-4">Usa el identificador de cada registro para revisar la responsabilidad en su módulo de origen.</p>
        <TStatus v-if="!needsReview" tone="success">Sin tareas pendientes de reasignación</TStatus>
        <ul class="divide-y divide-line wrap-anywhere">
            <li v-for="item in openTasks" :key="item.kind + item.id" class="flex flex-wrap items-center justify-between gap-3 py-3">
                <div><p class="ds-label">{{ item.kind }} #{{ item.id }}</p><strong>{{ item.name }}</strong></div>
                <p class="text-muted">{{ item.owner_id ? nameOf(users, item.owner_id) : 'Cargo pendiente' }} <span v-if="item.due_on">· {{ item.due_on }}</span></p>
                <TButton v-if="item.kind.startsWith('RACI')" size="sm" variant="secondary" @click="openSection('Matriz RACI')">Ir a la matriz</TButton>
            </li>
        </ul>
    </section>
</template>
