<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3'
import { states, type Reviews, type Option } from './types'
import RecordForm from './RecordForm.vue'
import Timeline from './Timeline.vue'
const page = usePage<{ auth: { id: number } }>()
const exception = Number(new URLSearchParams(window.location.search).get('excepcion'))
defineProps<
    Reviews & {
        part: 'services' | 'exceptions' | 'overdue' | 'campaigns'
        officer: boolean
        companies: Option[]
        proofs: Record<number, Option[]>
        actions: (Option & { company: number | null })[]
    }
>()
</script>
<template>
    <section v-if="part === 'services'">
        <h2 class="ds-title">Reevaluación de proveedores</h2>
        <p class="ds-description">
            Cada servicio mantiene su propio calendario por empresa. Las relaciones finalizadas conservan el historial.
        </p>
        <p v-if="!services.length" class="mt-3 text-muted">Sin servicios visibles.</p>
        <details v-for="service in services" :key="service.id" class="mt-3 border-t border-line pt-3" :open="services.length === 1">
            <summary class="cursor-pointer font-semibold text-brand">
                {{ service.name }} · {{ companies.find((c) => c.id === service.company_id)?.name }} ·
                {{ service.next ?? 'Fuera de vigencia' }}
            </summary>
            <div class="mt-2 grid gap-3">
                <p>Cargo responsable #{{ service.owner }}</p>
                <Timeline :events="service.events" />
                <RecordForm v-if="service.editable" :path="'proveedor/' + service.id" label="Guardar reevaluación">
                    <label>
                        Criterios
                        <textarea class="ds-input" name="reason" required />
                    </label>
                    <label>
                        Resultado
                        <textarea class="ds-input" name="result" required />
                    </label>
                    <label>
                        Próxima revisión
                        <input type="date" class="ds-input" name="next" required />
                    </label>
                    <label>
                        Respaldo vigente
                        <select name="version" class="ds-input" required>
                            <option v-for="p in proofs[service.company_id]" :key="p.id" :value="p.id">{{ p.name }}</option>
                        </select>
                    </label>
                    <label>
                        Acción de mejora
                        <select name="action" class="ds-input">
                            <option value="">Sin acción</option>
                            <option
                                v-for="a in actions.filter((a) => a.company === service.company_id)"
                                :key="a.id"
                                :value="a.id"
                            >
                                {{ a.name }}
                            </option>
                        </select>
                    </label>
                </RecordForm>
            </div>
        </details>
    </section>
    <section v-if="part === 'exceptions' && officer">
        <h2 class="ds-title">Excepciones y compensaciones</h2>
        <p v-if="!exceptions.length" class="ds-description">Sin excepciones vigentes.</p>
        <details v-for="e in exceptions" :key="e.id" class="mt-3 border-t border-line pt-3" :open="exceptions.length === 1 || exception === e.id">
            <summary class="cursor-pointer font-semibold text-brand">
                {{ e.name }} · {{ e.review ? 'Revisar' : 'Con respaldo' }} · {{ e.expires_on ?? 'Sin vencimiento' }}
            </summary>
            <div class="mt-3 grid gap-2">
                <p>{{ e.conditions }} · Límites · {{ e.limits }}</p>
                <p>{{ e.compensation }} · {{ e.control ?? 'Sin asociar' }} · {{ e.owner }} · Revisión {{ e.review_on }}</p>
                <a
                    v-for="file in e.documents"
                    :key="file.id"
                    :href="'/evidencias/versiones/' + file.id"
                    class="text-brand underline"
                >
                    {{ file.title }}
                </a>
                <RecordForm :path="'compensar/' + e.id" label="Vincular aplicación">
                    <label>
                        Control compensatorio
                        <select class="ds-input" name="control" required>
                            <option
                                v-for="control in decisions.filter((d) => d.company === e.company_id)"
                                :key="control.id"
                                :value="control.id"
                            >
                                {{ control.name }}
                            </option>
                        </select>
                    </label>
                </RecordForm>
            </div>
        </details>
    </section>
    <section v-if="part === 'overdue' && officer">
        <h2 class="ds-title">Acciones vencidas</h2>
        <p class="ds-description">
            La notificación solo se envía cuando confirmas el escalamiento a una persona con acceso.
        </p>
        <p v-if="!overdue.length" class="mt-3 text-muted">Sin acciones vencidas.</p>
        <details v-for="row in overdue" :key="row.id" class="mt-3 border-t border-line pt-3" open>
            <summary class="cursor-pointer font-semibold text-brand">{{ row.name }} · {{ row.due_on }}</summary>
            <Timeline :events="row.events" />
            <RecordForm :path="'escalar/' + row.id" label="Confirmar decisión">
                <label>
                    Gestiones previas y motivo
                    <textarea class="ds-input" name="reason" required />
                </label>
                <label>
                    Decisión
                    <select class="ds-input" name="escalate">
                        <option value="no">Registrar sin escalar</option>
                        <option value="yes">Escalar y notificar</option>
                    </select>
                </label>
                <label>
                    Destinatario
                    <select class="ds-input" name="recipient">
                        <option value="">Seleccionar al escalar</option>
                        <option v-for="user in recipients" :key="user.id" :value="user.id">{{ user.name }}</option>
                    </select>
                </label>
            </RecordForm>
        </details>
    </section>
    <section v-if="part === 'campaigns' && officer">
        <h2 class="ds-title">Recertificación de accesos</h2>
        <p class="mb-3 text-muted">
            La decisión no modifica permisos. Ejecuta los cambios en Accesos y vuelve aquí para comprobar el resultado.
        </p>
        <RecordForm v-if="officer" path="campanas" label="Abrir campaña">
            <label>
                Campaña
                <input name="name" class="ds-input" required />
            </label>
            <label>
                Próxima revisión
                <input type="date" name="next" class="ds-input" required />
            </label>
        </RecordForm>
        <details v-for="campaign in campaigns" :key="campaign.id" class="mt-3 border-t border-line pt-3" :open="campaigns.length === 1">
            <summary class="cursor-pointer font-semibold text-brand">
                {{ campaign.name }} · {{ campaign.items.length }} concesiones · {{ campaign.next_on }}
            </summary>
            <article v-for="grant in campaign.items" :key="grant.grant_id" class="mt-4 grid gap-2">
                <h3 class="font-semibold">
                    #{{ grant.grant_id }} · {{ grant.name }} · {{ grant.snapshot.label || grant.snapshot.resource + ' · ' + grant.snapshot.action }}
                    <span v-if="grant.snapshot.resource_id"> · {{ grant.snapshot.scope_type }} #{{ grant.snapshot.resource_id }}</span>
                </h3>
                <p>
                    {{ grant.snapshot.company_id ? 'Empresa ' + grant.snapshot.company_id : 'Todas las empresas' }} · {{ grant.snapshot.starts_at }} –
                    {{ grant.snapshot.ends_at ?? 'Sin término' }}
                </p>
                <details v-if="grant.snapshot.permissions?.length">
                    <summary class="cursor-pointer font-semibold text-brand">Permisos al abrir la campaña</summary>
                    <ul class="grid gap-1 pl-3 text-sm">
                        <li v-for="key in grant.snapshot.permissions" :key>{{ key }}</li>
                    </ul>
                </details>
                <Link v-if="grant.committee_id" :href="'/comite#asunto-' + grant.committee_id" class="font-semibold text-brand">
                    {{ grant.proposal ? 'Pendiente de votación' : grant.decision ? 'Ver acuerdo' : 'Propuesta rechazada' }} · Asunto #{{ grant.committee_id }}
                </Link>
                <p v-if="grant.proposal" class="text-muted">{{ states[grant.proposal] }} · {{ grant.reason }}</p>
                <p v-else-if="grant.user_id === page.props.auth.id && !grant.decision" class="text-muted">Otro OSI debe proponer la revisión de tus accesos.</p>
                <RecordForm
                    v-else-if="!grant.decision"
                    :path="'campanas/' + campaign.id + '/' + grant.grant_id"
                    :label="grant.officer ? 'Proponer al comité' : 'Registrar decisión'"
                >
                    <label>
                        Decisión
                        <select class="ds-input" name="decision" required>
                            <option value="">Elegir</option>
                            <option value="keep">Mantener</option>
                            <option value="change">Modificar</option>
                            <option value="revoke">Revocar</option>
                        </select>
                    </label>
                    <label>
                        Fundamento
                        <input class="ds-input" name="reason" required />
                    </label>
                </RecordForm>
                <template v-else>
                    <p>
                        {{ states[grant.decision] }} · {{ grant.reason }} · #{{ grant.decided_by }} · {{ grant.decided_at }}
                    </p>
                    <p v-if="grant.checked_at">Comprobado · {{ grant.checked_at }}</p>
                    <p v-else-if="grant.remaining?.length" class="text-warning">
                        El permiso sigue vigente por las concesiones #{{ grant.remaining.join(', #') }}. Revisa sus alcances en Accesos.
                    </p>
                    <RecordForm
                        v-else-if="grant.user_id !== page.props.auth.id"
                        :path="'campanas/' + campaign.id + '/' + grant.grant_id + '/comprobar'"
                        label="Comprobar permiso efectivo"
                    >
                        <label v-if="grant.decision === 'change'">
                            Número de la nueva concesión aprobada en Accesos
                            <input class="ds-input" type="number" min="1" required name="replacement" />
                        </label>
                    </RecordForm>
                </template>
            </article>
        </details>
    </section>
</template>
