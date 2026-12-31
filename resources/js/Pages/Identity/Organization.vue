<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3'
import { Image, Pencil, Plus, Search } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import { defaultRegistrar, groupSettings } from '../../sharedSgsi'
import TField from '../../Design/TField.vue'
import SelectEntry from './Shared/SelectEntry.vue'
import IdentityDialog from './Shared/IdentityDialog.vue'
import GroupLogoEditor from './Organization/GroupLogoEditor.vue'
import { logoAlignments } from './Organization/groupLogo'
import Profiles from './Organization/Profiles.vue'
import OrganizationCatalogs from './Organization/OrganizationCatalogs.vue'
import Assignments from './Organization/Assignments.vue'
import Responsibilities from './Organization/Responsibilities.vue'
import { catalogFromQuery, currentHolders, normalize, organizationTab, organizationTitles, profileFromQuery, searchAfterRename, type Company, type Directory } from './Organization/organization'

const data = defineProps<Directory>()
const page = usePage()
const params = new URL(page.url, 'https://tayka.local').searchParams
const catalog = ref(catalogFromQuery(params.get('catalog')))
const tab = ref(organizationTab(params, data.functional))
const selectedPerson = ref(profileFromQuery(params, data.people, data.users))
const linkedPerson = computed(() => data.people.find(person => person.id === selectedPerson.value))
const missingPerson = computed(() => (params.has('persona') || params.has('cuenta')) && !linkedPerson.value)
const assigningPerson = ref<number>()
const holders = computed(() => data.functional ? currentHolders(data.assignments, data.people) : undefined)
const title = computed(() => organizationTitles[tab.value])
function selectPerson(id: number) {
    selectedPerson.value = id
    openSection('personas')
}
function openSection(target: typeof tab.value, kind = catalog.value) {
    tab.value = target
    catalog.value = kind
    const url = new URL(page.url, 'https://tayka.local')
    url.searchParams.set('tab', target)
    url.searchParams.delete('cuenta')
    if (target === 'personas' && selectedPerson.value) url.searchParams.set('persona', String(selectedPerson.value))
    else url.searchParams.delete('persona')
    if (target === 'catalogos') url.searchParams.set('catalog', kind)
    else url.searchParams.delete('catalog')
    const path = url.pathname + url.search
    if (page.url !== path) router.replace({ url: path, preserveScroll: true, preserveState: true })
}
onMounted(() => {
    if (params.has('tab') && params.get('tab') !== tab.value) openSection(tab.value)
})
const company = useForm({ name: '', country: '', revision: undefined as string | undefined })
const companyId = ref<number>()
const group = useForm({ enabled: false, name: '', revision: 0, shared_sgsi: false, registration_company_id: null as number | null })
const documentManager = computed(() => data.companies.find(c => c.id === data.corporateGroup.registration_company_id))
const naming = ref(false)
const editingLogo = ref(false)
function editGroup() {
    group.enabled = !!data.corporateGroup.name
    group.name = data.corporateGroup.name ?? ''
    group.revision = data.corporateGroup.revision
    group.shared_sgsi = !!data.corporateGroup.registration_company_id
    group.registration_company_id = defaultRegistrar(data.companies, data.corporateGroup.registration_company_id)
    group.clearErrors()
    naming.value = true
}
function saveGroup() {
    group.transform(groupSettings).put('/organizacion/grupo', { preserveScroll: true, onSuccess: () => { naming.value = false } })
}
const person = useForm({ name: '', contact: '', company_id: null as number | null })
const showForm = ref(false)
const registering = ref(false)
const query = ref('')
const companiesFound = computed(() => data.companies.filter(item => normalize(item.name + ' ' + item.country).includes(normalize(query.value.trim()))))
function openCompany(item?: Company) {
    company.clearErrors()
    companyId.value = item?.id
    company.name = item?.name ?? ''
    company.country = item?.country ?? ''
    company.revision = item?.revision
    registering.value = true
}
function saveCompany() {
    const options = {
        preserveScroll: true,
        onSuccess() {
            registering.value = false
            query.value = searchAfterRename(query.value, company.name, company.country)
        },
    }
    if (companyId.value) company.patch('/organizacion/empresas/' + companyId.value, options)
    else company.post('/organizacion/empresas', options)
}
const finish = useForm({})
const ready = computed(() => data.users.some(item => item.roles.includes('oficial') && item.active))

function createPerson() {
    const existing = new Set(data.people.map(p => p.id))
    person.post('/organizacion/personas', { preserveScroll: true, onSuccess() {
        const created = data.people.filter(p => !existing.has(p.id) && p.name === person.name.trim())
        if (created.length === 1) selectPerson(created[0].id)
        person.reset()
        showForm.value = false
    } })
}
</script>

<template>
    <Head :title />
    <header class="mb-5">
        <h1 class="text-[32px] leading-10 font-extrabold">{{ title }}</h1>
    </header>
    <section v-if="bootstrap" class="ds-panel mb-5 border-info/30 bg-info-soft">
        <h2 class="ds-title">Configurar la instalación</h2>
        <p class="mt-2 leading-6">Crea la ficha y la cuenta del oficial. En <Link href="/accesos" class="font-semibold text-brand underline">Accesos</Link>, solicita el rol de oficial de seguridad y aprueba la solicitud.</p>
        <p class="mt-2 mb-4">Al finalizar se cerrará esta sesión y quedará desactivada la cuenta de arranque.</p>
        <TButton :disabled="!ready" :loading="finish.processing" @click="finish.post('/organizacion/finalizar')">Finalizar arranque</TButton>
    </section>
    <section v-if="missingPerson && (tab === 'personas' || tab === 'asignaciones')" class="ds-panel grid justify-items-start gap-3" role="status">
        <h2 class="ds-title">La ficha solicitada no está disponible.</h2>
        <Link href="/organizacion?tab=personas" class="font-semibold text-brand hover:underline">Volver al directorio</Link>
    </section>
    <div v-else-if="tab === 'personas'" class="grid gap-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="mr-auto">
                <h2 class="ds-title">Directorio · {{ people.length }}</h2>
                <p v-if="functional" class="ds-description">Para incorporar a alguien a la nómina, crea su ficha y asígnale un cargo.</p>
            </div>
            <Link v-if="functional" href="/inventario?tab=assets" class="font-semibold text-brand hover:underline">Ver inventario de activos</Link>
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
        <Profiles v-if="people.length" :selected-person :people :users :companies :employments :can-manage-access="functional || bootstrap"
            :holdings="holders?.byPerson" :positions="catalogs.positions" @select="selectPerson" @assign="assigningPerson = $event" />
        <p v-else class="ds-panel text-muted">Crea la primera ficha para registrar una persona. Después podrás habilitar su cuenta.</p>
        <Assignments v-if="functional && assigningPerson" :data :person-id="assigningPerson" @close="assigningPerson = undefined" />
    </div>
    <section v-else-if="tab === 'empresas'" class="ds-panel grid gap-5">
        <div class="grid gap-4 rounded-xl bg-soft p-4" :class="{ 'xl:grid-cols-2': functional && groupLogo }">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="ds-label">{{ corporateGroup.name ? 'Grupo empresarial' : 'Organización del SGSI' }}</p>
                    <p v-if="corporateGroup.name" class="mt-1 font-semibold wrap-anywhere">{{ corporateGroup.name }}</p>
                    <p v-if="documentManager" class="mt-1 text-sm wrap-anywhere text-muted">Administra los documentos nuevos · {{ documentManager.name }}</p>
                    <p v-else class="mt-1 text-sm text-muted">La empresa se elige al crear cada documento.</p>
                </div>
                <TButton variant="secondary" aria-haspopup="dialog" @click="editGroup">Configurar SGSI</TButton>
            </div>
            <div v-if="functional && groupLogo" class="flex flex-wrap items-center gap-3 border-t border-line pt-4 xl:border-t-0 xl:border-l xl:pt-0 xl:pl-4">
                <img v-if="groupLogo.url" :src="groupLogo.url" alt="Logo de la organización" class="h-12 w-20 rounded-md border border-line bg-[#fff] object-contain p-1" />
                <div class="flex-auto">
                    <p class="ds-label">Logo en documentos</p>
                    <p class="mt-1 text-sm text-muted">{{ groupLogo.url ? logoAlignments[groupLogo.alignment] + ' · ' + groupLogo.width + ' px' : 'Sin logo en Word y Markdown' }}</p>
                </div>
                <TButton variant="secondary" aria-haspopup="dialog" @click="editingLogo = true">
                    <template #icon><Image /></template>Configurar logo
                </TButton>
            </div>
        </div>
        <GroupLogoEditor v-if="editingLogo && functional && groupLogo" :saved="groupLogo" @close="editingLogo = false" />
        <IdentityDialog v-if="naming" title="Configurar SGSI" submit="Guardar configuración" :busy="group.processing"
            :disabled="group.enabled && group.shared_sgsi && !group.registration_company_id"
            :errors="group.errors" @save="saveGroup" @close="naming = false">
            <label class="flex cursor-pointer items-center gap-3 rounded-lg bg-soft p-3 font-semibold">
                <input v-model="group.enabled" type="checkbox" class="size-4 shrink-0 accent-brand" />
                Usar un grupo empresarial
            </label>
            <p v-if="!group.enabled" class="text-sm text-muted">
                Al guardar, cada documento nuevo se registrará en la empresa que elijas.
                Las versiones y los certificados anteriores conservarán sus datos.
            </p>
            <TField v-else v-model="group.name" label="Nombre del grupo" required maxlength="255"
                hint="Este nombre identifica al conjunto de empresas y debe ser distinto de sus razones sociales." />
            <fieldset v-if="group.enabled" class="grid gap-2">
                <legend class="mb-2 font-semibold">Custodia de documentos nuevos</legend>
                <label class="flex cursor-pointer items-start gap-3 rounded-lg border p-3"
                    :class="group.shared_sgsi ? 'border-brand bg-soft' : 'border-line'">
                    <input v-model="group.shared_sgsi" type="radio" name="shared_sgsi" :value="true"
                        aria-label="Una empresa custodia los documentos del grupo" class="mt-1 size-4 shrink-0 accent-brand" />
                    <span><strong>Una empresa custodia los documentos del grupo</strong>
                        <span class="mt-1 block text-sm text-muted">Las nuevas versiones llevarán el nombre del grupo.</span>
                    </span>
                </label>
                <label class="flex cursor-pointer items-start gap-3 rounded-lg border p-3"
                    :class="!group.shared_sgsi ? 'border-brand bg-soft' : 'border-line'">
                    <input v-model="group.shared_sgsi" type="radio" name="shared_sgsi" :value="false"
                        class="mt-1 size-4 shrink-0 accent-brand" />
                    <strong>Elegir la empresa en cada documento</strong>
                </label>
            </fieldset>
            <div v-if="group.enabled && group.shared_sgsi" class="grid gap-1.5">
                <template v-if="companies.length">
                    <SelectEntry v-model="group.registration_company_id" :options="companies" described-by="document-manager-help"
                        label="¿Qué empresa administrará los nuevos documentos del grupo?" />
                    <p id="document-manager-help" class="text-sm text-muted">Los documentos nuevos usarán sus permisos y reglas de revisión.</p>
                </template>
                <p v-else role="status" class="text-sm text-muted">Registra la primera empresa antes de asignar la custodia.</p>
            </div>
            <p v-if="group.enabled" class="rounded-lg bg-soft p-3 text-sm text-muted">La declaración de alcance define qué sociedades integran el SGSI. Se gestiona en Controles.</p>
        </IdentityDialog>
        <header class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="ds-title">Empresas registradas · {{ companies.length }}</h2>
            <TButton aria-haspopup="dialog" @click="openCompany()"><template #icon><Plus /></template>Registrar empresa</TButton>
        </header>
        <p v-if="corporateGroup.name" class="text-muted">La declaración de alcance identifica a las sociedades incluidas en el SGSI. El certificado indica cuáles están certificadas.
            <Link v-if="canManageGroupScope" href="/controles?tab=grupo" class="font-semibold text-brand underline">Gestionar la declaración de alcance del grupo</Link>
            <span v-else>Solicita esta información a quien gestiona los controles del grupo.</span>
        </p>
        <div v-if="companies.length" class="max-w-md">
            <TField v-model="query" type="search" label="Buscar empresa" placeholder="Nombre o ubicación"><template #icon><Search /></template></TField>
        </div>
        <p v-if="!companies.length" class="rounded-lg bg-soft p-4 text-muted">Registra la primera empresa para asignar cargos en ella.</p>
        <div v-else-if="!companiesFound.length" role="status" class="flex flex-wrap items-center gap-3 text-muted">
            Sin coincidencias. <TButton variant="ghost" @click="query = ''">Limpiar búsqueda</TButton>
        </div>
        <ul v-else class="divide-y divide-line wrap-anywhere">
            <li v-for="item in companiesFound" :key="item.id" class="flex flex-wrap items-center justify-between gap-2 py-3">
                <div class="min-w-0 flex-auto"><strong>{{ item.name }}</strong><p class="text-sm text-muted">{{ item.country }}</p></div>
                <span v-if="holders" class="text-sm text-muted">Titulares vigentes · {{ holders.byCompany.get(item.id)?.size ?? 0 }}</span>
                <TButton size="sm" variant="secondary" aria-haspopup="dialog" :aria-label="'Editar empresa ' + item.name" @click="openCompany(item)">
                    <template #icon><Pencil /></template>Editar
                </TButton>
            </li>
        </ul>
        <IdentityDialog v-if="registering" :title="companyId ? 'Editar empresa' : 'Registrar empresa'" :submit="companyId ? 'Guardar cambios' : 'Guardar empresa'"
            :busy="company.processing" :disabled="!!company.errors.revision" :errors="company.errors" @save="saveCompany" @close="registering = false">
            <TField v-model="company.name" label="Razón social" required maxlength="255" />
            <TField v-model="company.country" label="País" maxlength="255" required />
            <p v-if="companyId" class="text-sm text-muted">La empresa conserva sus vínculos, titulares e historial. Los registros actuales mostrarán los datos corregidos.</p>
        </IdentityDialog>
    </section>
    <OrganizationCatalogs v-else-if="tab === 'catalogos'" :data :kind="catalog" @select="openSection('catalogos', $event)" />
    <Assignments v-else-if="tab === 'asignaciones'" :data :for-person="linkedPerson" @manage="openSection('catalogos')" />
    <Responsibilities v-else :data :tab @select="openSection" />
</template>
