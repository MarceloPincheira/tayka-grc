<script setup lang="ts">
import { computed, ref } from 'vue'
import TButton from '../../Design/TButton.vue'
import TStatus from '../../Design/TStatus.vue'
import Register from './shared/Register.vue'
import Command from './shared/Command.vue'
import Input from './shared/Input.vue'
import {
    moment,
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
import { phase } from './shared/rules'
import Actions from './shared/Actions.vue'

type Step = { step: string; date: string; position_id: number }
type Event = { id: number; author_id: number; created_at: string; reason: string | null }
type Version = Revision & {
    kind: string
    reason: string
    scope: string
    objective: string
    risks: string
    impacts: string
    measures: string
    criteria: string
    assets: Item[]
    services: Item[]
    people: Item[]
    processes: Item[]
    controls: Item[]
    execution: Step[]
    rollback: Step[]
    required_approvals: number
    voted: boolean
    decisions: (Event & { decision: string })[]
    steps: (Event & { kind: string; step: number; result: string })[]
    review: (Event & { comparison: string; deviations: string; conclusion: string; actions: Action[] }) | null
}
type Change = Summary & { status: string; approve: boolean; versions: Version[] }
const props = defineProps<RegisterProps<Change>>()
const path = computed(() => '/cambios/' + props.detail?.id)
const current = computed(() => props.detail?.versions[0])
const links = { processes: 'Procesos', people: 'Personas', services: 'Servicios', assets: 'Activos', controls: 'Controles' }
const fields = {
    reason: 'Motivo',
    scope: 'Alcance',
    objective: 'Objetivo',
    risks: 'Riesgos',
    impacts: 'Impactos',
    measures: 'Medidas previstas',
    criteria: 'Criterios de reversión',
}
const plans = { execution: 'Ejecución', rollback: 'Reversión' }
const sizes = ref({ execution: current.value?.execution.length ?? 1, rollback: current.value?.rollback.length ?? 1 })
const phases = computed(() => {
    const status = props.detail?.status ?? ''
    return [
        ...(['aprobado', 'ejecución'].includes(status) ? ['ejecución'] : []),
        ...(['ejecución', 'ejecutado', 'reversión'].includes(status) ? ['reversión'] : []),
    ]
})
</script>

<template>
    <Register
        :book="props"
        path="/cambios"
        title="Cambios"
        description="Evalúa los efectos, autoriza una versión y registra el resultado de cada paso."
        create="Solicitar cambio"
        save="Enviar a autorización"
        :revisable="['pendiente', 'aprobado', 'rechazado'].includes(detail?.status ?? '')"
    >
        <template #form="{ sources }">
            <Input
                label="Tipo de cambio"
                type="select"
                name="kind"
                :choices="['tecnológico', 'organizacional']"
                :initial="current?.kind"
            />
            <Input
                v-for="(label, key) in fields"
                :key="key"
                :label="label"
                :name="key"
                type="textarea"
                :initial="current?.[key]"
            />
            <Input
                label="Autorizaciones necesarias"
                type="number"
                name="required_approvals"
                :initial="current?.required_approvals ?? 1"
                :min="1"
                :max="100"
            />
            <h3 class="col-span-full font-semibold">Registros afectados</h3>
            <Input
                v-for="(label, key) in links"
                :key="key"
                :label="label"
                :name="key"
                type="many"
                :values="sources[key]"
                :selected="pick(current?.[key])"
            />
            <section
                v-for="(label, key) in plans"
                :key="key"
                class="col-span-full min-w-0 rounded-xl border border-line p-4"
            >
                <h3 class="font-semibold">{{ label }}</h3>
                <div v-for="n in sizes[key]" :key="n" class="my-3 grid gap-3 md:grid-cols-3">
                    <Input
                        :label="'Paso ' + n"
                        :name="key + '[' + (n - 1) + '][step]'"
                        :initial="current?.[key][n - 1]?.step"
                    />
                    <Input
                        label="Cargo"
                        type="select"
                        :name="key + '[' + (n - 1) + '][position_id]'"
                        :values="positions"
                        :initial="current?.[key][n - 1]?.position_id"
                    />
                    <Input
                        label="Fecha prevista"
                        type="date"
                        :name="key + '[' + (n - 1) + '][date]'"
                        :initial="current?.[key][n - 1]?.date"
                    />
                </div>
                <TButton variant="secondary" @click="sizes[key]++">Agregar paso</TButton>
                <TButton v-if="sizes[key] > 1" variant="ghost" @click="sizes[key]--">Quitar último</TButton>
            </section>
        </template>

        <template v-if="detail && current">
            <section class="ds-panel grid min-w-0 gap-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="ds-title">Análisis y autorizaciones</h2>
                    <TStatus
                        :tone="detail.status === 'rechazado' ? 'danger' : detail.status === 'cerrado' ? 'success' : 'info'"
                    >
                        {{ detail.status }}
                    </TStatus>
                </div>
                <details
                    v-for="version in detail.versions"
                    :key="version.version"
                    :open="version.version === detail.version"
                >
                    <summary class="cursor-pointer font-semibold text-brand">
                        Versión {{ version.version }} · Cambio {{ version.kind }} · {{ shortDate(version.created_at) }}
                    </summary>
                    <dl class="my-4 grid gap-4 sm:grid-cols-2">
                        <div v-for="(label, key) in fields" :key="key">
                            <dt class="text-sm text-muted">{{ label }}</dt>
                            <dd class="whitespace-pre-line">{{ version[key] }}</dd>
                        </div>
                        <div v-for="(label, key) in links" :key="key">
                            <dt class="text-sm text-muted">{{ label }}</dt>
                            <dd>{{ describe(version[key]) }}</dd>
                        </div>
                    </dl>
                    <section v-for="(label, key) in plans" :key="key" class="my-3 rounded-lg bg-soft p-3">
                        <h3 class="font-semibold">{{ label }}</h3>
                        <ol class="ml-5 list-decimal text-sm">
                            <li v-for="(step, n) in version[key]" :key="n">
                                {{ step.step }} · {{ role(positions, step.position_id) }} · {{ shortDate(step.date) }}
                            </li>
                        </ol>
                    </section>
                    <p class="font-semibold">Autorizaciones requeridas · {{ version.required_approvals }}</p>
                    <p v-for="vote in version.decisions" :key="vote.id">
                        {{ vote.decision }} · {{ vote.reason }} · Autor {{ vote.author_id }} · {{ moment(vote.created_at) }}
                    </p>
                    <article v-for="step in version.steps" :key="step.id" class="my-3 border-l-2 border-line pl-3">
                        <p>
                            Paso {{ step.step }} de {{ step.kind }} · Autor {{ step.author_id }} ·
                            {{ moment(step.created_at) }}
                        </p>
                        <p v-if="step.reason">{{ step.reason }}</p>
                        <p>{{ step.result }}</p>
                        <a :href="path + '/pasos/' + step.id + '/evidencia'" class="font-medium text-brand">
                            Descargar evidencia
                        </a>
                    </article>
                    <article v-if="version.review" class="my-3 grid gap-2">
                        <h3 class="font-semibold">Revisión posterior · {{ moment(version.review.created_at) }}</h3>
                        <p>{{ version.review.comparison }}</p>
                        <p>Desviaciones · {{ version.review.deviations }}</p>
                        <p>{{ version.review.conclusion }}</p>
                        <Actions :positions="positions" :items="version.review.actions" />
                    </article>
                </details>
            </section>
            <section v-if="detail.approve && !current.voted && detail.status === 'pendiente'" class="ds-panel">
                <h2 class="ds-title">Decisión sobre la versión {{ detail.version }}</h2>
                <Command :target="path + '/decisiones'" :version="detail.version" submit="Confirmar decisión">
                    <Input label="Decisión" type="select" name="decision" :choices="['aprobar', 'rechazar']" />
                    <Input label="Fundamento" type="textarea" name="reason" />
                </Command>
            </section>
            <template v-if="manage">
                <details v-for="kind in phases" :key="kind" class="ds-panel min-w-0">
                    <summary class="cursor-pointer font-semibold text-brand">
                        Registrar {{ kind }} · Paso {{ phase(current.steps, kind) }}
                    </summary>
                    <Command :target="path + '/pasos'" :version="detail.version" submit="Registrar paso">
                        <input type="hidden" name="kind" :value="kind" />
                        <input type="hidden" name="step" :value="phase(current.steps, kind)" />
                        <Input v-if="kind === 'reversión'" label="Motivo de reversión" name="reason" />
                        <Input label="Resultado" name="result" type="textarea" />
                        <Input label="Evidencia" name="evidence" type="file" />
                    </Command>
                </details>
                <section v-if="['ejecutado', 'revertido'].includes(detail.status)" class="ds-panel min-w-0">
                    <h2 class="ds-title">Revisión posterior</h2>
                    <Command :target="path + '/revision'" :version="detail.version" submit="Registrar revisión">
                        <Input label="Resultado frente al objetivo" name="comparison" type="textarea" />
                        <Input label="Desviaciones" name="deviations" type="textarea" />
                        <Input label="Conclusión" name="conclusion" type="textarea" />
                        <Input
                            label="Acciones de seguimiento"
                            name="actions"
                            type="many"
                            :values="sources[detail.company_id]?.actions"
                        />
                    </Command>
                </section>
                <Command
                    v-if="detail.status === 'revisado'"
                    :target="path + '/cierre'"
                    :version="detail.version"
                    submit="Cerrar cambio"
                />
            </template>
        </template>
    </Register>
</template>
