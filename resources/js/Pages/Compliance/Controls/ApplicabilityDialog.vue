<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { matchesGroupDeclaration } from '../../../sharedSgsi'
import CompanySelection from '../../../Design/CompanySelection.vue'
import PositionHint from '../../../Design/PositionHint.vue'
import PositionField from '../../../Design/PositionField.vue'
import PostForm from '../Evidence/PostForm.vue'
import TextInput from '../Shared/TextInput.vue'
import WorkDialog from '../Shared/WorkDialog.vue'
import { nameFor, type Controls } from '../types'
import { pendingCompanies, scopeKey } from './applicability'

const props = defineProps<{ data:Controls; mode:'scope'|'decide'; editionId?:number }>()
const emit = defineEmits<{ close:[] }>()
const page = usePage<{auth?: {nav:string[]; roles:string[]}}>()
const auth = computed(() => page.props.auth)
const creatingScope = ref(props.mode === 'scope' || !props.data.scopes.length)
const title = computed(() => creatingScope.value ? 'Crear alcance del SGSI' :
    props.data.positions.length ? 'Registrar aplicabilidad' : 'Cargo responsable')
const activeDeclarations = computed(() => new Map(props.data.declarations
    .filter(item => props.data.corporateName && item.group_name === props.data.corporateName)
    .map(item => [item.id, item])))
const latest = computed(() => activeDeclarations.value.get(props.data.declarations[0]?.id))
const commonScope = computed(() => matchesGroupDeclaration(props.data.companies, latest.value?.companies))
const collective = ref(!!latest.value)
const companyId = ref<number|''>(props.data.companies.length === 1 ? props.data.companies[0].id : '')
const options = computed(() => {
    const group = new Map<string,number>()
    for (const s of props.data.scopes) {
        const key = s.declaration_id && activeDeclarations.value.has(s.declaration_id) ? scopeKey(s) : String(s.id)
        group.set(key,Math.min(group.get(key) ?? s.id,s.id))
    }
    const ids = new Set(group.values())
    return props.data.scopes.filter(s => ids.has(s.id))
})
const scopeId = ref<number|''>(options.value.length === 1 ? options.value[0].id : '')
const scope = computed(() => props.data.scopes.find(s => s.id === scopeId.value))
const declaration = computed(() => scope.value?.declaration_id ? activeDeclarations.value.get(scope.value.declaration_id) : undefined)
const edition = ref<number|''>(props.editionId ?? '')
const controlId = computed(() => props.data.editions.find(item => item.id === edition.value)?.control_id)
const companies = computed(() => {
    if (!declaration.value || !scope.value || !controlId.value) return []
    const decided = props.data.decidedScopes[controlId.value] ?? []
    return pendingCompanies(declaration.value.companies, scope.value, props.data.scopes, decided)
})
const selected = ref<number[]>([])
watch([scopeId, controlId], () => {
    selected.value = companies.value.map(company => company.id)
}, { immediate: true })
const targets = computed(() => companies.value.filter(company => selected.value.includes(company.id)))
const created = ref(false)
const from = ref(props.data.today)
function scopeName(item:Controls['scopes'][number]) {
    const version = item.declaration_id ? activeDeclarations.value.get(item.declaration_id) : undefined
    return version ? 'Empresas declaradas · Versión ' + version.version : nameFor(props.data.companies,item.company_id)
}
function scopeCreated() {
    if (props.mode === 'scope') return emit('close')
    const id = page.flash.created_scope_id
    creatingScope.value = false
    if (typeof id === 'number') {
        scopeId.value = id
        created.value = true
    }
}
</script>

<template>
    <WorkDialog :key="title" :title @close="emit('close')">
        <div v-if="!data.companies.length" class="grid gap-3">
            <p>Para crear el alcance del SGSI necesitas registrar una empresa.</p>
            <Link v-if="auth?.nav.includes('/organizacion')" href="/organizacion?tab=empresas">Registrar empresa en Organización</Link>
            <p v-else>Solicita el alta de la empresa a quien administra la organización.</p>
        </div>
        <PostForm v-else-if="creatingScope" action="/controles/alcances" submit="Guardar alcance" @saved="scopeCreated">
            <p v-if="mode==='decide'" class="col-span-full rounded-lg bg-soft p-3 text-muted">Para registrar la aplicabilidad, crea el primer alcance del SGSI. Al guardarlo, quedará seleccionado en la decisión.</p>
            <div class="col-span-full grid gap-2">
                <p v-if="data.corporateName && !commonScope && data.frameworkAccess.view" class="text-muted">
                    <template v-if="latest">La declaración de alcance aún no incluye a todas las empresas de {{ data.corporateName }}.</template>
                    <template v-else>Aún no hay una declaración de alcance para {{ data.corporateName }}. Créala para incluir al grupo o elige una empresa para este servicio.</template>
                    <Link href="/controles?tab=grupo">Revisar alcance del grupo</Link>
                </p>
                <fieldset v-if="latest" class="min-w-0">
                    <legend class="text-sm font-medium">Alcance del servicio</legend>
                    <div class="flex flex-wrap gap-x-4">
                        <label class="min-h-11 cursor-pointer"><input v-model="collective" type="radio" name="destination" :value="true">Todas las empresas declaradas ({{ latest.companies.length }})</label>
                        <label class="min-h-11 cursor-pointer"><input v-model="collective" type="radio" name="destination" :value="false">Una empresa</label>
                    </div>
                </fieldset>
                <template v-if="latest && collective">
                    <input type="hidden" name="declaration_id" :value="latest.id">
                    <p v-if="commonScope" class="text-muted">Declaración v{{ latest.version }} · Cada empresa conservará sus propias evaluaciones y evidencias.</p>
                    <p v-else class="text-muted">El servicio se aplicará a {{latest.companies.map(c=>c.name).join(', ')}}. El seguimiento del servicio es independiente de la certificación.</p>
                </template>
                <template v-else>
                    <label>Empresa<select v-model="companyId" name="company_id" required>
                        <option value="" disabled>Selecciona una empresa</option>
                        <option v-for="c in data.companies" :key="c.id" :value="c.id">{{c.name}}</option>
                    </select></label>
                    <p v-if="companyId!==''" class="text-muted">El servicio se seguirá en la sociedad seleccionada.</p>
                </template>
            </div>
            <TextInput name="service" label="Servicio" class="col-span-full"/>
            <label>Desde<input v-model="from" type="date" required name="period_from"></label>
            <label>Hasta<input type="date" required name="period_until" :min="from"></label>
            <label>Procesos<textarea name="processes" required maxlength="4000"/></label>
            <label>Partes interesadas<textarea name="stakeholders" required maxlength="4000"/></label>
            <label class="col-span-full">Necesidades<textarea name="needs" required maxlength="4000"/></label>
            <p class="col-span-full text-muted">Si usas CIS Controls, indica tanto la edición como el grupo de implementación.</p>
            <TextInput name="cis_edition" optional label="Edición de CIS Controls"/>
            <label>Grupo de implementación<select name="cis_group"><option value="">Sin CIS</option><option v-for="i in 3" :key="i" :value="i">IG{{i}}</option></select></label>
        </PostForm>
        <p v-else-if="!data.editions.length" class="text-muted">Primero añade una edición de control en Marcos y alcances.</p>
        <template v-else-if="!data.positions.length">
            <PostForm v-if="auth?.roles.includes('oficial')" action="/organizacion/catalogos" submit="Guardar cargo">
                <p class="col-span-full text-muted">Para continuar, registra el primer cargo responsable. Podrás asignarle un titular en Organización.</p>
                <input type="hidden" name="type" value="positions">
                <TextInput name="name" label="Nombre del cargo" hint="Por ejemplo, OSI o CTO"/>
            </PostForm>
            <PositionHint v-else :positions="data.positions" :staffed="data.staffed"/>
        </template>
        <PostForm v-else action="/controles/decisiones" submit="Guardar decisión" :disabled="!!declaration && !targets.length" @saved="emit('close')">
            <p v-if="created" role="status" class="col-span-full text-success">Alcance creado y seleccionado. Completa la decisión para registrarla en la SoA.</p>
            <label class="col-span-full">Control y edición<select v-model="edition" name="edition_id" required>
                <option value="" disabled>Selecciona un control</option>
                <option v-for="item in data.editions" :key="item.id" :value="item.id">{{item.code}} · {{item.name}} · {{item.edition}}</option>
            </select></label>
            <label class="col-span-full">Alcance<select v-model="scopeId" name="scope_id" required>
                <option disabled value="">Selecciona un alcance</option>
                <option v-for="s in options" :key="s.id" :value="s.id">{{scopeName(s)}} · {{s.service}} · {{s.period_from}} al {{s.period_until}}</option>
            </select></label>
            <template v-if="declaration">
                <input type="hidden" name="declaration_id" :value="declaration.id">
                <input v-if="!targets.length" type="hidden" name="company_ids" value="">
                <div v-if="controlId" class="col-span-full grid min-w-0 gap-2">
                    <CompanySelection v-if="companies.length" v-model="selected" :companies name="company_ids" label="Empresas para esta decisión"/>
                    <p v-if="companies.length < declaration.companies.length" role="status" class="text-muted">
                        {{companies.length ? 'Se omiten las empresas que ya tienen una decisión para este control.' : 'Todas las empresas de este alcance ya tienen una decisión para este control.'}}
                    </p>
                </div>
            </template>
            <label>Aplicabilidad<select name="applicable"><option value="1">Aplica</option><option value="0">No aplica</option></select></label>
            <PositionField :positions="data.positions" :staffed="data.staffed" :company-id="declaration ? undefined : scope?.company_id" :companies="targets"/>
            <label>Fecha de revisión<input type="date" required name="review_on"></label>
            <label class="col-span-full">Justificación de la decisión<textarea name="justification" required maxlength="4000"/></label>
        </PostForm>
    </WorkDialog>
</template>
