<script setup lang="ts">
import { computed } from 'vue'
import { Link } from '@inertiajs/vue3'
import TButton from '../../Design/TButton.vue'
import TStatus from '../../Design/TStatus.vue'
import Register from './shared/Register.vue'
import Command from './shared/Command.vue'
import Input from './shared/Input.vue'
import { shortDate, type Item, type RegisterProps, type Summary } from './shared/types'
import { assessment } from './shared/rules'
import type { Counts } from './shared/training'
import Totals from './shared/Counts.vue'

type Entry = {
    id: number
    participant: string
    passed_at: string | null
    attended_at: string | null
    read_at: string | null
    own: boolean
    overdue: boolean
    attempts: { id: number; score: number; passed: boolean; created_at: string; material_version: number }[]
}
type Campaign = Summary & {
    objective: string
    starts_on: string
    due_on: string
    attendance_required: boolean
    minimum_score: number | null
    materials: { version: number; created_at: string; material: string }[]
    assignments: Entry[]
    counts?: Counts
}
const props = defineProps<
    RegisterProps<Campaign> & {
        areas: Item[]
        totals?: Counts
        byCompany?: (Item & Counts)[]
        byCampaign?: Record<number, Counts>
    }
>()
const path = computed(() => '/capacitacion/' + props.detail?.id)
const assignment = (entry: Entry) => path.value + '/asignaciones/' + entry.id
</script>

<template>
    <Register
        :book="props"
        title="Capacitación"
        path="/capacitacion"
        description="Organiza el plan anual y comprueba asistencia, aprendizaje y acreditaciones."
        create="Crear campaña"
        save="Publicar campaña"
    >
        <template #form>
            <Input label="Objetivo" name="objective" type="textarea" />
            <Input label="Inicio" name="starts_on" type="date" />
            <Input label="Fecha límite" name="due_on" type="date" />
            <Input label="Material de capacitación" name="material" type="textarea" class="col-span-full" />
            <label class="grid content-start gap-2 text-sm font-medium">
                Asistencia
                <select class="ds-input" name="attendance_required">
                    <option value="1">Obligatoria</option>
                    <option value="0">Opcional</option>
                </select>
            </label>
            <Input
                label="Puntaje mínimo"
                type="number"
                name="minimum_score"
                :min="0"
                :max="100"
                optional
                hint="De 0 a 100. Sin puntaje se exige solamente asistencia."
            />
            <p class="col-span-full text-sm text-muted">
                Si dejas ambas listas vacías, se convocará a toda la empresa. Cada persona recibirá una sola asignación
                aunque coincida en las dos listas.
            </p>
            <Input label="Áreas" name="areas" type="many" :values="areas" />
            <Input label="Cargos" name="positions" type="many" :values="positions" />
        </template>
        <template #summary>
            <section class="ds-panel grid min-w-0 gap-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="ds-title">Plan anual</h2>
                    <form method="get" action="/capacitacion" class="flex flex-wrap items-end gap-2">
                        <Input label="Año de inicio" type="number" name="year" :min="1900" :max="9999" :initial="year" />
                        <TButton type="submit" variant="secondary">Filtrar</TButton>
                        <Link v-if="year" href="/capacitacion" class="py-2 font-medium text-brand">Todos los años</Link>
                    </form>
                </div>
                <template v-if="totals">
                    <p class="text-sm text-muted">Totales de las campañas que puedes consultar en el grupo</p>
                    <Totals :counts="totals" />
                    <details v-for="company in byCompany" :key="company.id">
                        <summary class="cursor-pointer py-2 font-semibold">{{ company.name }}</summary>
                        <Totals :counts="company" />
                    </details>
                </template>
                <p v-else class="text-sm text-muted">
                    Consulta tus asignaciones y confirma la lectura del material de cada campaña.
                </p>
            </section>
        </template>
        <template #row="{ row }">
            <span v-if="byCampaign?.[row.id]" class="text-sm">
                {{ byCampaign[row.id].passed }} de {{ byCampaign[row.id].invited }} aprobados
            </span>
        </template>
        <template v-if="detail">
            <section class="ds-panel grid gap-4">
                <h2 class="ds-title">{{ shortDate(detail.starts_on) }} a {{ shortDate(detail.due_on) }}</h2>
                <p>{{ detail.objective }}</p>
                <p class="text-sm text-muted">
                    Asistencia {{ detail.attendance_required ? 'obligatoria' : 'opcional' }} ·
                    {{
                        detail.minimum_score === null
                            ? 'Sin evaluación'
                            : 'Puntaje mínimo de ' + detail.minimum_score + ' sobre 100'
                    }}
                </p>
                <Totals v-if="detail.counts" :counts="detail.counts" />
                <details
                    v-for="material in detail.materials"
                    :key="material.version"
                    :open="material.version === detail.version"
                >
                    <summary class="cursor-pointer font-semibold">
                        Material · Versión {{ material.version }} · {{ shortDate(material.created_at) }}
                    </summary>
                    <p class="mt-3 whitespace-pre-line rounded-lg bg-soft p-4">{{ material.material }}</p>
                </details>
                <details v-if="manage">
                    <summary class="cursor-pointer font-semibold text-brand">Actualizar material</summary>
                    <Command :target="path + '/material'" :version="detail.version" submit="Publicar nueva versión">
                        <Input
                            label="Material"
                            name="material"
                            type="textarea"
                            :initial="detail.materials[0].material"
                            class="col-span-full"
                        />
                    </Command>
                </details>
            </section>
            <section class="ds-panel grid gap-3">
                <h2 class="ds-title">Seguimiento individual</h2>
                <details
                    v-for="entry in detail.assignments"
                    :key="entry.id"
                    :open="entry.own"
                    class="min-w-0 border-t border-line py-3"
                >
                    <summary class="cursor-pointer font-semibold">
                        {{ entry.participant }}
                        <TStatus :tone="entry.passed_at ? 'success' : entry.overdue ? 'danger' : 'warning'">
                            {{ assessment(entry) }}
                        </TStatus>
                    </summary>
                    <div class="mt-3 grid gap-2 text-sm">
                        <p>
                            {{
                                entry.read_at
                                    ? 'Lectura confirmada el ' + shortDate(entry.read_at)
                                    : 'Sin confirmación de lectura'
                            }}
                        </p>
                        <Command
                            v-if="entry.own && !entry.read_at"
                            :target="assignment(entry) + '/lectura'"
                            :version="detail.version"
                            submit="Confirmar lectura"
                        />
                        <a v-if="entry.attended_at" :href="assignment(entry) + '/asistencia'" class="font-medium text-brand">
                            Descargar evidencia de asistencia · {{ shortDate(entry.attended_at) }}
                        </a>
                        <p v-else>Asistencia sin registrar</p>
                        <a
                            v-for="attempt in entry.attempts"
                            :key="attempt.id"
                            :href="assignment(entry) + '/intentos/' + attempt.id"
                            class="font-medium text-brand"
                        >
                            {{ shortDate(attempt.created_at) }} · Material {{ attempt.material_version }} ·
                            {{ attempt.score }}/100 · {{ attempt.passed ? 'Aprobado' : 'Insuficiente' }} · Descargar respaldo
                        </a>
                        <a v-if="entry.passed_at" :href="assignment(entry) + '/certificado'" class="font-bold text-brand">
                            Descargar certificado · {{ shortDate(entry.passed_at) }}
                        </a>
                        <template v-if="manage">
                            <Command
                                v-if="!entry.attended_at"
                                :target="assignment(entry) + '/asistencia'"
                                submit="Registrar asistencia"
                            >
                                <Input label="Evidencia de asistencia" type="file" name="evidence" />
                            </Command>
                            <Command
                                v-if="detail.minimum_score !== null"
                                :target="assignment(entry) + '/intentos'"
                                :version="detail.version"
                                submit="Registrar intento"
                            >
                                <Input label="Puntaje obtenido" name="score" type="number" :min="0" :max="100" />
                                <Input label="Evidencia de evaluación" type="file" name="evidence" />
                            </Command>
                        </template>
                    </div>
                </details>
            </section>
        </template>
    </Register>
</template>
