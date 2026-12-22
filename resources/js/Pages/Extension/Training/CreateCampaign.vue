<script setup lang="ts">
import { computed, nextTick, onMounted, reactive, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import { ArrowLeft, ArrowRight, Award, BookOpen, Check, CircleAlert, UsersRound } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import TField from '../../../Design/TField.vue'
import { shortDate, type Item } from '../shared/types'
import { audience, type RosterRow } from '../shared/training'
import { campaignError, certificateCriteria, contentError, emptyContent, stepForField, type CampaignInfo, type Problem } from './creation'
import CourseForm from './CourseForm.vue'
import Recipients from './Recipients.vue'

const props = defineProps<{ companies: Item[]; positions: Item[]; areas: Item[]; roster: RosterRow[] }>()
defineEmits<{ cancel: [] }>()

const steps = ['Campaña y participantes', 'Material y evaluación', 'Revisar y publicar']
const step = ref(1)
const info = reactive<CampaignInfo>({ name: '', company_id: 0, owner_position_id: 0, starts_on: '', due_on: '', objective: '' })
const chosen = ref({ areas: [] as number[], positions: [] as number[] })
const people = computed(() => audience(props.roster, info.company_id, chosen.value.areas, chosen.value.positions))
const content = ref(emptyContent())
const form = ref<HTMLFormElement>()
const heading = ref<HTMLElement>()
const alert = ref<HTMLElement>()
const busy = ref(false)
const problem = ref<Problem | null>(null)

onMounted(() => form.value?.querySelector<HTMLInputElement>('[name="name"]')?.focus())

async function show(target: number, error: Problem | null = null) {
    step.value = target
    problem.value = error
    await nextTick()
    if (!error) {
        heading.value?.focus()
        heading.value?.scrollIntoView({ block: 'start' })
        return
    }
    const field = error.field.replace(/\.([^.]+)/g, '[$1]')
    const control = form.value?.querySelector<HTMLElement>('[name="' + CSS.escape(field) + '"]')
    const focus = control ?? alert.value
    focus?.focus()
    focus?.scrollIntoView({ block: 'center' })
}

function advance() {
    if (busy.value || !form.value) return
    const error = campaignError(info, people.value.length) ?? (step.value > 1 ? contentError(content.value) : null)
    if (error) return show(stepForField(error.field), error)
    if (step.value < 3) return show(step.value + 1)

    busy.value = true
    router.post('/capacitacion', new FormData(form.value), {
        preserveState: 'errors',
        preserveScroll: 'errors',
        onError: errors => {
            const [field, message] = Object.entries(errors)[0]
            return show(stepForField(field), { field, message })
        },
        onFinish: () => { busy.value = false },
    })
}
</script>

<template>
    <form ref="form" novalidate class="ds-panel grid min-w-0 gap-5 wrap-anywhere" @submit.prevent="advance" @input="problem = null">
        <ol ref="heading" tabindex="-1" aria-label="Pasos para crear la campaña" class="grid scroll-mt-24 gap-2 sm:grid-cols-3 sm:gap-4">
            <li v-for="(title, i) in steps" :key="title" :aria-current="step === i + 1 ? 'step' : undefined"
                class="flex min-w-0 items-center gap-2 border-b-2 pb-3 text-sm font-semibold"
                :class="step === i + 1 ? 'border-brand text-brand' : 'hidden border-line text-muted sm:flex'">
                <span class="grid size-7 shrink-0 place-items-center rounded-full" :class="step >= i + 1 ? 'bg-brand text-on-brand' : 'bg-soft'">
                    <Check v-if="step > i + 1" aria-hidden="true" :size="16" />
                    <template v-else>{{ i + 1 }}</template>
                </span>
                {{ title }}
                <span class="ml-auto shrink-0 text-xs text-muted sm:hidden">{{ step }} de 3</span>
            </li>
        </ol>
        <p v-if="problem" ref="alert" role="alert" tabindex="-1" class="sticky top-2 z-10 flex items-center gap-2 rounded-lg bg-danger-soft p-3 text-sm text-danger">
            <CircleAlert aria-hidden="true" :size="18" class="shrink-0" /> {{ problem.message }}
        </p>
        <div v-show="step === 1" class="grid min-w-0 gap-5">
            <section class="grid min-w-0 gap-4 sm:grid-cols-2">
                <div class="col-span-full">
                    <h2 class="ds-title">Datos de la campaña</h2>
                    <p class="ds-description">Completa todos los campos. La empresa define qué personas podrás convocar.</p>
                </div>
                <div class="col-span-full">
                    <TField v-model="info.name" label="Nombre de la campaña" name="name" placeholder="Ej. Cómo reconocer un correo sospechoso" required maxlength="255" />
                </div>
                <label class="grid min-w-0 gap-1.5 text-sm font-medium">
                    Empresa
                    <select v-model="info.company_id" class="ds-input w-full min-w-0 font-normal" name="company_id" required>
                        <option disabled :value="0">Selecciona una empresa</option>
                        <option v-for="company in companies" :key="company.id" :value="company.id">{{ company.name }}</option>
                    </select>
                </label>
                <label class="grid min-w-0 gap-1.5 text-sm font-medium">
                    Cargo responsable
                    <select v-model="info.owner_position_id" class="ds-input w-full min-w-0 font-normal" name="owner_position_id" required>
                        <option disabled :value="0">Selecciona un cargo</option>
                        <option v-for="position in positions" :key="position.id" :value="position.id">{{ position.name }}</option>
                    </select>
                </label>
                <label class="grid min-w-0 gap-1.5 text-sm font-medium">
                    Inicio
                    <input v-model="info.starts_on" class="ds-input w-full min-w-0 font-normal" type="date" name="starts_on" required />
                </label>
                <label class="grid min-w-0 gap-1.5 text-sm font-medium">
                    Fecha límite para completar el curso
                    <input v-model="info.due_on" class="ds-input w-full min-w-0 font-normal" type="date" name="due_on" :min="info.starts_on" required />
                </label>
                <label class="col-span-full grid min-w-0 gap-1.5 text-sm font-medium">
                    Objetivo
                    <textarea v-model="info.objective" class="ds-input h-auto w-full py-2 font-normal" name="objective" required maxlength="4000" rows="2"
                        placeholder="¿Qué deberían saber hacer las personas al terminar?" />
                </label>
            </section>
            <Recipients v-model="chosen" :company="info.company_id" :areas="areas" :positions="positions" :people="people" />
        </div>
        <div v-show="step === 2" class="grid min-w-0 gap-5">
            <CourseForm v-model="content" />
        </div>
        <section v-if="step === 3" class="grid min-w-0 gap-5">
            <div>
                <h2 class="ds-title">{{ info.name }}</h2>
                <p class="ds-description mt-1">
                    {{ companies.find(c => c.id === info.company_id)?.name }} · Del {{ shortDate(info.starts_on) }} al {{ shortDate(info.due_on) }}
                </p>
                <p class="mt-1 text-sm text-muted">A cargo de {{ positions.find(p => p.id === info.owner_position_id)?.name }}</p>
                <p class="mt-3 whitespace-pre-line text-sm">{{ info.objective }}</p>
            </div>
            <div class="grid min-w-0 gap-4 lg:grid-cols-2">
                <div class="min-w-0 rounded-lg bg-soft p-4">
                    <h3 class="flex items-center gap-2 font-semibold">
                        <UsersRound aria-hidden="true" :size="18" /> {{ people.length === 1 ? '1 persona convocada' : people.length + ' personas convocadas' }}
                    </h3>
                    <p class="mt-2 text-sm text-muted">Se comprobará la nómina al publicar. Cada persona con cuenta vinculada recibirá un aviso.</p>
                    <details class="mt-2 text-sm">
                        <summary class="cursor-pointer font-semibold text-brand">Ver participantes</summary>
                        <ul class="mt-2 max-h-44 divide-y divide-line overflow-auto">
                            <li v-for="person in people" :key="person.id" class="py-1">{{ person.name }} · {{ person.positions.join(' · ') }}</li>
                        </ul>
                    </details>
                </div>
                <div class="min-w-0 rounded-lg bg-soft p-4">
                    <h3 class="flex items-center gap-2 font-semibold"><Award aria-hidden="true" :size="18" /> Requisitos del certificado</h3>
                    <ul class="mt-2 grid list-disc gap-1 pl-5 text-sm">
                        <li v-for="rule in certificateCriteria(content)" :key="rule">{{ rule }}</li>
                    </ul>
                </div>
            </div>
            <div class="grid min-w-0 gap-2 text-sm">
                <h3 class="flex items-center gap-2 text-base font-semibold"><BookOpen aria-hidden="true" :size="18" /> Material de estudio</h3>
                <p class="max-h-40 overflow-y-auto whitespace-pre-line">{{ content.material }}</p>
                <p v-if="content.video_url">Video · {{ content.video_url }}</p>
                <p v-if="content.presentation">PDF · {{ content.presentation.name }}</p>
                <details v-if="content.quiz.length">
                    <summary class="cursor-pointer font-semibold text-brand">Revisar preguntas y respuestas ({{ content.quiz.length }})</summary>
                    <ol class="mt-2 grid list-decimal gap-2 pl-5">
                        <li v-for="(q, i) in content.quiz" :key="i">{{ q.prompt }}<p class="text-muted">Correcta · {{ q.options[q.correct] }}</p></li>
                    </ol>
                </details>
            </div>
        </section>
        <div class="grid grid-cols-2 items-center gap-2 border-t border-line pt-4 sm:flex">
            <TButton variant="ghost" :disabled="busy" class="sm:mr-auto" @click="$emit('cancel')">Cancelar</TButton>
            <TButton v-if="step > 1" variant="secondary" :disabled="busy" @click="show(step - 1)">
                <template #icon><ArrowLeft /></template>Volver
            </TButton>
            <TButton v-if="step < 3" type="submit" :class="{ 'col-span-full': step > 1 }">Continuar <ArrowRight aria-hidden="true" /></TButton>
            <TButton v-else type="submit" class="col-span-full" :loading="busy">Publicar campaña</TButton>
        </div>
    </form>
</template>
