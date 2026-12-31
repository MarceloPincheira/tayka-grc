<script setup lang="ts">
import { computed, nextTick, ref, shallowRef } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { Building2, FileCheck2, Plus } from 'lucide-vue-next'
import TField from '../../../Design/TField.vue'
import TButton from '../../../Design/TButton.vue'
import TStatus from '../../../Design/TStatus.vue'
import PostForm from '../Evidence/PostForm.vue'
import TextInput from '../Shared/TextInput.vue'
import WorkDialog from '../Shared/WorkDialog.vue'
import { matches, type Company, type GroupDeclaration, type FrameworkAccess } from '../types'

const props = defineProps<{ access: FrameworkAccess, companies: Company[], declarations: GroupDeclaration[], corporateName?: string | null }>()
const page = usePage<{ today: string, auth: { nav: string[] } }>()
const previous = computed(() => props.declarations[0])
const latest = computed(() => previous.value?.group_name === props.corporateName ? previous.value : undefined)
const certificate = computed(() => props.declarations.find(item => item.current))
const excluded = computed(() => {
    const included = new Set(latest.value?.companies.map(company => company.id))
    return props.companies.filter(company => !included.has(company.id))
})
const heading = ref<HTMLElement>()
const editor = shallowRef<{ previous?: GroupDeclaration, name: string }>()
const issuing = shallowRef<GroupDeclaration>()
const selected = ref<number[]>([])
const statement = ref('')
const search = ref('')
const issuedOn = ref('')
const url = '/controles/declaraciones'

function edit() {
    if (!props.corporateName) return
    // La versión de partida se conserva si otra persona publica cambios mientras se edita.
    editor.value = { previous: previous.value, name: props.corporateName }
    search.value = ''
    statement.value = latest.value?.statement ?? ''
    selected.value = (latest.value?.companies ?? props.companies).map(company => company.id)
}

function date(value: string) {
    return value.slice(0, 10).split('-').reverse().join('/')
}

async function saved() {
    editor.value = undefined
    issuing.value = undefined
    await nextTick()
    heading.value?.focus({ preventScroll: true })
}
</script>

<template>
    <div class="grid gap-5 wrap-anywhere">
        <div v-if="corporateName" class="grid items-start gap-5 xl:grid-cols-2">
            <section class="ds-panel grid gap-4" aria-labelledby="group-declaration">
                <header class="flex flex-wrap items-center justify-between gap-3">
                    <h2 id="group-declaration" ref="heading" tabindex="-1">Declaración de alcance</h2>
                    <TButton v-if="access.declaration && companies.length" :variant="previous ? 'secondary' : 'primary'" @click="edit">
                        <template #icon><Plus /></template>{{ previous ? 'Nueva versión' : 'Crear declaración' }}
                    </TButton>
                </header>
                <h3>{{ corporateName }}</h3>
                <template v-if="latest">
                    <div>
                        <p class="ds-label">Versión {{ latest.version }} · {{ date(latest.created_at) }}</p>
                        <p class="mt-2 whitespace-pre-line">{{ latest.statement }}</p>
                    </div>
                    <div>
                        <h3 class="flex items-center gap-2"><Building2 :size="18" aria-hidden="true" />Sociedades declaradas · {{ latest.companies.length }}</h3>
                        <ul aria-label="Sociedades declaradas" class="mt-2 divide-y divide-line">
                            <li v-for="company in latest.companies" :key="company.id" class="py-2">{{ company.name }} · {{ company.country }}</li>
                        </ul>
                    </div>
                    <div v-if="excluded.length" class="grid gap-2 rounded-lg bg-warning-soft p-4">
                        <TStatus tone="warning" class="justify-self-start">Sociedades sin incluir · {{ excluded.length }}</TStatus>
                        <p>Para ampliar el alcance, incorpora las sociedades en una nueva versión y solicita otra certificación del grupo.</p>
                        <details>
                            <summary>Ver sociedades sin incluir</summary>
                            <ul class="max-h-48 space-y-2 overflow-auto">
                                <li v-for="company in excluded" :key="company.id">{{ company.name }} · {{ company.country }}</li>
                            </ul>
                        </details>
                    </div>
                </template>
                <p v-else-if="previous" class="ds-description">El nombre del grupo cambió. Publica una nueva versión para usar el alcance conjunto. Las anteriores siguen disponibles en el historial.</p>
                <p v-else-if="companies.length" class="ds-description">Define las actividades del SGSI y las empresas que abarca.</p>
                <div v-else class="grid gap-2">
                    <p>Registra al menos una sociedad para declarar el alcance del grupo.</p>
                    <Link v-if="page.props.auth.nav.includes('/organizacion')" href="/organizacion?tab=empresas">Registrar empresa en Organización</Link>
                    <p v-else>Solicita el alta a quien administra la organización.</p>
                </div>
            </section>

            <section class="ds-panel grid gap-4" aria-labelledby="group-certification">
                <header class="flex flex-wrap items-center justify-between gap-3">
                    <h2 id="group-certification">Certificación del grupo</h2>
                    <TStatus :tone="certificate ? 'success' : 'neutral'">{{ certificate ? 'Certificado vigente' : 'Sin certificado vigente' }}</TStatus>
                </header>
                <template v-if="certificate">
                    <div>
                        <p class="ds-label">Versión {{ certificate.version }} · Emitido para {{ certificate.group_name }}</p>
                        <h3 class="mt-1">{{ certificate.certificate_reference }}</h3>
                        <p>{{ certificate.certifier }}</p>
                        <p v-if="certificate.certified_on && certificate.valid_until" class="ds-description">
                            Del {{ date(certificate.certified_on) }} al {{ date(certificate.valid_until) }}
                        </p>
                    </div>
                    <div>
                        <h3 class="flex items-center gap-2"><FileCheck2 :size="18" aria-hidden="true" />Sociedades cubiertas por el certificado · {{ certificate.companies.length }}</h3>
                        <ul aria-label="Sociedades cubiertas por el certificado" class="mt-2 divide-y divide-line">
                            <li v-for="company in certificate.companies" :key="company.id" class="py-2">{{ company.name }} · {{ company.country }}</li>
                        </ul>
                    </div>
                </template>
                <p v-else-if="!latest" class="ds-description">La certificación corresponde al grupo. Crea la declaración de alcance para registrar una solicitud.</p>
                <p v-else-if="latest.certificate_reference" class="ds-description">El certificado ha vencido. Para renovar la certificación, registra una nueva versión del alcance.</p>
                <div v-if="latest && !latest.certificate_reference" class="grid gap-3 rounded-lg bg-soft p-4">
                    <h3>Certificación de la versión {{ latest.version }}</h3>
                    <p v-if="certificate">La cobertura del certificado vigente se mantiene hasta que se certifique la nueva versión o venza el certificado.</p>
                    <template v-if="latest.requested_at">
                        <p>Solicitud registrada el {{ date(latest.requested_at) }}. Registra el certificado cuando lo emita el organismo certificador.</p>
                        <TButton v-if="access.certify" class="justify-self-start" @click="issuing = latest; issuedOn = ''">Registrar certificado</TButton>
                    </template>
                    <template v-else>
                        <p>La solicitud queda registrada en Tayka GRC. El envío al organismo certificador se realiza fuera de la aplicación.</p>
                        <PostForm v-if="access.request" inline :action="url + '/' + latest.id + '/solicitar'" submit="Registrar solicitud de certificación" @saved="saved" />
                    </template>
                </div>
            </section>
        </div>

        <section v-if="declarations.length" class="ds-panel" aria-label="Historial de alcance">
            <h2 class="mb-3">Historial de alcance</h2>
            <details v-for="item in declarations" :key="item.id" class="border-t border-line py-3">
                <summary>Versión {{ item.version }} · {{ item.group_name }} · {{ date(item.created_at) }}</summary>
                <div class="grid gap-2">
                    <p class="whitespace-pre-line">{{ item.statement }}</p>
                    <ul class="list-inside list-disc">
                        <li v-for="company in item.companies" :key="company.id">{{ company.name }} · {{ company.country }}</li>
                    </ul>
                    <p>{{ item.requested_at ? 'Solicitud registrada el ' + date(item.requested_at) : 'Sin solicitud registrada' }}</p>
                    <p v-if="item.certified_on && item.valid_until">
                        {{ item.certifier }} · {{ item.certificate_reference }} · Del {{ date(item.certified_on) }} al {{ date(item.valid_until) }}
                    </p>
                </div>
            </details>
        </section>

        <WorkDialog v-if="corporateName && access.declaration && editor" :title="editor.previous ? 'Nueva versión del alcance' : 'Crear declaración de alcance'" @close="editor = undefined">
            <PostForm :action="url" submit="Guardar declaración" :disabled="!selected.length" @saved="saved">
                <input type="hidden" name="previous_id" :value="editor.previous?.id ?? ''">
                <p v-if="editor.previous" class="col-span-full text-muted">La versión {{ editor.previous.version }} se conservará en el historial. Deberás solicitar la certificación de la nueva versión.</p>
                <input type="hidden" name="group_name" :value="editor.name">
                <p class="col-span-full">Grupo empresarial · <strong>{{ editor.name }}</strong></p>
                <label class="col-span-full">Alcance del SGSI
                    <textarea v-model="statement" rows="4" name="statement" required maxlength="4000" />
                </label>
                <fieldset class="col-span-full grid gap-2">
                    <legend class="font-semibold">Sociedades incluidas</legend>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p role="status" class="text-sm text-muted">{{ selected.length ? selected.length + ' de ' + companies.length + ' seleccionadas' : 'Selecciona al menos una sociedad.' }}</p>
                        <TButton size="sm" variant="ghost" @click="selected = selected.length ? [] : companies.map(company => company.id)">
                            {{ selected.length ? 'Quitar selección' : 'Seleccionar todas' }}
                        </TButton>
                    </div>
                    <TField v-if="companies.length>5" v-model="search" type="search" label="Buscar sociedad por nombre o país" @keydown.enter.prevent/>
                    <p v-if="search && !companies.some(c=>matches(c.name+' '+c.country,search))" role="status" class="text-muted">Sin coincidencias. La selección se conserva.</p>
                    <div class="max-h-56 overflow-y-auto rounded-lg border border-line p-3">
                        <label v-for="company in companies" v-show="matches(company.name+' '+company.country,search)" :key="company.id">
                            <input v-model="selected" type="checkbox" name="company_ids[]" :value="company.id">
                            {{ company.name }} · {{ company.country }}
                        </label>
                    </div>
                </fieldset>
            </PostForm>
        </WorkDialog>
        <WorkDialog v-if="corporateName && access.certify && issuing" title="Registrar certificado" @close="issuing = undefined">
            <PostForm :action="url + '/' + issuing.id + '/certificar'" submit="Guardar certificado" @saved="saved">
                <p class="col-span-full text-muted">Registra los datos del certificado externo de {{ issuing.group_name }} para la versión {{ issuing.version }} de la declaración.</p>
                <TextInput name="certificate_reference" label="Referencia del certificado" />
                <TextInput name="certifier" label="Organismo certificador" />
                <label>Fecha de emisión<input v-model="issuedOn" type="date" name="certified_on" required :max="page.props.today"></label>
                <label>Válido hasta<input type="date" name="valid_until" required :min="issuedOn"></label>
            </PostForm>
        </WorkDialog>
    </div>
</template>
