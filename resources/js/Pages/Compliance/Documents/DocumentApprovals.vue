<script setup lang="ts">
import { onMounted, reactive, ref, useId } from 'vue'
import { usePage } from '@inertiajs/vue3'
import TButton from '../../../Design/TButton.vue'
import { useReview, type Named } from '../../../Review/review'
import { documentKinds, type DocumentVersion } from '../types'

type Detail = {
    manage: boolean
    can_schedule: boolean
    owners: Named[]
    recipients: { id: number; name: string; due: string | null }[]
    confirmedRecipients: number[]
    votes: { user_id: number; created_at: string; required: number }[]
    rule: { count: number; independent: boolean } | null
    rule_company?: string
    schedule: { owner_id: number; due_on: string; days: number } | null
    reviews: { id: number; author_id: number; created_at: string; text: string }[]
    references: Record<string, { label: string; url: string; version: number }>
    impacts: { id: number; ref: string; owner_id: number; required: boolean; text: string }[]
}

const props = defineProps<{ id: number; kind: DocumentVersion['kind']; officer: boolean }>()
const { auth: { id: actorId } } = usePage<{ auth: { id: number } }>().props
const { request, run, error, status, busy } = useReview()
const endpoint = '/revision-documental/' + props.id
const current = ref<Detail>()
const ruleId = useId()
const rule = reactive({ count: 1, independent: false })
const schedule = reactive({ owner_id: 0, due_on: '', days: 90 })
const impact = reactive({ ref: '', owner_id: 0, text: '', required: true })
const conclusion = ref('')

async function load() {
    const detail = await request<Detail>(endpoint + '/aprobaciones')
    current.value = detail
    Object.assign(rule, { count: detail.rule?.count ?? 1, independent: detail.rule?.independent ?? false })
    Object.assign(schedule, detail.schedule ?? { owner_id: 0, due_on: '', days: 90 })
}

function save(operation: string, fields: object) {
    void run(async () => {
        await request(endpoint + '/' + operation, fields)
        await load()
        if (operation === 'ratificar') conclusion.value = ''
        if (operation === 'impacto') impact.text = ''
        status.value = 'Cambios registrados.'
    })
}

onMounted(() => run(load))
</script>

<template>
    <p v-if="error" role="alert" class="text-danger">{{ error }}</p>
    <p v-if="!current && busy" role="status" class="text-muted">Cargando aprobaciones e impacto…</p>
    <TButton v-if="!current && error" variant="secondary" @click="run(load)">Volver a consultar</TButton>
    <p v-if="status" role="status" class="rounded-lg bg-success-soft p-3 text-success">{{ status }}</p>
    <fieldset v-if="current" :disabled="busy" :aria-busy="busy" class="grid min-w-0 gap-4">
        <section class="ds-panel space-y-3">
            <h2 class="ds-title">Aprobaciones y revisión periódica</h2>
            <div v-if="officer && current.recipients?.length" class="space-y-2">
                <h3 class="font-semibold">Distribución dirigida</h3>
                <p class="ds-description">
                    Seleccionamos las personas habilitadas según la empresa, área y cargo de la versión. El aviso general de
                    aprobación se conserva.
                </p>
                <p v-for="r in current.recipients" :key="r.id">
                    {{ r.name }} · {{ r.due ? 'Leer antes del ' + r.due : 'Pendiente de publicación y vigencia' }} ·
                    {{ current.confirmedRecipients.includes(r.id) ? 'Confirmada' : 'Por confirmar' }}
                </p>
                <TButton
                    variant="secondary"
                    @click="save('distribuir', { recipients: current.recipients.map((r) => r.id) })"
                >
                    Confirmar destinatarios
                </TButton>
            </div>
            <p>
                {{ current.votes.length }} de {{ current.votes[0]?.required ?? current.rule?.count ?? 1 }} aprobaciones. El voto se registra en la decisión de esta versión.
            </p>
            <p v-for="v in current.votes" :key="v.user_id">#{{ v.user_id }} · {{ v.created_at }}</p>
            <form v-if="officer && current.rule_company" :aria-labelledby="ruleId" class="flex flex-wrap items-end gap-3 rounded-lg bg-soft p-4" @submit.prevent="save('regla', rule)">
                <div class="min-w-0 basis-full">
                    <h3 :id="ruleId" class="font-semibold">Regla de aprobación</h3>
                    <p class="mt-1 text-sm text-muted wrap-anywhere">
                        Se aplica a todos los documentos de tipo <strong>{{ documentKinds[kind] }}</strong>
                        que administra <strong>{{ current.rule_company }}</strong>.
                    </p>
                </div>
                <label class="ds-label min-w-0 max-w-full">
                    Aprobaciones requeridas
                    <input
                        class="ds-input block w-full min-w-0 max-w-full"
                        type="number"
                        v-model.number="rule.count"
                        min="1"
                        max="10"
                    />
                </label>
                <label>
                    <input type="checkbox" v-model="rule.independent" />
                    Excluir al autor
                </label>
                <TButton type="submit" variant="secondary">Guardar regla</TButton>
            </form>
            <form
                v-if="current.can_schedule"
                class="grid min-w-0 grid-cols-1 gap-2 sm:grid-cols-2"
                @submit.prevent="save('programar', schedule)"
            >
                <label class="ds-label min-w-0 max-w-full">
                    Responsable
                    <select class="ds-input block w-full min-w-0 max-w-full" v-model.number="schedule.owner_id" required>
                        <option value="0" disabled>Selecciona una persona</option>
                        <option v-for="o in current.owners" :key="o.id" :value="o.id">{{ o.name }}</option>
                    </select>
                </label>
                <label class="ds-label min-w-0 max-w-full">
                    Próxima revisión
                    <input class="ds-input block w-full min-w-0 max-w-full" type="date" v-model="schedule.due_on" required />
                </label>
                <label class="ds-label min-w-0 max-w-full">
                    Intervalo en días
                    <input
                        class="ds-input block w-full min-w-0 max-w-full"
                        type="number"
                        v-model.number="schedule.days"
                        min="1" max="3650"
                        required
                    />
                </label>
                <TButton class="self-end" type="submit" :disabled="!schedule.owner_id">Programar revisión</TButton>
            </form>
            <div v-if="current.can_schedule && current.schedule?.owner_id === actorId">
                <label class="ds-label min-w-0 max-w-full grid">
                    Conclusión
                    <textarea class="ds-input block w-full min-w-0 max-w-full" v-model="conclusion" maxlength="4000" />
                </label>
                <TButton variant="secondary" :disabled="!conclusion.trim()" @click="save('ratificar', { text: conclusion })">
                    Ratificar y programar siguiente
                </TButton>
            </div>
            <p v-for="r in current.reviews" :key="r.id">#{{ r.author_id }} · {{ r.created_at }} · {{ r.text }}</p>
        </section>
        <section class="ds-panel space-y-3">
            <h2 class="ds-title">Impacto de la modificación</h2>
            <a v-for="(r, key) in current.references" :key="key" class="block text-brand underline" :href="r.url">
                {{ r.label }} · Fuente #{{ r.version }}
            </a>
            <p v-if="!Object.keys(current.references).length">
                Esta versión no tiene referencias visibles desde esta cuenta.
            </p>
            <form
                v-else-if="current.manage"
                class="grid min-w-0 grid-cols-1 gap-3"
                @submit.prevent="save('impacto', impact)"
            >
                <label class="ds-label min-w-0 max-w-full">
                    Referencia
                    <select class="ds-input block w-full min-w-0 max-w-full" v-model="impact.ref" required>
                        <option value="" disabled>Selecciona una referencia</option>
                        <option v-for="(r, key) in current.references" :key="key" :value="key">{{ r.label }}</option>
                    </select>
                </label>
                <label class="ds-label min-w-0 max-w-full">
                    Responsable
                    <select class="ds-input block w-full min-w-0 max-w-full" v-model.number="impact.owner_id" required>
                        <option value="0" disabled>Selecciona una persona</option>
                        <option v-for="o in current.owners" :key="o.id" :value="o.id">{{ o.name }}</option>
                    </select>
                </label>
                <label>
                    <input type="checkbox" v-model="impact.required" />
                    Requiere revisión
                </label>
                <label class="ds-label min-w-0 max-w-full">
                    Motivo
                    <input class="ds-input block w-full min-w-0 max-w-full" v-model="impact.text" required />
                </label>
                <TButton type="submit" :disabled="!impact.ref || !impact.owner_id">Registrar impacto</TButton>
            </form>
            <p v-for="r in current.impacts" :key="r.id">
                {{ current.references[r.ref].label }} · {{ r.required ? 'Revisar' : 'Sin revisión' }} · Responsable #{{
                    r.owner_id
                }}
                · {{ r.text }}
            </p>
        </section>
    </fieldset>
</template>
