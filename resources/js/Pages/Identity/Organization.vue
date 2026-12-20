<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3'
import { BookOpen, Building2, CalendarClock, ClipboardList, GitFork, KeyRound, ListChecks, Plus, Users } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TField from '../../Design/TField.vue'
import TStatus from '../../Design/TStatus.vue'
import SelectEntry from './SelectEntry.vue'
import Profiles from './Profiles.vue'
import OrganizationCatalogs from './OrganizationCatalogs.vue'
import Assignments from './Assignments.vue'
import Activities from './Activities.vue'
import Duties from './Duties.vue'
import { catalogFromQuery, nameOf, type Directory } from './organization'

const data = defineProps<Directory>()
const page = usePage()
const params = new URL(page.url, 'https://tayka.local').searchParams
const catalog = ref(catalogFromQuery(params.get('catalog')))
const needsReview = computed(() => data.pending.length + data.vacancies.length)
const sections = computed(() => [
    { key: 'personas', label: 'Personas', icon: Users },
    { key: 'empresas', label: 'Empresas', icon: Building2 },
    ...(data.functional ? [
        { key: 'catalogos', label: 'Catálogos', icon: BookOpen },
        { key: 'asignaciones', label: 'Asignaciones', icon: GitFork },
        { key: 'raci', label: 'Matriz RACI', icon: ClipboardList },
        { key: 'guardias', label: 'Guardias', icon: CalendarClock },
        { key: 'reasignacion', label: 'Reasignación', icon: ListChecks },
    ] : []),
])
const requested = params.get('tab') === 'asignaciones' && params.has('catalog') ? 'catalogos' : params.get('tab')
const tab = ref(sections.value.find(item => item.key === requested)?.label ?? 'Personas')
function openSection(label: string, kind = catalog.value) {
    const section = sections.value.find(item => item.label === label)
    if (!section) return
    tab.value = label
    catalog.value = kind
    const url = new URL(page.url, 'https://tayka.local')
    url.searchParams.set('tab', section.key)
    if (section.key === 'catalogos') url.searchParams.set('catalog', kind)
    else url.searchParams.delete('catalog')
    const path = url.pathname + url.search
    if (page.url !== path) router.replace({ url: path, preserveScroll: true, preserveState: true })
}
const company = useForm({ name: '', country: '' })
const person = useForm({ name: '', contact: '', company_id: null as number | null })
const showForm = ref(false)
const finish = useForm({})
const ready = computed(() => data.users.some(item => item.roles.includes('oficial') && item.active))

function createPerson() {
    person.post('/organizacion/personas', { onSuccess: () => { person.reset(); showForm.value = false } })
}
</script>

<template>
    <Head title="Organización" />
    <header class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-[32px] leading-10 font-extrabold">Organización</h1>
            <p class="ds-description">Gestiona las fichas personales y las cuentas del grupo.</p>
        </div>
        <Link href="/accesos" class="flex items-center gap-2 font-semibold text-brand"><KeyRound :size="16" aria-hidden="true" />Gestionar accesos</Link>
    </header>
    <section v-if="bootstrap" class="ds-panel mt-5 border-info/30 bg-info-soft">
        <h2 class="ds-title">Configurar la instalación</h2>
        <p class="mt-2 leading-6">Crea la ficha y la cuenta del oficial. En Accesos, solicita el rol de oficial de seguridad y aprueba la solicitud.</p>
        <p class="mt-2 mb-4">Al finalizar se cerrará esta sesión y quedará desactivada la cuenta de arranque.</p>
        <TButton :disabled="!ready" :loading="finish.processing" @click="finish.post('/organizacion/finalizar')">Finalizar arranque</TButton>
    </section>
    <nav aria-label="Organización" class="my-6 flex flex-wrap gap-x-4 gap-y-1 border-b border-line">
        <button v-for="section in sections" :key="section.label" :aria-current="tab === section.label ? 'page' : undefined"
            class="flex items-center gap-2 border-b-2 py-2.5 text-sm font-semibold"
            :class="tab === section.label ? 'border-brand text-brand' : 'border-transparent text-muted hover:text-ink'"
            @click="openSection(section.label)">
            <component :is="section.icon" :size="16" aria-hidden="true" />{{ section.label }}
            <span v-if="section.label === 'Reasignación' && needsReview" class="rounded-full bg-warning-soft px-2 text-warning">{{ needsReview }}</span>
        </button>
    </nav>
    <div v-if="tab === 'Personas'" class="grid gap-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="ds-title">Directorio · {{ people.length }}</h2>
            <TButton v-if="!showForm && people.length" @click="showForm = true"><template #icon><Plus /></template>Crear ficha</TButton>
        </div>
        <form v-if="showForm || !people.length" class="ds-panel grid gap-5" @submit.prevent="createPerson">
            <h3 class="ds-title">Nueva ficha personal</h3>
            <div class="grid gap-5 md:grid-cols-3">
                <TField v-model="person.name" label="Nombre completo" required maxlength="255" :error="person.errors.name" />
                <TField v-model="person.contact" label="Contacto" hint="Correo o teléfono de la persona." maxlength="255" />
                <div class="grid min-w-0 content-start gap-1.5">
                    <SelectEntry v-model="person.company_id" label="Empresa contratante (opcional)" :options="companies" empty="Sin empresa contratante" />
                    <p v-if="person.errors.company_id" role="alert" class="text-xs leading-5 text-red-700">{{ person.errors.company_id }}</p>
                    <p v-else class="text-xs leading-5 text-muted">
                        {{ companies.length ? 'Puedes elegir la razón social del grupo ahora o más adelante.' : 'Puedes crear la ficha ahora y registrar la razón social en Empresas más adelante.' }}
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap gap-3">
                <TButton type="submit" :loading="person.processing">Guardar ficha</TButton>
                <TButton v-if="people.length" variant="secondary" @click="person.reset(); showForm = false">Cancelar</TButton>
            </div>
        </form>
        <Profiles v-if="people.length" :people="people" :users="users" :companies="companies" :employments="employments" />
    </div>
    <div v-else-if="tab === 'Empresas'" class="grid items-start gap-5 xl:grid-cols-[1fr_2fr]">
        <form class="ds-panel grid gap-5" @submit.prevent="company.post('/organizacion/empresas', { onSuccess: () => company.reset() })">
            <h2 class="ds-title">Registrar empresa</h2>
            <TField v-model="company.name" label="Razón social" required maxlength="255" :error="company.errors.name" />
            <TField v-model="company.country" label="País" maxlength="255" required />
            <TButton type="submit" :loading="company.processing">Guardar empresa</TButton>
        </form>
        <section class="ds-panel">
            <h2 class="ds-title mb-3">Empresas del grupo</h2>
            <p class="ds-description">
                La certificación corresponde al grupo. Registrar una razón social no otorga la certificación.
                <Link v-if="functional" href="/controles?tab=grupo" class="font-semibold text-brand">Gestionar la declaración de alcance del grupo</Link>
                <span v-else>El oficial de seguridad gestiona la declaración de alcance en Controles.</span>
            </p>
            <p class="ds-description">Una persona contratada por una de estas sociedades puede ejercer cargos en otras empresas del grupo.</p>
            <p v-if="!companies.length" class="ds-description">Las empresas que registres aparecerán aquí.</p>
            <ul class="divide-y divide-line">
                <li v-for="item in companies" :key="item.id" class="flex flex-wrap justify-between gap-2 py-3">
                    <strong>{{ item.name }}</strong><span class="text-muted">{{ item.country }}</span>
                </li>
            </ul>
        </section>
    </div>
    <OrganizationCatalogs v-else-if="tab === 'Catálogos'" :data="data" :kind="catalog" @select="openSection('Catálogos', $event)" />
    <Assignments v-else-if="tab === 'Asignaciones'" :data="data" @manage="openSection('Catálogos')" />
    <Activities v-else-if="tab === 'Matriz RACI'" :data="data" />
    <Duties v-else-if="tab === 'Guardias'" :data="data" />
    <section v-else class="ds-panel">
        <div v-if="vacancies.length" class="mb-6">
            <h2 class="ds-title">Cargos sin titular</h2>
            <p class="ds-description">Las responsabilidades se mantienen en el cargo. Registra una asignación vigente para cubrir la vacante.</p>
            <ul class="divide-y divide-line wrap-anywhere">
                <li v-for="item in vacancies" :key="item.company_id + '-' + item.position_id" class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <div><strong>{{ item.position }}</strong><p class="text-muted">{{ item.company ?? 'Grupo · RACI corporativa' }}</p></div>
                    <TStatus tone="warning">Sin titular</TStatus>
                </li>
            </ul>
            <TButton variant="secondary" size="sm" @click="openSection('Asignaciones')">Gestionar asignaciones</TButton>
        </div>
        <h2 v-if="pending.length || !needsReview" class="ds-title">Responsabilidades por reasignar</h2>
        <p v-if="pending.length" class="ds-description mb-4">Usa el identificador de cada registro para revisar la responsabilidad en su módulo de origen.</p>
        <TStatus v-if="!needsReview" tone="success">Sin tareas pendientes de reasignación</TStatus>
        <ul class="divide-y divide-line wrap-anywhere">
            <li v-for="item in pending" :key="item.kind + item.id" class="flex flex-wrap items-center justify-between gap-3 py-3">
                <div><p class="ds-label">{{ item.kind }} #{{ item.id }}</p><strong>{{ item.name }}</strong></div>
                <p class="text-muted">{{ item.owner_id ? nameOf(users, item.owner_id) : 'Cargo pendiente' }} <span v-if="item.due_on">· {{ item.due_on }}</span></p>
                <TButton v-if="item.kind.startsWith('RACI')" size="sm" variant="secondary" @click="openSection('Matriz RACI')">Ir a la matriz</TButton>
                <TButton v-if="item.kind.startsWith('Guardia')" size="sm" variant="secondary" @click="openSection('Guardias')">Ir a guardias</TButton>
            </li>
        </ul>
    </section>
</template>
