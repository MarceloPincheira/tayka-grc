<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import PositionHint from '../../Design/PositionHint.vue'
import PositionField from '../../Design/PositionField.vue'
import PostForm from './PostForm.vue'
import TextInput from './TextInput.vue'
import WorkDialog from './WorkDialog.vue'
import { nameFor, type Controls } from './types'

const props = defineProps<{ data:Controls; mode:'scope'|'decide'; editionId?:number }>()
const emit = defineEmits<{ close:[] }>()
const page = usePage<{auth?: {nav:string[]; roles:string[]}}>()
const auth = computed(() => page.props.auth)
const creatingScope = ref(props.mode === 'scope' || !props.data.scopes.length)
const title = computed(() => creatingScope.value ? 'Crear alcance del SGSI' :
    props.data.positions.length ? 'Registrar aplicabilidad' : 'Cargo responsable')
const scopeId = ref<number|''>(props.data.scopes.length === 1 ? props.data.scopes[0].id : '')
const scope = computed(() => props.data.scopes.find(s => s.id === scopeId.value))
const created = ref(false)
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
            <label>Empresa<select required name="company_id"><option v-for="c in data.companies" :key="c.id" :value="c.id">{{c.name}}</option></select></label>
            <TextInput name="service" label="Servicio"/>
            <label>Desde<input type="date" required name="period_from" :value="data.today"></label>
            <label>Hasta<input type="date" required name="period_until"></label>
            <label>Procesos<textarea name="processes" required maxlength="4000"/></label>
            <label>Partes interesadas<textarea name="stakeholders" required maxlength="4000"/></label>
            <label class="col-span-full">Necesidades<textarea name="needs" required maxlength="4000"/></label>
            <TextInput name="cis_edition" optional label="Edición de CIS Controls"/>
            <label>Grupo de implementación<select name="cis_group"><option value="">Sin CIS</option><option v-for="i in 3" :key="i" :value="i">IG{{i}}</option></select></label>
        </PostForm>
        <p v-else-if="!data.editions.length" class="text-muted">Primero añade una edición de control en Marcos y alcances.</p>
        <template v-else-if="!data.positions.length">
            <PostForm v-if="auth?.roles.includes('oficial')" action="/organizacion/catalogos" submit="Guardar cargo">
                <p class="col-span-full text-muted">Para continuar, registra el primer cargo responsable del grupo. Podrás asignarle un titular en Organización.</p>
                <input type="hidden" name="type" value="positions">
                <TextInput name="name" label="Nombre del cargo" hint="Por ejemplo, OSI o CTO"/>
            </PostForm>
            <PositionHint v-else :positions="data.positions" :staffed="data.staffed"/>
        </template>
        <PostForm v-else action="/controles/decisiones" submit="Guardar decisión" @saved="emit('close')">
            <p v-if="created" role="status" class="col-span-full text-success">Alcance creado y seleccionado. Completa la decisión para registrarla en la SoA.</p>
            <label class="col-span-full">Alcance<select v-model="scopeId" name="scope_id" required>
                <option disabled value="">Selecciona un alcance</option>
                <option v-for="s in data.scopes" :key="s.id" :value="s.id">{{nameFor(data.companies,s.company_id)}} · {{s.service}} · {{s.period_from}} al {{s.period_until}}</option>
            </select></label>
            <label>Control y edición<select name="edition_id" required>
                <option value="" disabled :selected="!editionId">Selecciona un control</option>
                <option v-for="item in data.editions" :key="item.id" :value="item.id" :selected="item.id===editionId">{{item.code}} · {{item.name}} · {{item.edition}}</option>
            </select></label>
            <label>Aplicabilidad<select name="applicable"><option value="1">Aplica</option><option value="0">No aplica</option></select></label>
            <PositionField :positions="data.positions" :staffed="data.staffed" :company-id="scope?.company_id"/>
            <label>Fecha de revisión<input type="date" required name="review_on"></label>
            <label class="col-span-full">Justificación de la decisión<textarea name="justification" required maxlength="4000"/></label>
        </PostForm>
    </WorkDialog>
</template>
