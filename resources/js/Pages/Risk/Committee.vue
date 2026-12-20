<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, usePage } from '@inertiajs/vue3'
import TStatus from '../../Design/TStatus.vue'
import TProgress from '../../Design/TProgress.vue'
import TaskForm from './TaskForm.vue'
import Session from './Session.vue'
import Delegations from './Delegations.vue'
import { date, descriptions, origins as labels, title } from './models'
import type { Committee } from './committee'

const props = defineProps<Committee>()
const query = new URL(usePage().url, location.origin).searchParams
const type = ref(query.get('origin_type') || 'risk')
const initial = Number(query.get('origin_id'))
const chosenRule = ref('risk')
const available = computed(() => props.meetings.filter(m => !props.minutes.some(v => v.meeting_id === m.id)))
const pending = computed(() => props.topics.filter(t => !t.resolved_at))
const resolved = computed(() => props.topics.filter(t => t.resolved_at))
</script>

<template>
    <Head title="Comité" />
    <div class="grid min-w-0 gap-5 [overflow-wrap:anywhere]">
        <header>
            <h1 class="text-[32px] leading-10 font-extrabold">Comité de seguridad</h1>
            <nav class="mt-3 flex flex-wrap gap-4 font-semibold text-brand">
                <a href="#agenda">Agenda · {{ pending.length }}</a><a href="#decisiones">Decisiones · {{ resolved.length }}</a>
                <a href="#sesiones">Sesiones y actas</a><a href="#suplencias">Suplencias</a>
            </nav>
        </header>
        <section v-if="officer || member" class="ds-panel grid gap-4">
            <details v-if="officer" :open="!!initial">
                <summary class="font-semibold text-brand">Elevar un asunto a la agenda</summary>
                <TaskForm class="mt-4" action="/comite/asuntos" submit="Incorporar a la agenda">
                    <label class="grid gap-1.5 font-medium">Origen
                        <select name="origin_type" v-model="type" class="ds-input">
                            <option v-for="(_, key) in origins" :key="key" :value="key">{{ labels[key] }}</option>
                        </select>
                    </label>
                    <label class="grid gap-1.5 font-medium">Registro
                        <select name="origin_id" class="ds-input min-w-0" :value="initial || ''" required :key="type">
                            <option value="">Selecciona un registro</option>
                            <option v-for="o in origins[type]" :key="o.id" :value="o.id">#{{ o.id }} · {{ o.name }}</option>
                        </select>
                    </label>
                    <label class="grid gap-1.5 font-medium sm:col-span-2">Acuerdo propuesto
                        <input name="title" class="ds-input" required maxlength="255" />
                    </label>
                </TaskForm>
            </details>
            <details v-if="officer && origins.action?.length">
                <summary class="font-semibold text-brand">Propuestas para seguimiento · {{ origins.action.length }}</summary>
                <div v-for="a in origins.action" :key="a.id" class="mt-3 flex flex-wrap items-center gap-3">
                    <Link :href="'/acciones?id=' + a.id" class="font-medium text-brand">{{ a.name }}</Link>
                    <span>{{ a.owner }}</span>
                    <TProgress :value="a.progress" class="w-28" :label="a.name" />
                    <span>{{ date(a.due_on) }}</span>
                    <TStatus v-if="a.due_on < currentTime.slice(0, 10)" tone="danger">Vencida</TStatus>
                    <TaskForm compact action="/comite/asuntos" submit="Añadir a la agenda">
                        <input type="hidden" name="origin_type" value="action" /><input type="hidden" name="origin_id" :value="a.id" />
                        <input type="hidden" name="title" :value="('Seguimiento · ' + a.name).slice(0,255)" />
                    </TaskForm>
                </div>
            </details>
            <details v-if="member">
                <summary class="font-semibold text-brand">Configurar quórum y mayoría por tipo</summary>
                <p class="ds-description">Las reglas afectan las próximas votaciones. Las suplencias de emergencia exigen unanimidad.</p>
                <TaskForm class="mt-4" action="/comite/reglas" submit="Guardar regla">
                    <label class="grid gap-1.5 font-medium sm:col-span-2">Tipo de acuerdo
                        <select class="ds-input" name="origin_type" v-model="chosenRule">
                            <option v-for="key in types" :key="key" :value="key">{{ labels[key] }}</option>
                        </select>
                    </label>
                    <label class="grid gap-1.5 font-medium">Quórum
                        <input type="number" class="ds-input" name="quorum" min="1" :max="members.length" :value="rules[chosenRule]?.quorum" required />
                    </label>
                    <label class="grid gap-1.5 font-medium">Mayoría (% de votos emitidos)
                        <input type="number" class="ds-input" name="majority" min="51" max="100" :value="rules[chosenRule]?.majority" required />
                    </label>
                </TaskForm>
            </details>
        </section>
        <template v-for="section in [{ id: 'agenda', label: 'Agenda y votaciones', list: pending }, { id: 'decisiones', label: 'Decisiones y seguimiento', list: resolved }]" :key="section.id">
            <h2 :id="section.id" class="font-display text-2xl font-bold">{{ section.label }}</h2>
            <p v-if="!section.list.length" class="text-muted">Sin asuntos en esta sección.</p>
            <article v-for="t in section.list" :key="t.id" :id="'asunto-' + t.id" class="ds-panel grid gap-3 target:ring-2 target:ring-brand">
                <div class="flex flex-wrap items-center gap-3">
                    <TStatus :tone="t.status === 'aprobado' ? 'success' : ['rechazado', 'no_activada'].includes(t.status) ? 'danger' : t.status === 'pendiente_criterio' ? 'warning' : 'info'">
                        {{ descriptions[t.status] }}
                    </TStatus>
                    <span class="text-xs text-muted">Asunto #{{ t.id }} · {{ labels[t.origin_type] }} #{{ t.origin_id }}</span>
                    <strong v-if="t.urgent">Urgente</strong>
                    <span v-if="t.meeting_id">{{ title(meetings,t.meeting_id) }}</span>
                </div>
                <h3 class="ds-title">{{ t.title }}</h3>
                <p class="whitespace-pre-wrap text-muted">{{ t.details }}</p>
                <p v-if="t.status === 'pendiente_criterio'" class="rounded-lg bg-warning-soft p-3 text-warning">La persona propuesta integra el comité. Queda pendiente decidir cómo computar su voto. Se mantiene la unanimidad y la suplencia sigue sin activarse.</p>
                <p v-if="t.status === 'no_activada'" class="text-danger">Se conserva la votación. Al resolverla, la designación, las cuentas o el período ya no cumplían los requisitos de la suplencia.</p>
                <p v-if="t.deadline" class="font-medium">Quórum {{ t.quorum }} de {{ t.electorate?.length }} · Mayoría {{ t.majority }} % · Plazo {{ date(t.deadline) }} UTC</p>
                <template v-if="officer && ['agenda', 'postergado'].includes(t.status)">
                    <details>
                        <summary class="font-semibold text-brand">Editar asunto o asignar sesión</summary>
                        <TaskForm class="mt-3" :action="'/comite/asuntos/' + t.id + '/editar'" submit="Guardar en agenda">
                            <label class="grid gap-1.5 font-medium">Acuerdo
                                <input name="title" class="ds-input" :value="t.title" maxlength="255" required />
                            </label>
                            <label class="grid gap-1.5 font-medium">Sesión
                                <select class="ds-input min-w-0" name="meeting_id" :value="t.meeting_id ?? ''">
                                    <option value="">Próxima agenda</option>
                                    <option v-for="m in available" :key="m.id" :value="m.id">{{ m.name }}</option>
                                </select>
                            </label>
                        </TaskForm>
                    </details>
                    <TaskForm v-if="t.status === 'agenda'" compact :action="'/comite/asuntos/' + t.id + '/postergar'" submit="Postergar" />
                </template>
                <details v-if="t.status === 'agenda' && (officer || t.origin_type === 'privilege')">
                    <summary class="font-semibold text-brand">Preparar votación</summary>
                    <TaskForm class="mt-3" :action="'/comite/asuntos/' + t.id + '/abrir'" submit="Abrir votación y avisar">
                        <label class="grid gap-1.5 font-medium">Sesión
                            <select class="ds-input min-w-0" name="meeting_id" :value="t.meeting_id ?? ''">
                                <option value="">Urgente fuera de sesión</option>
                                <option v-for="m in available" :key="m.id" :value="m.id">{{ m.name }}</option>
                            </select>
                        </label>
                        <label class="grid gap-1.5 font-medium">Plazo de votación (UTC)
                            <input class="ds-input min-w-0" required type="datetime-local" name="deadline" />
                        </label>
                        <p v-if="rules[t.origin_type]" class="sm:col-span-2">Quórum {{ rules[t.origin_type].quorum }} · Mayoría {{ rules[t.origin_type].majority }} %</p>
                        <template v-else>
                            <label class="grid gap-1.5 font-medium">Quórum de {{ members.length }} integrantes
                                <input name="quorum" class="ds-input" type="number" required min="1" :max="members.length" />
                            </label>
                            <label class="grid gap-1.5 font-medium">Mayoría (% de votos emitidos)
                                <input name="majority" class="ds-input" type="number" required min="51" max="100" />
                            </label>
                        </template>
                    </TaskForm>
                </details>
                <TaskForm v-if="t.can_vote" :action="'/comite/asuntos/' + t.id + '/votar'" submit="Registrar voto definitivo">
                    <label class="grid gap-1.5 font-medium">Mi voto
                        <select class="ds-input" name="vote" required>
                            <option value="">Selecciona una opción</option><option value="si">A favor</option><option value="no">En contra</option><option value="abstencion">Abstención</option>
                        </select>
                    </label>
                </TaskForm>
                <template v-if="t.resolved_at">
                    <p>Decisión del {{ date(t.resolved_at) }} UTC</p>
                    <ul class="grid gap-1 rounded-lg bg-soft p-3">
                        <li v-for="v in t.votes" :key="v.user_id">{{ title(users, v.user_id) }} · {{ descriptions[v.vote] }} · {{ date(v.created_at) }}</li>
                        <li v-if="!t.votes?.length">Sin votos registrados.</li>
                    </ul>
                    <p v-if="t.snapshot" class="tabular-nums">Residual al decidir · {{ t.snapshot.residual?.score ?? 'Sin evaluar' }} ({{ date(t.snapshot.residual?.assessed_on) }}) · Actual {{ t.current?.residual?.score ?? 'Sin evaluar' }} ({{ date(t.current?.residual?.assessed_on) }})</p>
                    <p v-if="t.current?.owner">Cargo propietario al decidir · {{ t.snapshot?.owner ?? 'Sin registro histórico' }} · Actual · {{ t.current.owner }}</p>
                    <div v-for="a in t.actions" :key="a.id" class="flex flex-wrap items-center gap-3">
                        <strong>{{ a.name }}</strong> {{ a.owner }} · {{ date(a.due_on) }} <TProgress class="w-32" :value="a.progress" :label="a.name" />
                    </div>
                    <Link v-if="officer && t.status === 'aprobado'" class="font-semibold text-brand" :href="'/acciones?origin_type=topic&origin_id=' + t.id">Crear acción del acuerdo</Link>
                </template>
            </article>
        </template>
        <h2 class="text-2xl font-bold" id="sesiones">Sesiones y actas</h2>
        <TaskForm v-if="officer" class="ds-panel" action="/comite/sesiones" submit="Crear sesión con pendientes">
            <label class="grid gap-1.5 font-medium">Nombre de la sesión<input class="ds-input" name="name" required maxlength="255" /></label>
            <label class="grid gap-1.5 font-medium">Inicio (UTC)<input class="ds-input min-w-0" required type="datetime-local" name="starts_at" /></label>
        </TaskForm>
        <Session v-for="m in meetings" :key="m.id" :meeting="m" :minutes="minutes.filter(v => v.meeting_id === m.id)" :committee="props" />
        <Delegations :committee="props" />
    </div>
</template>
