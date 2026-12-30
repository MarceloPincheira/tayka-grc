<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import TProgress from '../../../Design/TProgress.vue'
import TStatus from '../../../Design/TStatus.vue'
import { date, descriptions, type Finding } from '../models'
defineProps<{ entry: Finding; kind: string; officer: boolean; company: number; actionable: boolean }>()
</script>

<template>
    <section class="grid gap-4" :class="kind === 'finding' ? 'border-t border-line pt-3' : 'ds-panel'">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h4 v-if="kind === 'finding'" class="font-bold">Tratamiento y seguimiento</h4>
            <h2 v-else class="ds-title">{{ kind === 'action' ? 'Decisiones del comité' : 'Tratamiento y seguimiento' }}</h2>
            <div class="flex flex-wrap gap-4 font-semibold text-brand">
                <Link v-if="actionable && kind !== 'action'" :href="'/acciones?company_id=' + company + '&origin_type=' + kind + '&origin_id=' + entry.id">Crear acción</Link>
                <Link v-if="officer && kind !== 'incident'" :href="'/comite?origin_type=' + kind + '&origin_id=' + entry.id">Elevar al comité</Link>
            </div>
        </div>
        <div v-for="task in entry.actions" :key="task.id" class="grid gap-3 rounded-lg bg-soft p-3 md:grid-cols-[minmax(0,1fr)_10rem]">
            <div class="min-w-0 wrap-anywhere">
                <Link :href="'/acciones?id=' + task.id" class="font-semibold text-brand hover:underline">#{{ task.id }} · {{ task.name }}</Link>
                <p class="text-xs text-muted">{{ task.owner }} · Plazo interno · {{ date(task.due_on) }}</p>
                <p v-if="task.effect" class="mt-2 whitespace-pre-wrap">Efecto evaluado · {{ task.effect }}</p>
                <details v-for="run in task.runs" :key="run.id" class="mt-3 border-t border-line pt-2 text-sm">
                    <summary class="cursor-pointer font-semibold">Prueba de origen #{{ run.id }} · {{ run.name }}</summary>
                    <p class="mt-2">{{ run.control }} · {{ run.service }} · {{ date(run.period_from) }} – {{ date(run.period_until) }}</p>
                    <p class="mt-2 font-medium">Pasos incumplidos el {{ date(run.performed_on) }}</p>
                    <ul class="list-disc pl-5">
                        <li v-for="(step, index) in run.steps" :key="index">{{ step }}</li>
                    </ul>
                    <a v-if="run.version_id" class="mt-2 inline-block font-semibold text-brand underline"
                        :href="'/evidencias/versiones/' + run.version_id">Descargar respaldo de la prueba #{{ run.id }}</a>
                </details>
            </div>
            <TProgress :value="task.progress" :label="'Avance de ' + task.name" />
        </div>
        <article v-for="item in entry.topics" :key="item.id" class="grid gap-1 border-t border-line pt-3">
            <div class="flex flex-wrap items-center gap-2">
                <TStatus :tone="item.status === 'aprobado' ? 'success' : 'danger'">{{ descriptions[item.status] }}</TStatus>
                <strong>{{ item.title }}</strong>
                <span class="text-muted">{{ date(item.resolved_at) }}</span>
                <Link v-if="officer" class="font-semibold text-brand" :href="'/comite#asunto-' + item.id">Ver acuerdo</Link>
            </div>
            <p v-if="item.snapshot?.owner">Cargo propietario al decidir · {{ item.snapshot.owner }}</p>
            <p v-if="item.snapshot">Residual al decidir · {{ item.snapshot.residual?.score ?? 'Sin evaluar' }}
                <span v-if="item.snapshot.residual"> ({{ date(item.snapshot.residual.assessed_on) }})</span>
            </p>
            <Link v-for="task in item.actions" :key="task.id" class="font-semibold text-brand hover:underline" :href="'/acciones?id=' + task.id">
                Acción del acuerdo · {{ task.name }} · {{ task.owner }} · {{ task.progress }} % · {{ date(task.due_on) }}
            </Link>
        </article>
        <p v-if="!entry.actions?.length && !entry.topics?.length" class="text-muted">
            {{ kind === 'action' ? 'Sin decisiones del comité visibles.' : 'Sin acciones ni acuerdos visibles.' }}
        </p>
    </section>
</template>
