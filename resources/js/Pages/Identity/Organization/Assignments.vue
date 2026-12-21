<script setup lang="ts">
import { computed, nextTick, onMounted, ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import TButton from '../../../Design/TButton.vue'
import { BookOpen, Plus } from 'lucide-vue-next'
import IdentityDialog from '../Shared/IdentityDialog.vue'
import CatalogEditor from './CatalogEditor.vue'
import TStatus from '../../../Design/TStatus.vue'
import SelectEntry from '../Shared/SelectEntry.vue'
import { assignmentDraft, catalogs, interval, nameOf, period, type Assignment, type Catalog, type Directory, type Vacancy } from './organization'

const props = defineProps<{ data: Directory, vacancy?: Vacancy }>()
const emit = defineEmits<{ manage: [], close: [] }>()
const creating = ref<Catalog>()
function selectNew(id: number) {
    if (creating.value) form[catalogs[creating.value].key] = id
}
const form = useForm(assignmentDraft(props.vacancy))
const selectedFunction = computed(() => props.data.catalogs.functions.find(item => item.id === form.function_id))
const scope = ref<number | null>(null)
const closing = ref<Assignment>()
const editing = ref(!!props.vacancy)
const state = ref('')
const available = computed(() => props.data.people.filter(p => !p.terminated_at && p.id !== previous.value?.person_id))
const finish = useForm({})
const visible = computed(() => props.data.assignments.filter(item => (!scope.value || item.company_id === scope.value) && (!state.value || period(item) === state.value)))
const previous = computed(() => props.data.assignments.find(item => item.id === form.replaces_id))
const panel = ref<HTMLFormElement>()
let trigger: HTMLElement | null
function focusEditor() {
    panel.value?.querySelector<HTMLSelectElement>('select:enabled')?.focus()
}
onMounted(focusEditor)
async function edit(item?: Assignment) {
    trigger = document.activeElement as HTMLElement
    form.resetAndClearErrors()
    form.company_id = item?.company_id ?? scope.value
    if (item) {
        form.area_id = item.area_id
        form.position_id = item.position_id
        form.function_id = item.function_id
        form.replaces_id = item.id
    }
    editing.value = true
    await nextTick()
    focusEditor()
}
async function closeEditor() {
    if (creating.value || form.processing) return
    if (props.vacancy) return emit('close')
    editing.value = false
    await nextTick()
    trigger?.focus()
}
function save() {
    if (form.processing) return
    form.post('/organizacion/asignaciones', {
        preserveScroll: !!props.vacancy,
        onSuccess() {
            if (props.vacancy) return emit('close')
            state.value = ''
            if (scope.value !== form.company_id) scope.value = null
            editing.value = false
        },
        async onError() {
            await nextTick()
            panel.value?.querySelector<HTMLElement>('[role=alert]')?.focus()
        },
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
        <form v-if="editing" ref="panel" class="ds-panel grid min-w-0 grid-cols-1 gap-5" @submit.prevent="save" @keydown.esc="closeEditor">
            <header>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="ds-title">{{ previous ? 'Sustituir a ' + nameOf(data.people, previous.person_id) : 'Asignar titular' }}</h2>
                    <TButton v-if="!vacancy" variant="secondary" size="sm" :disabled="form.processing" @click="emit('manage')"><template #icon><BookOpen /></template>Gestionar catálogos</TButton>
                </div>
                <p v-if="vacancy && !vacancy.company_id" class="ds-description">Para esta responsabilidad del grupo, elige la empresa donde la persona ejercerá el cargo.</p>
                <p v-else class="ds-description">La empresa indica dónde se ejerce el cargo. Puede ser distinta de la empresa contratante.</p>
                <p class="mt-1 text-sm text-muted">Asignar un cargo no concede permisos. Revisa las autorizaciones de la cuenta en Accesos.</p>
            </header>
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-4">
                <SelectEntry v-model="form.company_id" label="Empresa" :options="data.companies" :disabled="!!previous || !!vacancy?.company_id" />
                <div v-for="(meta, kind) in catalogs" :key="kind" class="grid min-w-0 content-start gap-1">
                    <SelectEntry v-model="form[meta.key]" :label="meta.singular" :options="data.catalogs[kind]" :disabled="!!previous || (!!vacancy && kind === 'positions')" />
                    <TButton v-if="!previous && (!vacancy || kind !== 'positions')" variant="ghost" size="sm" class="justify-self-start" :disabled="form.processing" @click="creating = kind">
                        <template #icon><Plus /></template>{{ meta.create }}
                    </TButton>
                </div>
                <div v-if="selectedFunction?.description" class="col-span-full rounded-xl bg-soft px-4 py-3" aria-live="polite">
                    <strong class="text-sm">Descripción de la función</strong>
                    <p class="mt-1 text-sm leading-6 whitespace-pre-line text-muted wrap-anywhere">{{ selectedFunction.description }}</p>
                </div>
                <SelectEntry v-model="form.person_id" label="Persona" :options="available" />
                <label class="grid min-w-0 gap-1.5 font-medium">Inicio UTC · por defecto ahora<input v-model="form.starts_at" class="ds-input w-full min-w-0 font-normal" type="datetime-local" @input="form.clearErrors('starts_at', 'ends_at')"></label>
                <label class="grid min-w-0 gap-1.5 font-medium">Fin UTC · opcional<input v-model="form.ends_at" class="ds-input w-full min-w-0 font-normal" type="datetime-local" @input="form.clearErrors('ends_at')"></label>
            </div>
            <p v-if="!data.companies.length" class="text-muted">Registra una empresa en «Empresas» antes de asignar un titular.</p>
            <p v-if="!available.length" class="text-muted">Para asignar un titular necesitas una ficha activa en «Personas y cuentas»{{ previous ? ' distinta de la actual' : '' }}.</p>
            <p v-if="form.hasErrors" role="alert" tabindex="-1" class="text-danger">{{ Object.values(form.errors).join(' ') }}</p>
            <div class="flex flex-wrap gap-3">
                <TButton type="submit" :loading="form.processing" :disabled="!available.length || !data.companies.length">{{ previous ? 'Confirmar cambio' : 'Guardar asignación' }}</TButton>
                <TButton variant="secondary" :disabled="form.processing" @click="closeEditor">{{ vacancy ? 'Volver a vacantes y pendientes' : 'Cancelar' }}</TButton>
            </div>
        </form>
        <CatalogEditor v-if="creating" :kind="creating" @saved="selectNew" @close="creating = undefined" />
        <section v-if="!vacancy" v-show="!editing" class="ds-panel">
            <header class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 class="ds-title">Historial de asignaciones</h2>
                <TButton @click="edit()"><template #icon><Plus /></template>Asignar titular</TButton>
            </header>
            <div v-if="data.assignments.length" class="mb-4 grid grid-cols-1 items-end gap-4 sm:grid-cols-2">
                <SelectEntry v-model="scope" label="Filtrar por empresa" :options="data.companies" empty="Todas las empresas" />
                <label class="grid gap-1.5 font-medium">Estado
                    <select v-model="state" class="ds-input min-w-0 font-normal">
                        <option value="">Todos</option>
                        <option v-for="label in ['Vigente', 'Programada', 'Finalizada', 'Cancelada']" :key="label">{{ label }}</option>
                    </select>
                </label>
            </div>
            <p v-if="!data.assignments.length" class="rounded-lg bg-soft p-4 text-muted">Asigna una persona a un cargo para registrar la empresa, el área, la función y el período.</p>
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
                        <TButton v-if="period(item) === 'Vigente' && item.company_id" size="sm" variant="secondary" @click="edit(item)">Cambiar titular</TButton>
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
