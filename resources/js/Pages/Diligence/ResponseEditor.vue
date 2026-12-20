<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import TButton from '../../Design/TButton.vue'
import TStatus from '../../Design/TStatus.vue'
import TProgress from '../../Design/TProgress.vue'
import TaskForm from '../Risk/TaskForm.vue'
import Choices from '../Risk/Choices.vue'
import { date } from '../Risk/models'
import type { Answer, PageData, Questionnaire, Suggestion } from './types'

const props = defineProps<{ page: PageData; item: Answer; record: Questionnaire }>()
const url = '/terceros/preguntas/' + props.item.id
const text = ref(props.item.answer ?? '')
const suggested = ref<Suggestion>()
const area = ref<number | ''>('')
const areas = computed(() => Array.from(new Map(props.page.assignments.map(u => [u.area_id,u.area]))))
const action = ref<number | ''>('')
const useSuggestion = (s: Suggestion) => {
    suggested.value = s
    text.value = s.answer
}
</script>
<template>
    <article :id="'pregunta-' + item.id" class="ds-panel grid gap-4 target:ring-2 target:ring-brand">
        <div class="flex flex-wrap items-center gap-3">
            <span class="font-semibold text-brand">{{ item.code }}</span>
            <TStatus :tone="item.comparison === 'modificada' ? 'warning' : 'info'" class="capitalize">{{ item.comparison }}</TStatus>
            <TStatus :tone="item.answered_at ? 'success' : 'neutral'">{{ item.answered_at ? 'Respondida' : 'Borrador' }}</TStatus>
            <TStatus v-if="item.stale.length" tone="danger">Revalidar respaldo</TStatus>
        </div>
        <h2 class="ds-title">{{ item.question }}</h2>
        <p v-if="item.comparison === 'modificada' && item.previous_question" class="text-muted">Pregunta anterior · {{ item.previous_question }}</p>
        <p v-if="item.owner">{{ item.area }} · {{ item.owner }} · Plazo {{ date(item.due_on) }}</p>
        <details v-if="page.manage && !record.reviewed_at">
            <summary class="font-semibold text-brand">Asignar al área y fijar plazo</summary>
            <p v-if="!areas.length" class="ds-description">Se necesita una asignación organizacional vigente en esta empresa.</p>
            <TaskForm v-else :action="url + '/asignar'" submit="Asignar y avisar" class="mt-4">
                <label class="grid gap-1.5 font-medium">Área
                    <select class="ds-input min-w-0" name="area_id" v-model="area" required>
                        <option value="">Selecciona un área</option>
                        <option v-for="[id,name] in areas" :key="id" :value="id">{{ name }}</option>
                    </select>
                </label>
                <label class="grid gap-1.5 font-medium">Responsable
                    <select class="ds-input min-w-0" name="owner_id" required :key="area">
                        <option value="">Selecciona una persona</option>
                        <option v-for="o in page.assignments.filter(u => u.area_id === area)" :key="o.id" :value="o.id">{{ o.name }} · #{{ o.id }}</option>
                    </select>
                </label>
                <label class="grid gap-1.5 font-medium">Plazo<input class="ds-input min-w-0" type="date" name="due_on" required /></label>
            </TaskForm>
        </details>
        <div v-if="item.answer" class="rounded-lg bg-soft p-4">
            <p class="whitespace-pre-wrap">{{ item.answer }}</p>
            <p class="mt-2 text-muted" v-if="item.metric">{{ item.metric }} · {{ item.value }}</p>
            <p class="mt-2 text-muted" v-if="item.controls.length">Controles · {{ item.controls.map(id => '#' + id).join(', ') }}</p>
            <div class="mt-2 grid gap-1">
                <div v-for="id in item.versions" :key="id">
                    <span v-if="item.stale.includes(id)" class="font-medium text-danger">Versión #{{ id }} sin vigencia o reemplazada</span>
                    <a v-else-if="page.versions.some(v => v.id === id)" :href="'/evidencias/versiones/' + id" class="font-semibold text-brand hover:underline">{{ page.versions.find(v => v.id === id)?.name }} · #{{ id }}</a>
                    <span v-else>Respaldo #{{ id }} · acceso restringido</span>
                </div>
                <p v-for="change in item.replacements" :key="change.from">Nueva versión disponible · #{{ change.to }} sustituye a #{{ change.from }}</p>
            </div>
        </div>
        <details v-if="item.editable" :open="!item.answered_at">
            <summary class="font-semibold text-brand">{{ item.answered_at ? 'Editar respuesta' : 'Preparar respuesta' }}</summary>
            <div v-for="s in item.suggestions" :key="s.id" class="mt-3 grid gap-2 rounded-lg bg-teal-50 p-3">
                <strong>Biblioteca · {{ s.scope === 'empresa' ? 'Empresa' : 'Corporativa' }}</strong>
                <p class="whitespace-pre-wrap">{{ s.answer }}</p>
                <TButton class="justify-self-start" size="sm" variant="secondary" @click="useSuggestion(s)">Usar como borrador</TButton>
            </div>
            <TaskForm class="mt-4" :action="url + '/responder'" submit="Confirmar respuesta">
                <label class="grid gap-1.5 font-medium sm:col-span-2">Respuesta
                    <textarea class="ds-input h-auto py-2" rows="4" required maxlength="20000" name="answer" v-model="text" />
                </label>
                <label class="grid gap-1.5 font-medium">Dato comparable opcional
                    <input class="ds-input" name="metric" placeholder="Personas con acceso" maxlength="255" :value="item.metric" />
                </label>
                <label class="grid gap-1.5 font-medium">Valor para el período
                    <input class="ds-input" name="value" maxlength="255" :value="item.value" />
                </label>
                <Choices label="Controles" name="controls" :options="page.controls" :selected="suggested?.controls ?? item.controls" :key="'c' + suggested?.id" />
                <Choices label="Políticas y evidencias vigentes" name="versions" :options="page.versions" :selected="suggested?.versions ?? item.versions" :key="'v' + suggested?.id" />
            </TaskForm>
        </details>
        <div v-if="item.published.length" class="text-muted">Biblioteca · {{ item.published.join(', ') }} {{ item.stale.length ? '· Pendiente de revalidación' : '' }}</div>
        <TaskForm v-if="page.officer && record.reviewed_at && !item.stale.length && item.published.length < 2" compact :action="url + '/biblioteca'" submit="Aprobar para la biblioteca">
            <label class="flex flex-wrap items-center gap-2 font-medium">Ámbito de reutilización
                <select class="ds-input" name="scope" required>
                    <option v-if="!item.published.includes('empresa')" value="empresa">Esta empresa</option>
                    <option v-if="!item.published.includes('corporativo')" value="corporativo">Corporativo</option>
                </select>
            </label>
        </TaskForm>
        <div v-for="task in item.actions" :key="task.id" class="rounded-lg border border-line p-3">
            <Link class="font-semibold text-brand" :href="'/acciones?id=' + task.id">#{{ task.id }} · {{ task.name }}</Link>
            <p class="my-2">Plazo interno {{ date(task.due_on) }} · Compromiso con {{ record.recipient }} {{ date(task.external_due) }}</p>
            <TProgress :value="task.progress" :label="task.name" />
        </div>
        <details v-if="page.manage && item.answered_at && (page.canCreateAction || page.actions.length)">
            <summary class="font-semibold text-brand">Vincular un compromiso a una acción</summary>
            <TaskForm class="mt-4" :action="url + '/compromisos'" submit="Registrar compromiso">
                <label class="grid gap-1.5 font-medium">Acción del plan
                    <select class="ds-input min-w-0" name="action_id" v-model="action" :required="!page.canCreateAction">
                        <option value="">{{ page.canCreateAction ? 'Crear acción' : 'Selecciona una acción' }}</option>
                        <option v-for="o in page.actions" :key="o.id" :value="o.id">{{ o.name }} · #{{ o.id }}</option>
                    </select>
                </label>
                <label class="grid gap-1.5 font-medium">Fecha acordada con {{ record.recipient }}
                    <input name="external_due" type="date" required class="ds-input min-w-0" />
                </label>
                <template v-if="!action && page.canCreateAction">
                    <label class="grid gap-1.5 font-medium">Nombre de la acción<input name="name" class="ds-input" required maxlength="255" /></label>
                    <label class="grid gap-1.5 font-medium">Responsable
                        <select name="owner_id" class="ds-input min-w-0" required>
                            <option value="">Selecciona una persona</option>
                            <option v-for="u in page.users" :key="u.id" :value="u.id">{{ u.name }} · #{{ u.id }}</option>
                        </select>
                    </label>
                    <label class="grid gap-1.5 font-medium">Plazo interno<input name="due_on" type="date" required class="ds-input min-w-0" /></label>
                </template>
            </TaskForm>
        </details>
    </article>
</template>
