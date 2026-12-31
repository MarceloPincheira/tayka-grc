<script setup lang="ts">
import { computed, nextTick, ref, shallowRef } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import TButton from '../../../Design/TButton.vue'
import { BookOpen, Pencil, Plus } from 'lucide-vue-next'
import IdentityDialog from '../Shared/IdentityDialog.vue'
import CatalogEditor from './CatalogEditor.vue'
import TStatus from '../../../Design/TStatus.vue'
import SelectEntry from '../Shared/SelectEntry.vue'
import { functionChoices } from './positionFunctions'
import { assignmentDraft, catalogs, filterAssignments, interval, nameOf, period, type Assignment, type Catalog, type CatalogEntry, type Directory, type Person, type Vacancy } from './organization'

const props = defineProps<{ data: Directory, vacancy?: Vacancy, personId?: number, forPerson?: Person }>()
const emit = defineEmits<{ manage: [], close: [] }>()
const catalogEditor = shallowRef<{ kind: Catalog, entry?: CatalogEntry }>()
function selectEntry(id: number) {
    if (catalogEditor.value) form[catalogs[catalogEditor.value.kind].key] = id
}
const form = useForm(assignmentDraft(props.vacancy, props.personId))
const selectedFunction = computed(() => props.data.catalogs.functions.find(item => item.id === form.function_id))
const choices = computed(() => functionChoices(props.data.catalogs.functions, props.data.positionFunctions, form.position_id))
const scope = ref<number | null>(null)
const closing = ref<Assignment>()
const editing = ref(!!props.vacancy || !!props.personId)
const state = ref('')
const available = computed(() => props.data.people.filter(p => !p.terminated_at && p.id !== previous.value?.person_id))
const finish = useForm({})
const visible = computed(() => filterAssignments(props.data.assignments, props.forPerson?.id, scope.value, state.value))
const previous = computed(() => props.data.assignments.find(item => item.id === form.replaces_id))
function edit(item?: Assignment) {
    form.clearErrors()
    Object.assign(form, assignmentDraft(undefined, item ? undefined : props.forPerson?.id))
    form.company_id = item?.company_id ?? scope.value
    if (item) {
        form.area_id = item.area_id
        form.position_id = item.position_id
        form.function_id = item.function_id
        form.replaces_id = item.id
    }
    editing.value = true
}
function closeEditor() {
    if (props.vacancy || props.personId) emit('close')
    else editing.value = false
}
function save() {
    form.post('/organizacion/asignaciones', {
        preserveScroll: true,
        onSuccess: closeEditor,
    })
}
function closeAssignment() {
    if (!closing.value) return
    const id = closing.value.id
    finish.post('/organizacion/asignaciones/' + id + '/finalizar', {
        preserveScroll: true,
        async onSuccess() {
            closing.value = undefined
            state.value = ''
            await nextTick()
            document.getElementById('asignacion-' + id)?.focus()
        },
    })
}
</script>

<template>
    <div class="grid gap-5">
        <IdentityDialog v-if="editing" :title="previous ? 'Sustituir a ' + nameOf(data.people, previous.person_id) : 'Asignar titular'"
            :submit="previous ? 'Confirmar cambio' : 'Guardar asignación'" :busy="form.processing" :errors="form.errors"
            :disabled="!available.length || !data.companies.length" @save="save" @close="closeEditor">
            <div>
                <p v-if="vacancy && !vacancy.company_id" class="ds-description">Para esta responsabilidad compartida, elige la empresa donde la persona ejercerá el cargo.</p>
                <p v-else class="ds-description">La empresa indica dónde se ejerce el cargo. Puede ser distinta de la empresa contratante.</p>
                <p class="mt-1 text-sm text-muted">Asignar un cargo no concede permisos. Revisa las autorizaciones de la cuenta en Accesos.</p>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <SelectEntry v-model="form.company_id" label="Empresa" :options="data.companies" :disabled="!!previous || !!vacancy?.company_id" />
                <div v-for="(meta, kind) in catalogs" :key="kind" class="grid min-w-0 content-start gap-1">
                    <template v-if="kind === 'functions'">
                        <label class="grid min-w-0 content-start gap-1.5 font-medium">
                            Función
                            <select v-model="form.function_id" required :disabled="!!previous" class="ds-input w-full min-w-0 truncate font-normal disabled:bg-soft">
                                <option :value="null" disabled>Seleccionar…</option>
                                <optgroup v-if="choices.defined.length" label="Funciones del cargo">
                                    <option v-for="item in choices.defined" :key="item.id" :value="item.id">{{ item.name }}</option>
                                </optgroup>
                                <optgroup v-if="choices.others.length" :label="choices.defined.length ? 'Otras funciones' : 'Funciones disponibles'">
                                    <option v-for="item in choices.others" :key="item.id" :value="item.id">{{ item.name }}</option>
                                </optgroup>
                            </select>
                        </label>
                        <p v-if="form.position_id && !previous && (!choices.defined.length || choices.others.some(item => item.id === form.function_id))" class="text-xs text-muted">
                            {{ choices.defined.length ? 'Esta función solo se usará en la asignación.' : 'El cargo todavía no tiene funciones definidas. Puedes elegir una para esta asignación.' }}
                        </p>
                    </template>
                    <SelectEntry v-else v-model="form[meta.key]" :label="meta.singular" :options="data.catalogs[kind]" :disabled="!!previous || (!!vacancy && kind === 'positions')" />
                    <div v-if="!previous && (!vacancy || kind !== 'positions')" class="flex flex-wrap gap-1">
                        <TButton variant="ghost" size="sm" aria-haspopup="dialog" :disabled="form.processing" @click="catalogEditor = { kind }">
                            <template #icon><Plus /></template>{{ meta.create }}
                        </TButton>
                        <TButton v-if="form[meta.key]" variant="ghost" size="sm" aria-haspopup="dialog" :aria-label="meta.edit"
                            :disabled="form.processing" @click="catalogEditor = { kind, entry: data.catalogs[kind].find(entry => entry.id === form[meta.key]) }">
                            <template #icon><Pencil /></template>Editar
                        </TButton>
                    </div>
                </div>
                <div v-if="selectedFunction?.description" class="col-span-full rounded-xl bg-soft px-4 py-3" aria-live="polite">
                    <strong class="text-sm">Descripción de la función</strong>
                    <p class="mt-1 text-sm leading-6 whitespace-pre-line text-muted wrap-anywhere">{{ selectedFunction.description }}</p>
                </div>
                <SelectEntry v-model="form.person_id" label="Persona" :options="available" :disabled="!!personId || (!!forPerson && !previous)" />
                <label class="grid min-w-0 gap-1.5 font-medium">Inicio UTC · por defecto ahora<input v-model="form.starts_at" class="ds-input w-full min-w-0 font-normal" type="datetime-local" @input="form.clearErrors('starts_at', 'ends_at')"></label>
                <label class="grid min-w-0 gap-1.5 font-medium">Fin UTC · opcional<input v-model="form.ends_at" class="ds-input w-full min-w-0 font-normal" type="datetime-local" @input="form.clearErrors('ends_at')"></label>
            </div>
            <p v-if="!data.companies.length" class="text-muted">Registra una empresa en «Empresas» antes de asignar un titular.</p>
            <p v-if="!available.length" class="text-muted">Para asignar un titular necesitas una ficha activa en «Personas y cuentas»{{ previous ? ' distinta de la actual' : '' }}.</p>
        </IdentityDialog>
        <CatalogEditor v-if="catalogEditor" :data :kind="catalogEditor.kind" :entry="catalogEditor.entry" @saved="selectEntry" @close="catalogEditor = undefined" />
        <section v-if="!vacancy && !personId" class="ds-panel">
            <header class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 class="ds-title">Historial de asignaciones</h2>
                <div class="flex flex-wrap gap-2">
                    <TButton variant="secondary" @click="emit('manage')"><template #icon><BookOpen /></template>Gestionar catálogos</TButton>
                    <TButton v-if="!forPerson?.terminated_at" aria-haspopup="dialog" @click="edit()"><template #icon><Plus /></template>Asignar titular</TButton>
                </div>
            </header>
            <div v-if="forPerson" class="mb-4 flex flex-wrap items-center gap-x-5 gap-y-2 rounded-lg bg-soft p-4 wrap-anywhere">
                <strong class="mr-auto">{{ forPerson.name }} · Ficha #{{ forPerson.id }}</strong>
                <Link :href="'/organizacion?tab=personas&persona=' + forPerson.id" class="font-semibold text-brand hover:underline">Volver a la ficha</Link>
                <Link href="/organizacion?tab=asignaciones" class="font-semibold text-brand hover:underline">Ver todas las asignaciones</Link>
            </div>
            <div v-if="data.assignments.length" class="mb-4 grid grid-cols-1 items-end gap-4 sm:grid-cols-2">
                <SelectEntry v-model="scope" label="Filtrar por empresa" :options="data.companies" empty="Todas las empresas" />
                <label class="grid gap-1.5 font-medium">Estado
                    <select v-model="state" class="ds-input min-w-0 font-normal">
                        <option value="">Todos</option>
                        <option v-for="label in ['Vigente', 'Programada', 'Finalizada', 'Cancelada']" :key="label">{{ label }}</option>
                    </select>
                </label>
            </div>
            <p v-if="forPerson && !visible.length && !scope && !state" role="status" class="text-muted">Esta persona aún no tiene asignaciones.</p>
            <p v-else-if="!data.assignments.length" class="rounded-lg bg-soft p-4 text-muted">Asigna una persona a un cargo para registrar la empresa, el área, la función y el período.</p>
            <div v-else-if="!visible.length" role="status" class="flex flex-wrap items-center gap-3 text-muted">
                Sin asignaciones para este filtro. <TButton variant="ghost" @click="scope = null; state = ''">Limpiar filtros</TButton>
            </div>
            <ul class="divide-y divide-line wrap-anywhere">
                <li v-for="item in visible" :key="item.id" :id="'asignacion-' + item.id" tabindex="-1" class="flex flex-wrap items-center justify-between gap-3 py-4">
                    <div class="grid gap-1">
                        <strong>{{ nameOf(data.people, item.person_id) }} · {{ nameOf(data.companies, item.company_id) }}</strong>
                        <p>{{ nameOf(data.catalogs.areas, item.area_id) }} · {{ nameOf(data.catalogs.positions, item.position_id) }} · {{ nameOf(data.catalogs.functions, item.function_id) }}</p>
                        <p class="text-xs text-muted">{{ interval(item) }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <TStatus :tone="period(item) === 'Vigente' ? 'success' : 'neutral'">{{ period(item) }}</TStatus>
                        <TButton v-if="period(item) === 'Vigente' && item.company_id" size="sm" variant="secondary" aria-haspopup="dialog" @click="edit(item)">Cambiar titular</TButton>
                        <TButton v-if="['Vigente','Programada'].includes(period(item))" size="sm" variant="secondary"
                            @click="closing = item">{{ period(item) === 'Programada' ? 'Cancelar asignación' : 'Finalizar asignación' }}</TButton>
                    </div>
                </li>
            </ul>
            <IdentityDialog v-if="closing" title="Cerrar asignación" submit="Confirmar cierre" :busy="finish.processing" :errors="finish.errors" danger
                @close="closing = undefined; finish.clearErrors()" @save="closeAssignment">
                <strong>{{ nameOf(data.people, closing.person_id) }} · {{ nameOf(data.companies, closing.company_id) }}</strong>
                <p>{{ nameOf(data.catalogs.positions, closing.position_id) }} · {{ nameOf(data.catalogs.functions, closing.function_id) }}</p>
                <p>Se cerrará esta asignación y se solicitará revisar los permisos de la cuenta. Se mantienen las otras asignaciones.</p>
            </IdentityDialog>
        </section>
    </div>
</template>
