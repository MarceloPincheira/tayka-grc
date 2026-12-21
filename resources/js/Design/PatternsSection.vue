<script setup lang="ts">
import { computed, nextTick, ref } from 'vue'
import {
    CalendarDays, Check, ChevronRight, FileSpreadsheet, FileText,
    MessageSquareText, RotateCcw, UserRound, X,
} from 'lucide-vue-next'
import TButton from './TButton.vue'
import TCode from './TCode.vue'
import TProgress from './TProgress.vue'
import TStatus from './TStatus.vue'

type Outcome = 'Aprobada' | 'Observada'
type Evidence = {
    title: string
    format: 'XLSX' | 'PDF'
    observation: string
    update: string
    decision?: { outcome: Outcome; reason: string }
}

// Esta solicitud ficticia solo vive mientras está abierta la sección del catálogo.
const previouslyApproved = 8
const corrections = ref<Evidence[]>([
    {
        title: 'Matriz de permisos',
        format: 'XLSX',
        observation: 'Faltan las cuentas de servicio y sus responsables.',
        update: 'La hoja «Servicios» incluye las 12 cuentas activas y el responsable de cada una.',
    },
    {
        title: 'Acta de revisión de accesos',
        format: 'PDF',
        observation: 'Falta la firma de la jefatura de Operaciones.',
        update: 'La última página incluye la firma de la jefatura y la fecha de conformidad.',
    },
])
const total = previouslyApproved + corrections.value.length
const approved = computed(() => previouslyApproved + corrections.value.filter(
    item => item.decision?.outcome === 'Aprobada',
).length)
const verified = computed(() => approved.value === total)
const dialog = ref<HTMLDialogElement>()
const textarea = ref<HTMLTextAreaElement>()
const selected = ref<Evidence>()
const reason = ref('')
const invalid = ref(false)
const notice = ref('')
const example = `<TProgress :value="100 * approved / total" label="Evidencias aprobadas" />
<dl>
    <dt>Implementación</dt>
    <dd><TStatus tone="success">100 %</TStatus></dd>
    <dt>Verificación</dt>
    <dd>
        <TStatus :tone="verified ? 'success' : 'warning'">
            {{ verified ? 'Verificada' : 'Pendiente' }}
        </TStatus>
    </dd>
</dl>`

async function openDetail(item: Evidence, event: MouseEvent) {
    // El diálogo nativo devuelve el foco al elemento activo al cerrarse.
    if (event.currentTarget instanceof HTMLElement) event.currentTarget.focus()
    selected.value = item
    reason.value = ''
    invalid.value = false
    await nextTick()
    dialog.value?.showModal()
}

function decide(outcome: Outcome) {
    const item = selected.value
    if (!item || item.decision) return
    if (!reason.value.trim()) {
        invalid.value = true
        textarea.value?.focus()
        return
    }
    item.decision = { outcome, reason: reason.value.trim() }
    notice.value = `${item.title}. ${outcome}. ${approved.value} de ${total} evidencias aprobadas.`
    dialog.value?.close()
}

function reset() {
    for (const item of corrections.value) item.decision = undefined
    notice.value = 'Ejemplo restablecido.'
}
</script>

<template>
    <section class="ds-panel @container text-ink" aria-labelledby="request-title">
        <p class="text-xs font-semibold tracking-wide text-brand uppercase">Solicitud de evidencias · EV-024</p>
        <h2 id="request-title" class="ds-title mt-2">Revisión trimestral de accesos</h2>
        <div class="mt-2 flex flex-wrap gap-x-5 gap-y-2 text-[13px] text-slate-600">
            <span class="inline-flex items-center gap-1.5"><UserRound :size="15" aria-hidden="true" />Ana Soto · México</span>
            <span class="inline-flex items-center gap-1.5"><CalendarDays :size="15" aria-hidden="true" />Vence el 15 ene 2027</span>
        </div>

        <div class="my-6 grid items-center gap-4 border-y border-slate-200 py-5 @2xl:grid-cols-2 @2xl:gap-8">
            <div>
                <p class="mb-2 text-sm font-semibold">{{ approved }} de {{ total }} evidencias aprobadas</p>
                <TProgress :value="100 * approved / total" label="Evidencias aprobadas" />
            </div>
            <dl class="grid grid-cols-[auto_1fr] items-center gap-x-3 gap-y-2 text-[13px] @2xl:border-l @2xl:border-slate-200 @2xl:pl-8">
                <dt>Implementación</dt>
                <dd><TStatus tone="success">100 %</TStatus></dd>
                <dt>Verificación</dt>
                <dd><TStatus :tone="verified ? 'success' : 'warning'">{{ verified ? 'Verificada' : 'Pendiente' }}</TStatus></dd>
            </dl>
        </div>

        <h3 class="text-base font-bold">Correcciones recibidas</h3>
        <p class="mt-1 text-[13px] leading-5 text-slate-600">
            Las {{ previouslyApproved }} evidencias aprobadas en la primera revisión conservan su estado.
        </p>
        <ul class="mt-2 divide-y divide-slate-200">
            <li v-for="item in corrections" :key="item.title" class="grid items-center gap-3 py-4 @2xl:grid-cols-[1fr_auto]">
                <div class="flex min-w-0 items-start gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-lg"
                          :class="item.format === 'XLSX' ? 'bg-teal-50 text-teal-700' : 'bg-rose-50 text-rose-700'">
                        <component :is="item.format === 'XLSX' ? FileSpreadsheet : FileText" :size="20" aria-hidden="true" />
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-baseline gap-x-2">
                            <h4 class="font-semibold">{{ item.title }}</h4>
                            <span class="text-xs text-slate-600">{{ item.format }} · v2</span>
                        </div>
                        <p class="mt-1 line-clamp-2 text-[13px] leading-5 wrap-anywhere text-slate-600">
                            <strong class="font-medium">{{ item.decision ? 'Justificación' : 'Observación previa' }} · </strong>
                            {{ item.decision?.reason ?? item.observation }}
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <TStatus :tone="!item.decision ? 'info' : item.decision.outcome === 'Aprobada' ? 'success' : 'warning'">
                        {{ item.decision?.outcome ?? 'En revisión' }}
                    </TStatus>
                    <TButton variant="secondary" size="sm" :aria-label="'Ver detalle de ' + item.title"
                             aria-haspopup="dialog" @click="openDetail(item, $event)">
                        Ver detalle <ChevronRight aria-hidden="true" />
                    </TButton>
                </div>
            </li>
        </ul>
        <div class="mt-1 flex flex-wrap items-center justify-between gap-2 rounded-lg bg-slate-50 px-4 py-3">
            <p class="text-xs leading-5 text-slate-600">Datos ilustrativos. Las decisiones solo se muestran en este ejemplo.</p>
            <TButton variant="ghost" size="sm" @click="reset">
                <template #icon><RotateCcw /></template>Restablecer ejemplo
            </TButton>
        </div>
        <p role="status" class="sr-only">{{ notice }}</p>
        <TCode :code="example" />

        <dialog ref="dialog" aria-labelledby="evidence-title" @close="!dialog?.open && (selected = undefined)"
                class="ds-dialog m-auto max-h-[90dvh] w-[min(32rem,100%_-_2rem)] rounded-2xl bg-white text-ink shadow-xl backdrop:bg-inverse/45">
            <template v-if="selected">
                <div class="ds-dialog-header">
                    <div>
                        <p class="text-xs font-medium text-slate-600">{{ selected.format }} · Versión 2 · Ana Soto</p>
                        <h3 id="evidence-title" class="mt-1 text-lg font-bold">{{ selected.title }}</h3>
                    </div>
                    <TButton variant="ghost" aria-label="Cerrar detalle" @click="dialog?.close()">
                        <X aria-hidden="true" />
                    </TButton>
                </div>
                <div class="ds-dialog-body">
                    <div class="mb-5 rounded-lg bg-slate-50 p-4 text-[13px] leading-5">
                        <h4 class="font-semibold">Observación de la versión 1</h4>
                        <p class="mt-1 text-slate-600">{{ selected.observation }}</p>
                        <h4 class="mt-3 font-semibold">Corrección presentada</h4>
                        <p class="mt-1 text-slate-600">{{ selected.update }}</p>
                    </div>
                    <template v-if="selected.decision">
                        <TStatus :tone="selected.decision.outcome === 'Aprobada' ? 'success' : 'warning'">
                            {{ selected.decision.outcome }}
                        </TStatus>
                        <p class="mt-3 whitespace-pre-wrap wrap-anywhere">{{ selected.decision.reason }}</p>
                    </template>
                    <template v-else>
                        <label for="decision-reason" class="block font-medium">Justificación de la decisión</label>
                        <textarea id="decision-reason" ref="textarea" v-model="reason" rows="3" required
                                  :aria-invalid="invalid" :aria-describedby="invalid ? 'reason-error' : undefined"
                                  class="mt-2 block w-full rounded-lg border border-slate-300 px-3 py-2 text-base focus:border-teal-700 aria-invalid:border-red-700 sm:text-sm"
                                  @input="invalid = false" />
                        <p v-if="invalid" id="reason-error" role="alert" class="mt-2 text-[13px] text-red-700">
                            Escribe una justificación para continuar.
                        </p>
                        <div class="mt-5 flex flex-wrap justify-end gap-2">
                            <TButton variant="secondary" @click="decide('Observada')">
                                <template #icon><MessageSquareText /></template>Observar
                            </TButton>
                            <TButton @click="decide('Aprobada')">
                                <template #icon><Check /></template>Aprobar
                            </TButton>
                        </div>
                    </template>
                </div>
            </template>
        </dialog>
    </section>
</template>
