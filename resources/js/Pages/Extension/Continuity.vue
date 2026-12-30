<script setup lang="ts">
import { computed, ref } from 'vue'
import TButton from '../../Design/TButton.vue'
import TStatus from '../../Design/TStatus.vue'
import Register from './shared/Register.vue'
import Command from './shared/Command.vue'
import Input from './shared/Input.vue'
import {
    role,
    shortDate,
    describe,
    pick,
    type Revision,
    type Item,
    type Action,
    type RegisterProps,
    type Summary,
} from './shared/types'
import { result } from './shared/rules'
import Actions from './shared/Actions.vue'

type Impact = { minutes: number; impact: string }
type Bia = Revision & {
    maximum: number
    rto: number
    rpo: number
    impacts: Impact[]
    assets: Item[]
    suppliers: Item[]
    services: Item[]
}
type Plan = Revision & {
    id: number
    number: number
    owner_position_id: number
    activation: string
    resources: string
    temporary: string
    recovery: string
    return_steps: string
    attachment: boolean
}
type Exercise = {
    id: number
    scenario: string
    scheduled_on: string
    plan: number
    participants: string
    result: string | null
    rto: number
    rpo: number
    elapsed: number | null
    loss: number | null
    actions: Action[]
}
type Record = Summary & { process: Item | null; versions: Bia[]; plans: Plan[]; exercises: Exercise[] }
const props = defineProps<RegisterProps<Record>>()
const current = computed(() => props.detail?.versions[0])
const path = computed(() => '/continuidad/' + props.detail?.id)
const count = ref(current.value?.impacts.length ?? 1)
const links = { services: 'Servicios', assets: 'Activos', suppliers: 'Proveedores' }
const steps = {
    activation: 'Criterios de activación',
    resources: 'Recursos',
    temporary: 'Operación temporal',
    recovery: 'Recuperación',
    return_steps: 'Retorno al servicio',
}
const measures = {
    maximum: 'Interrupción máxima tolerable',
    rto: 'Tiempo objetivo de recuperación (RTO)',
    rpo: 'Pérdida máxima de datos (RPO)',
}
</script>

<template>
    <Register
        :book="props"
        path="/continuidad"
        title="Continuidad"
        description="Analiza el impacto de una interrupción y comprueba los objetivos de recuperación."
        create="Crear análisis"
        save="Guardar análisis"
        :revisable="Boolean(detail?.process)"
    >
        <template #form="{ sources }">
            <input v-if="detail?.process" type="hidden" name="process_id" :value="detail.process.id" />
            <Input v-else label="Proceso" name="process_id" type="select" :values="sources.processes" />
            <h3 class="col-span-full font-semibold">Objetivos en minutos</h3>
            <Input
                v-for="(label, key) in measures"
                :key="key"
                :label="label"
                :name="key"
                type="number"
                :min="key === 'maximum' ? 1 : 0"
                :initial="current?.[key]"
            />
            <h3 class="col-span-full font-semibold">Impacto por duración</h3>
            <template v-for="n in count" :key="n">
                <Input
                    label="Minutos de interrupción"
                    type="number"
                    :min="1"
                    :name="'impacts[' + (n - 1) + '][minutes]'"
                    :initial="current?.impacts[n - 1]?.minutes"
                />
                <Input
                    label="Impacto en el negocio"
                    :name="'impacts[' + (n - 1) + '][impact]'"
                    :initial="current?.impacts[n - 1]?.impact"
                />
            </template>
            <div class="col-span-full flex flex-wrap gap-2">
                <TButton variant="secondary" @click="count++">Agregar duración</TButton>
                <TButton v-if="count > 1" variant="ghost" @click="count--">Quitar última</TButton>
            </div>
            <Input
                v-for="(label, key) in links"
                :key="key"
                :label="label"
                :name="key"
                type="many"
                :values="sources[key]"
                :selected="pick(current?.[key])"
            />
        </template>

        <template v-if="detail">
            <section class="ds-panel grid min-w-0 gap-3">
                <h2 class="ds-title">Análisis de impacto · {{ detail.process?.name ?? 'Proceso restringido' }}</h2>
                <details v-for="bia in detail.versions" :key="bia.version" :open="bia.version === detail.version">
                    <summary class="cursor-pointer font-medium text-brand">
                        Versión {{ bia.version }} · {{ shortDate(bia.created_at) }} · Autor {{ bia.author_id }}
                    </summary>
                    <dl class="my-4 grid gap-3 sm:grid-cols-3">
                        <div v-for="(label, key) in measures" :key="key" class="rounded-lg bg-soft p-3">
                            <dt class="text-sm text-muted">{{ label }}</dt>
                            <dd class="text-xl font-semibold">{{ bia[key] }} min</dd>
                        </div>
                    </dl>
                    <p v-for="row in bia.impacts" :key="row.minutes" class="mb-2">
                        <strong>{{ row.minutes }} min</strong>
                        · {{ row.impact }}
                    </p>
                    <p v-for="(label, key) in links" :key="key" class="text-sm text-muted">
                        {{ label }} · {{ describe(bia[key]) }}
                    </p>
                </details>
            </section>

            <section class="ds-panel grid min-w-0 gap-4">
                <h2 class="ds-title">Planes de recuperación</h2>
                <details v-if="abilities.plan">
                    <summary class="cursor-pointer font-semibold text-brand">Crear versión del plan</summary>
                    <Command :target="path + '/planes'" :version="detail.version" submit="Guardar plan">
                        <Input
                            label="Cargo responsable del plan"
                            name="owner_position_id"
                            type="select"
                            :values="positions"
                            :initial="detail.owner_position_id"
                        />
                        <Input
                            v-for="(label, key) in steps"
                            :key="key"
                            :label="label"
                            :name="key"
                            type="textarea"
                            :initial="detail.plans[0]?.[key]"
                        />
                        <Input label="Anexo opcional" name="evidence" type="file" optional />
                    </Command>
                </details>
                <p v-if="!detail.plans.length" class="ds-description">Todavía no hay un plan para este análisis.</p>
                <details v-for="plan in detail.plans" :key="plan.id">
                    <summary class="cursor-pointer font-semibold">
                        Plan {{ plan.number }} · BIA {{ plan.version }} · {{ shortDate(plan.created_at) }}
                    </summary>
                    <p class="my-3 text-sm text-muted">
                        Autor {{ plan.author_id }} · {{ role(positions, plan.owner_position_id) }}
                    </p>
                    <dl class="grid gap-2">
                        <div v-for="(label, key) in steps" :key="key">
                            <dt class="font-semibold">{{ label }}</dt>
                            <dd class="whitespace-pre-line">{{ plan[key] }}</dd>
                        </div>
                    </dl>
                    <a
                        v-if="abilities.file && plan.attachment"
                        class="font-semibold text-brand"
                        :href="path + '/planes/' + plan.id + '/anexo'"
                    >
                        Descargar anexo
                    </a>
                </details>
            </section>

            <section class="ds-panel grid min-w-0 gap-4">
                <h2 class="ds-title">Simulacros</h2>
                <details v-if="abilities.schedule && detail.plans.length">
                    <summary class="cursor-pointer font-semibold text-brand">Programar simulacro</summary>
                    <Command :target="path + '/simulacros'" submit="Programar">
                        <Input
                            label="Plan"
                            name="plan_id"
                            type="select"
                            :values="
                                detail.plans.map((p) => ({ id: p.id, name: 'Plan ' + p.number + ' · BIA ' + p.version }))
                            "
                        />
                        <Input label="Fecha" name="scheduled_on" type="date" />
                        <Input label="Escenario" name="scenario" type="textarea" class="col-span-full" />
                    </Command>
                </details>
                <p v-if="!detail.exercises.length" class="ds-description">
                    Selecciona una versión del plan para programar el primer ejercicio.
                </p>
                <article
                    v-for="exercise in detail.exercises"
                    :key="exercise.id"
                    class="grid gap-3 border-t border-line pt-3"
                >
                    <h3 class="font-semibold">
                        {{ exercise.scenario }} · Plan {{ exercise.plan }} · {{ shortDate(exercise.scheduled_on) }}
                    </h3>
                    <template v-if="exercise.result">
                        <p>{{ exercise.participants }} · {{ exercise.result }}</p>
                        <div class="flex flex-wrap gap-3">
                            <TStatus :tone="exercise.elapsed! <= exercise.rto ? 'success' : 'danger'">
                                RTO · {{ exercise.elapsed }} de {{ exercise.rto }} min ·
                                {{ result(exercise.elapsed, exercise.rto) }}
                            </TStatus>
                            <TStatus :tone="exercise.loss! <= exercise.rpo ? 'success' : 'danger'">
                                RPO · {{ exercise.loss }} de {{ exercise.rpo }} min ·
                                {{ result(exercise.loss, exercise.rpo) }}
                            </TStatus>
                        </div>
                        <a v-if="abilities.file" :href="path + '/simulacros/' + exercise.id + '/evidencia'" class="font-semibold text-brand">
                            Descargar evidencia
                        </a>
                        <Actions :positions="positions" :items="exercise.actions" />
                    </template>
                    <details v-else-if="abilities.complete">
                        <summary class="cursor-pointer text-brand">Registrar resultado</summary>
                        <Command :target="path + '/simulacros/' + exercise.id" submit="Cerrar simulacro">
                            <Input label="Participantes" name="participants" />
                            <Input label="Resultado y desviaciones" name="result" type="textarea" />
                            <Input label="Recuperación en minutos" name="elapsed" type="number" :min="0" />
                            <Input label="Pérdida en minutos" name="loss" type="number" :min="0" />
                            <Input
                                label="Acciones de mejora"
                                name="actions"
                                type="many"
                                :values="sources[detail.company_id]?.actions"
                            />
                            <Input label="Evidencia" name="evidence" type="file" />
                        </Command>
                    </details>
                    <TStatus v-else tone="info" class="justify-self-start">Programado</TStatus>
                </article>
            </section>
        </template>
    </Register>
</template>
