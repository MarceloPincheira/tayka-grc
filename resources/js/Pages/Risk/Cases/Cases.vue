<script setup lang="ts">
import { nextTick, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import TStatus from '../../../Design/TStatus.vue'
import Choices from '../Shared/Choices.vue'
import Files from '../Shared/Files.vue'
import FollowUp from '../Actions/FollowUp.vue'
import TaskEditor from '../Actions/TaskEditor.vue'
import TaskForm from '../Actions/TaskForm.vue'
import Related from './Related.vue'
import { date, followUpState, scoped, type Entry, type Options } from '../models'
const props = defineProps<{ entry: Entry; options: Options; officer: boolean; audit: boolean; today: string }>()
const findingForm = ref<InstanceType<typeof TaskEditor>>()
const findingVersion = ref(0)
async function findingSaved() {
    findingForm.value?.close()
    findingVersion.value++
    await nextTick()
    document.getElementById('hallazgo-' + props.entry.findings.at(-1)?.id)?.focus()
}
</script>

<template>
    <section v-if="!audit" class="ds-panel grid gap-5">
        <FollowUp v-if="entry.manage" :incident="entry" :item="entry" :company="entry.company_id" :options="options" />
        <div><h2 class="ds-title">Medidas de respuesta</h2><p class="mt-1 whitespace-pre-wrap">{{ entry.measures }}</p></div>
        <Files :versions="entry.versions" />
        <details v-if="entry.risks.length">
            <summary class="font-semibold text-brand">Riesgos afectados · {{ entry.risks.length }}</summary>
            <Link v-for="r in entry.risks" :key="r.id" class="mt-2 block text-brand hover:underline" :href="'/riesgos?id=' + r.id">#{{ r.id }} · {{ r.name }}</Link>
        </details>
        <p v-else class="text-muted">Sin riesgos vinculados visibles.</p>
    </section>

    <template v-else>
        <section class="ds-panel grid gap-4">
            <p v-if="entry.certification" class="text-muted">
                {{ entry.internal_reader ? 'Auditoría interna' : 'Acceso individual de certificación' }} · Solo lectura.
                Comunica tus observaciones al OSI para que las registre.
                <Link class="font-semibold text-brand underline" href="/revision-direccion">Ver expedientes autorizados</Link>
            </p>
            <Files v-else :versions="entry.versions" />
            <p v-if="entry.closed_at" class="text-muted">Auditoría cerrada el {{ date(entry.closed_at.slice(0, 10)) }}.</p>
            <details v-else-if="entry.can.close && !entry.certification" name="editar-registro">
                <summary class="font-semibold text-brand">Cerrar auditoría</summary>
                <p class="ds-description my-3">El cierre es definitivo. Termina el acceso de los auditores designados y bloquea los cambios en los hallazgos.</p>
                <TaskForm compact danger :action="'/auditorias/' + entry.id + '/cerrar'" submit="Confirmar cierre de auditoría" />
            </details>
            <details name="editar-registro" v-if="officer && entry.manage && !entry.certification">
                <summary class="font-semibold text-brand">Acceso individual de certificación</summary>
                <p class="ds-description">Solo lectura del expediente y sus hallazgos durante el período de la auditoría.</p>
                <div v-for="reader in entry.readers" :key="reader.id" class="my-3 flex flex-wrap items-center justify-between gap-3">
                    {{ reader.name }} · #{{ reader.id }}
                    <TaskForm compact danger :action="'/auditorias/' + entry.id + '/lectores'" submit="Revocar acceso">
                        <input type="hidden" name="reader_id" :value="reader.id" /><input type="hidden" name="revoke" value="1" />
                    </TaskForm>
                </div>
                <p v-if="today > entry.ends_on" class="mt-3 text-muted">El período ha terminado.</p>
                <p v-else-if="!options.users?.length" class="mt-3 text-muted">No hay cuentas activas disponibles sin permisos internos.</p>
                <TaskForm v-else class="mt-3" :action="'/auditorias/' + entry.id + '/lectores'" submit="Autorizar lectura">
                    <input type="hidden" name="revoke" value="0" />
                    <label class="grid gap-1.5 font-medium">Auditor externo
                        <select class="ds-input min-w-0" name="reader_id" required>
                            <option value="">Selecciona una cuenta sin permisos internos</option>
                            <option v-for="user in options.users" :value="user.id" :key="user.id">{{ user.name }} · #{{ user.id }}</option>
                        </select>
                    </label>
                </TaskForm>
            </details>
            <TaskEditor ref="findingForm" id="nuevo-hallazgo" v-if="entry.manage && !entry.certification"
                :secondary="entry.findings.some(f => f.status !== 'cerrado')" title="Añadir hallazgo o no conformidad">
                <TaskForm :key="findingVersion" @saved="findingSaved" class="mt-4" :action="'/auditorias/' + entry.id + '/hallazgos'" submit="Registrar hallazgo">
                    <label class="grid gap-1.5 font-medium">Descripción<input name="name" class="ds-input" required maxlength="255" /></label>
                    <label class="grid gap-1.5 font-medium">Tipo
                        <select name="kind" class="ds-input" required>
                            <option value="hallazgo">Hallazgo</option><option value="no_conformidad">No conformidad</option>
                        </select>
                    </label>
                    <label class="grid gap-1.5 font-medium">Procedencia de la observación
                        <input class="ds-input" name="source" maxlength="255" placeholder="Por ejemplo, reunión de apertura" />
                    </label>
                    <label v-if="officer" class="grid gap-1.5 font-medium">Visibilidad del hallazgo
                        <select class="ds-input" name="released">
                            <option value="0">Solo equipo interno</option>
                            <option value="1">Compartir con auditores designados</option>
                        </select>
                    </label>
                    <Choices name="versions" label="Evidencias del hallazgo" :options="scoped(options.versions, entry.company_id)" />
                </TaskForm>
            </TaskEditor>
        </section>
        <h2 class="ds-title">Hallazgos y no conformidades · {{ entry.findings.length }}</h2>
        <p v-if="!entry.findings.length" class="text-muted">No hay hallazgos ni no conformidades visibles en esta auditoría.</p>
        <article v-for="f in entry.findings" :key="f.id" tabindex="-1" :id="'hallazgo-' + f.id" class="ds-panel grid scroll-mt-24 gap-4 target:ring-2 target:ring-brand">
            <div class="flex flex-wrap items-center gap-3">
                <h3 class="font-bold">{{ f.kind === 'no_conformidad' ? 'No conformidad' : 'Hallazgo' }} #{{ f.id }} · {{ f.name }}</h3>
                <TStatus :tone="f.status === 'cerrado' ? 'success' : f.status === 'en_proceso' ? 'info' : 'warning'">{{ followUpState(f.status, f.kind) }}</TStatus>
            </div>
            <p v-if="f.source" class="text-sm text-muted">Procedencia · {{ f.source }}</p>
            <div v-if="officer && entry.manage && !entry.certification" class="flex flex-wrap items-center gap-3">
                <span class="text-sm text-muted">{{ f.released ? 'Visible para auditores designados' : f.released === null ? 'Visible para certificación externa' : 'Solo equipo interno' }}</span>
                <TaskForm v-if="!f.released" compact :action="'/hallazgos/' + f.id + '/publicacion'" submit="Compartir con auditores">
                    <input type="hidden" name="released" value="1" />
                </TaskForm>
                <TaskForm v-if="f.released !== false" compact :action="'/hallazgos/' + f.id + '/publicacion'" submit="Retirar de la vista de auditores">
                    <input type="hidden" name="released" value="0" />
                </TaskForm>
            </div>
            <Files v-if="!entry.certification" :versions="f.versions" />
            <FollowUp v-if="entry.manage && !entry.certification" :item="f" :company="entry.company_id" :options="options" />
            <Related v-if="!entry.certification" :entry="f" :officer="officer" kind="finding" :company="entry.company_id" :actionable="entry.actionable" />
        </article>
    </template>
</template>
