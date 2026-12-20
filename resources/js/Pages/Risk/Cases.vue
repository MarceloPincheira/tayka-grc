<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import TStatus from '../../Design/TStatus.vue'
import Choices from './Choices.vue'
import Files from './Files.vue'
import FollowUp from './FollowUp.vue'
import TaskForm from './TaskForm.vue'
import Related from './Related.vue'
import { date, descriptions, scoped, type Entry, type Options } from './models'
defineProps<{ entry: Entry; options: Options; officer: boolean; audit: boolean; today: string }>()
const roles = { primary_id: 'Titular', substitute_id: 'Suplente', escalation_id: 'Escalamiento' }
</script>

<template>
    <section v-if="!audit" class="ds-panel grid gap-5">
        <div class="flex flex-wrap items-center gap-3">
            <h2 class="ds-title">{{ entry.service ?? 'Servicio restringido' }}</h2>
            <TStatus :tone="entry.status === 'cerrado' ? 'success' : 'warning'">{{ descriptions[entry.status] }}</TStatus>
            <span>{{ date(entry.occurred_at) }} UTC · Gravedad {{ descriptions[entry.severity]?.toLowerCase() }}</span>
        </div>
        <div>
            <h3 class="font-bold">Guardia al ocurrir el incidente</h3>
            <dl v-if="entry.contacts.primary_id" class="mt-2 grid gap-3 rounded-lg bg-soft p-4 sm:grid-cols-3">
                <div v-for="(role, key) in roles" :key="key">
                    <dt class="ds-label">{{ role }}</dt><dd class="mt-1 font-medium">{{ entry.contacts[key].name }} · #{{ entry.contacts[key].id }}</dd>
                </div>
            </dl>
            <p v-else class="text-muted">No había un turno registrado para este servicio y gravedad.</p>
        </div>
        <div><h3 class="font-bold">Medidas de respuesta</h3><p class="mt-1 whitespace-pre-wrap">{{ entry.measures }}</p></div>
        <div class="grid gap-1">
            <h3 class="font-bold">Riesgos afectados</h3>
            <Link v-for="r in entry.risks" :key="r.id" class="text-brand hover:underline" :href="'/riesgos?id=' + r.id">#{{ r.id }} · {{ r.name }}</Link>
            <p v-if="!entry.risks.length" class="text-muted">Sin riesgos vinculados visibles.</p>
        </div>
        <Files :versions="entry.versions" />
        <FollowUp v-if="entry.manage" :incident="entry" :item="entry" :company="entry.company_id" :options="options" />
    </section>

    <template v-else>
        <section class="ds-panel grid gap-4">
            <h2 class="ds-title">Período · {{ date(entry.starts_on) }} – {{ date(entry.ends_on) }}</h2>
            <p v-if="entry.certification" class="text-muted">Acceso individual de certificación. Puedes consultar este expediente y sus hallazgos durante el período indicado.</p>
            <Files v-else :versions="entry.versions" />
            <details v-if="officer">
                <summary class="font-semibold text-brand">Acceso individual de certificación</summary>
                <p class="ds-description">Solo lectura del expediente y sus hallazgos durante el período de la auditoría.</p>
                <div v-for="reader in entry.readers" :key="reader.id" class="my-3 flex flex-wrap items-center justify-between gap-3">
                    {{ reader.name }} · #{{ reader.id }}
                    <TaskForm compact danger :action="'/auditorias/' + entry.id + '/lectores'" submit="Revocar acceso">
                        <input type="hidden" name="reader_id" :value="reader.id" /><input type="hidden" name="revoke" value="1" />
                    </TaskForm>
                </div>
                <TaskForm v-if="today <= entry.ends_on" class="mt-3" :action="'/auditorias/' + entry.id + '/lectores'" submit="Autorizar lectura">
                    <input type="hidden" name="revoke" value="0" />
                    <label class="grid gap-1.5 font-medium">Auditor externo
                        <select class="ds-input min-w-0" name="reader_id" required>
                            <option value="">Selecciona una cuenta sin permisos internos</option>
                            <option v-for="user in options.users" :value="user.id" :key="user.id">{{ user.name }} · #{{ user.id }}</option>
                        </select>
                    </label>
                </TaskForm>
                <p v-else class="mt-3 text-muted">El período ha terminado.</p>
            </details>
            <details v-if="entry.manage">
                <summary class="font-semibold text-brand">Registrar hallazgo o no conformidad</summary>
                <TaskForm class="mt-4" :action="'/auditorias/' + entry.id + '/hallazgos'" submit="Registrar hallazgo">
                    <label class="grid gap-1.5 font-medium">Descripción<input name="name" class="ds-input" required maxlength="255" /></label>
                    <label class="grid gap-1.5 font-medium">Tipo
                        <select name="kind" class="ds-input" required>
                            <option value="hallazgo">Hallazgo</option><option value="no_conformidad">No conformidad</option>
                        </select>
                    </label>
                    <Choices name="versions" label="Evidencias del hallazgo" :options="scoped(options.versions, entry.company_id)" />
                </TaskForm>
            </details>
        </section>
        <h2 class="ds-title">Hallazgos y no conformidades · {{ entry.findings.length }}</h2>
        <article v-for="f in entry.findings" :key="f.id" :id="'hallazgo-' + f.id" class="ds-panel grid gap-4">
            <div class="flex flex-wrap items-center gap-3">
                <h3 class="font-bold">{{ f.kind === 'no_conformidad' ? 'No conformidad' : 'Hallazgo' }} #{{ f.id }} · {{ f.name }}</h3>
                <TStatus :tone="f.status === 'cerrado' ? 'success' : 'warning'">{{ descriptions[f.status] }}</TStatus>
            </div>
            <Files v-if="!entry.certification" :versions="f.versions" />
            <FollowUp v-if="entry.manage" :item="f" :company="entry.company_id" :options="options" />
            <Related v-if="!entry.certification" :entry="f" :officer="officer" kind="finding" :company="entry.company_id" :actionable="entry.actionable" />
        </article>
    </template>
</template>
