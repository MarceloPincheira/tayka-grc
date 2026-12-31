<script setup lang="ts">
import { computed, ref } from 'vue'
import TButton from '../../Design/TButton.vue'
import TStatus from '../../Design/TStatus.vue'
import Register from './shared/Register.vue'
import Command from './shared/Command.vue'
import Input from './shared/Input.vue'
import { role, shortDate, type RegisterProps } from './shared/types'
import { series } from './shared/rules'
import type { Activity } from './shared/privacy'
import PrivacyCases from './shared/PrivacyCases.vue'
const props = defineProps<RegisterProps<Activity>>()
const path = computed(() => '/privacidad/' + props.detail?.id)
const current = computed(() => props.detail?.versions[0])
const purposes = ref(current.value?.purposes.length ?? 1)
const parties = ref(current.value?.parties.length ?? 0)
const categories = ref(current.value?.categories.join('\n') ?? '')
const disposition = ref<Record<number, string>>({})
</script>

<template>
    <Register
        :book="props"
        title="Privacidad"
        path="/privacidad"
        description="Mantén el registro de tratamientos, evalúa sus riesgos y revisa los plazos de conservación."
        create="Registrar tratamiento"
        save="Guardar tratamiento"
        revisable
    >
        <template #form="{ sources }">
            <Input label="Categorías de titulares" name="subjects" :initial="current?.subjects" />
            <Input
                label="Categorías de datos"
                name="category_list"
                type="textarea"
                :initial="categories"
                hint="Una categoría por línea."
                @change="categories = $event"
            />
            <input
                v-for="category in series(categories)"
                :key="category"
                name="categories[]"
                type="hidden"
                :value="category"
            />
            <h3 class="col-span-full font-semibold">Finalidades del tratamiento</h3>
            <template v-for="n in purposes" :key="n">
                <Input
                    label="Finalidad"
                    :name="'purposes[' + (n - 1) + '][purpose]'"
                    :initial="current?.purposes[n - 1]?.purpose"
                />
                <Input
                    label="Base de legitimación"
                    :name="'purposes[' + (n - 1) + '][basis]'"
                    :initial="current?.purposes[n - 1]?.basis"
                />
            </template>
            <div class="col-span-full flex flex-wrap gap-2">
                <TButton variant="secondary" @click="purposes++">Agregar finalidad</TButton>
                <TButton v-if="purposes > 1" variant="ghost" @click="purposes--">Quitar última finalidad</TButton>
            </div>
            <h3 class="col-span-full font-semibold">Encargados y destinatarios</h3>
            <fieldset
                v-for="n in parties"
                :key="n"
                class="col-span-full grid min-w-0 gap-3 rounded-lg border border-line p-3 sm:grid-cols-2"
            >
                <legend>Tercero {{ n }}</legend>
                <Input
                    label="Proveedor"
                    type="select"
                    :name="'parties[' + (n - 1) + '][supplier_id]'"
                    :values="sources.suppliers"
                    :initial="current?.parties[n - 1]?.id"
                />
                <Input
                    label="Relación"
                    type="select"
                    :name="'parties[' + (n - 1) + '][role]'"
                    :choices="['encargado', 'destinatario']"
                    :initial="current?.parties[n - 1]?.role"
                />
                <Input
                    label="Desde"
                    type="date"
                    :name="'parties[' + (n - 1) + '][starts_on]'"
                    :initial="current?.parties[n - 1]?.starts_on"
                />
                <Input
                    label="Hasta"
                    type="date"
                    :name="'parties[' + (n - 1) + '][ends_on]'"
                    optional
                    :initial="current?.parties[n - 1]?.ends_on"
                />
            </fieldset>
            <div class="col-span-full flex flex-wrap gap-2">
                <TButton variant="secondary" :disabled="!sources.suppliers?.length" @click="parties++">
                    Agregar tercero
                </TButton>
                <TButton v-if="parties" variant="ghost" @click="parties--">Quitar último tercero</TButton>
            </div>
        </template>

        <template v-if="detail && current">
            <section class="ds-panel grid min-w-0 gap-4">
                <h2 class="ds-title">Tratamiento y evaluaciones</h2>
                <details
                    v-for="version in detail.versions"
                    :key="version.version"
                    :open="version.version === detail.version"
                >
                    <summary class="cursor-pointer font-semibold text-brand">
                        Versión {{ version.version }} · {{ shortDate(version.created_at) }} · Autor {{ version.author_id }}
                    </summary>
                    <div class="mt-3 grid gap-2">
                        <p>Titulares · {{ version.subjects }}</p>
                        <p>Datos · {{ version.categories.join(', ') }}</p>
                        <p v-for="(purpose, n) in version.purposes" :key="n">
                            <strong>{{ purpose.purpose }}</strong>
                            · {{ purpose.basis }}
                        </p>
                        <p v-for="(party, n) in version.parties" :key="n">
                            {{ party.name }} · {{ party.role }} · {{ shortDate(party.starts_on) }} a
                            {{ party.ends_on ? shortDate(party.ends_on) : 'plazo indefinido' }}
                        </p>
                        <TStatus v-if="!version.assessments.length" tone="warning" class="justify-self-start">
                            Pendiente de evaluación
                        </TStatus>
                        <article
                            v-for="(entry, n) in version.assessments"
                            :key="n"
                            class="grid gap-2 rounded-lg bg-soft p-4"
                        >
                            <h3 class="font-semibold">
                                {{ shortDate(entry.created_at) }} · Autor {{ entry.author_id }} ·
                                {{ role(positions, entry.owner_position_id) }}
                            </h3>
                            <p>Riesgos · {{ entry.risks }}</p>
                            <p>Medidas · {{ entry.measures }}</p>
                            <p>Riesgo residual · {{ entry.residual }}</p>
                            <p>Decisión · {{ entry.decision }} · {{ entry.reason }}</p>
                        </article>
                    </div>
                </details>
                <details v-if="abilities.assess">
                    <summary class="cursor-pointer font-semibold text-brand">Evaluar impacto</summary>
                    <Command :target="path + '/evaluaciones'" :version="detail.version" submit="Confirmar evaluación">
                        <Input label="Riesgos para los titulares" name="risks" type="textarea" />
                        <Input label="Medidas" name="measures" type="textarea" />
                        <Input
                            label="Cargo responsable de las medidas"
                            name="owner_position_id"
                            type="select"
                            :values="positions"
                        />
                        <Input label="Riesgo residual" name="residual" />
                        <Input
                            label="Decisión"
                            name="decision"
                            type="select"
                            :choices="['aceptar', 'mitigar', 'rechazar']"
                        />
                        <Input label="Fundamento" name="reason" type="textarea" />
                    </Command>
                </details>
            </section>
            <section class="ds-panel grid min-w-0 gap-4">
                <h2 class="ds-title">Conservación</h2>
                <details v-if="abilities.retain">
                    <summary class="cursor-pointer font-semibold text-brand">Definir plazo de conservación</summary>
                    <Command :target="path + '/conservacion'" :version="detail.version" submit="Registrar plazo">
                        <Input label="Categoría" name="category" type="select" :choices="current.categories" />
                        <Input label="Disposición prevista" name="disposition" />
                        <Input label="Inicio del cómputo" name="starts_on" type="date" />
                        <Input label="Vencimiento" name="due_on" type="date" />
                    </Command>
                </details>
                <p v-if="!detail.retentions.length" class="ds-description">Todavía no se definieron plazos.</p>
                <article v-for="rule in detail.retentions" :key="rule.id" class="grid gap-2 border-t border-line pt-3">
                    <h3 class="font-semibold">
                        {{ rule.category }} · Versión {{ rule.version }}
                        <TStatus :tone="rule.pending ? 'warning' : rule.completed_at ? 'success' : 'info'">
                            {{ rule.pending ? 'Revisión pendiente' : rule.completed_at ? 'Realizada' : 'Vigente' }}
                        </TStatus>
                    </h3>
                    <p>{{ rule.disposition }} · {{ shortDate(rule.starts_on) }} a {{ shortDate(rule.due_on) }}</p>
                    <p v-for="row in rule.decisions" :key="row.id">
                        {{ shortDate(row.created_at) }} · {{ row.decision }} · {{ row.reason }} · Vencimiento previo
                        {{ shortDate(row.previous_due_on) }}
                        <a v-if="abilities.proof" :href="path + '/conservacion/' + row.id + '/evidencia'" class="font-semibold text-brand">
                            Descargar evidencia
                        </a>
                    </p>
                    <Command
                        v-if="rule.pending && abilities.dispose"
                        :target="path + '/conservacion/' + rule.id"
                        submit="Confirmar disposición"
                    >
                        <Input
                            label="Decisión"
                            name="decision"
                            type="select"
                            :choices="['realizar', 'ampliar']"
                            @change="disposition[rule.id] = $event"
                        />
                        <Input
                            v-if="disposition[rule.id] === 'ampliar'"
                            label="Nuevo vencimiento"
                            name="due_on"
                            type="date"
                        />
                        <Input label="Fundamento" name="reason" />
                        <Input label="Evidencia" name="evidence" type="file" />
                    </Command>
                </article>
            </section>
            <PrivacyCases v-if="detail.requests" :detail="detail" />
        </template>
    </Register>
</template>
