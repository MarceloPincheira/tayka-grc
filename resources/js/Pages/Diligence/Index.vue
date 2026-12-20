<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import { ArrowLeft, Plus, Search } from 'lucide-vue-next'
import TField from '../../Design/TField.vue'
import TButton from '../../Design/TButton.vue'
import TStatus from '../../Design/TStatus.vue'
import TProgress from '../../Design/TProgress.vue'
import TaskForm from '../Risk/TaskForm.vue'
import { date } from '../Risk/models'
import { directions, type PageData } from './types'
import ResponseEditor from './ResponseEditor.vue'
import Packages from './Packages.vue'

const props = defineProps<PageData>()
const active = computed(() => props.records.find(row => row.id === Number(props.selected)))
const creating = ref(false)
const filter = ref('')
const direction = ref('')
const search = ref('')
const filtered = computed(() => props.records.filter(r => (!direction.value || r.direction === direction.value)
    && [r.title, r.recipient, r.company, r.scope].join(' ').toLowerCase().includes(search.value.toLowerCase().trim())))
const answered = computed(() => props.answers?.filter(a => a.answered_at).length ?? 0)
const canRepeat = computed(() => props.companies.some(c => c.id === active.value?.company_id))
</script>
<template>
    <Head :title="active?.title ?? 'Debida diligencia'" />
    <div class="grid min-w-0 gap-5 [overflow-wrap:anywhere]">
        <Link v-if="active" href="/terceros" class="inline-flex items-center gap-2 font-semibold text-brand">
            <ArrowLeft :size="16" aria-hidden="true" /> Debida diligencia
        </Link>
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p v-if="active" class="mb-1 font-semibold text-brand">{{ active.company }} · {{ active.recipient }} · #{{ active.id }}</p>
                <h1 class="text-[32px] leading-10 font-extrabold">{{ active?.title ?? 'Debida diligencia' }}</h1>
                <p v-if="active" class="ds-description">{{ directions[active.direction] }} · {{ active.scope }} · {{ date(active.period_from) }} – {{ date(active.period_until) }}</p>
                <p v-else class="ds-description">Cuestionarios recibidos, solicitudes a terceros y entregas autorizadas.</p>
            </div>
            <TButton v-if="!creating && (active ? canRepeat : companies.length)" @click="creating = true">
                <template #icon><Plus /></template>{{ active ? 'Preparar nueva versión' : 'Crear cuestionario' }}
            </TButton>
        </header>
        <section v-if="creating" class="ds-panel grid gap-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="ds-title">{{ active ? 'Nueva versión desde el cuestionario #' + active.id : 'Nuevo cuestionario' }}</h2>
                <TButton size="sm" variant="ghost" @click="creating = false">Cancelar</TButton>
            </div>
            <TaskForm action="/terceros" submit="Crear borrador" @saved="creating = false">
                <input v-if="active" type="hidden" name="previous_id" :value="active.id" />
                <label class="grid gap-1.5 font-medium">Título<input class="ds-input" name="title" maxlength="255" required :value="active?.title" /></label>
                <label class="grid gap-1.5 font-medium">Empresa
                    <select class="ds-input min-w-0" name="company_id" required>
                        <option v-for="c in companies.filter(c => !active || c.id === active.company_id)" :value="c.id" :key="c.id">{{ c.name }}</option>
                    </select>
                </label>
                <label class="grid gap-1.5 font-medium">Dirección
                    <select class="ds-input" name="direction" required>
                        <template v-for="(label,key) in directions" :key="key">
                            <option v-if="!active || active.direction === key" :value="key">{{ label }}</option>
                        </template>
                    </select>
                </label>
                <label class="grid gap-1.5 font-medium">Tercero<input class="ds-input" name="recipient" maxlength="255" :value="active?.recipient" :readonly="!!active" required /></label>
                <label class="grid gap-1.5 font-medium sm:col-span-2">Alcance<input class="ds-input" name="scope" maxlength="255" :value="active?.scope" required /></label>
                <label class="grid gap-1.5 font-medium">Inicio del período<input class="ds-input min-w-0" name="period_from" type="date" :value="active?.period_from" required /></label>
                <label class="grid gap-1.5 font-medium">Fin del período<input class="ds-input min-w-0" name="period_until" type="date" :value="active?.period_until" required /></label>
                <label class="grid gap-1.5 font-medium sm:col-span-2">Preguntas · Una por línea
                    <textarea name="questions" class="ds-input h-auto py-2" rows="6" :required="!active" maxlength="100000" placeholder="A01 | ¿Qué controles de acceso se aplican?" />
                    <span class="text-xs font-normal text-muted">Usa el mismo código en las versiones siguientes. {{ active ? 'Deja el campo vacío para copiar todas las preguntas y recuperar sus respuestas como borradores.' : 'Separa el código y la pregunta con una barra vertical.' }}</span>
                </label>
            </TaskForm>
        </section>
        <section v-if="!active" class="ds-panel grid gap-4">
            <div class="flex flex-wrap items-end gap-4">
                <TField class="grow" label="Buscar" v-model="search" placeholder="Título, empresa, tercero o alcance"><template #icon><Search /></template></TField>
                <label class="grid gap-1.5 font-medium">Dirección
                    <select class="ds-input" v-model="direction"><option value="">Todas</option>
                        <option v-for="(label,key) in directions" :key="key" :value="key">{{ label }}</option>
                    </select>
                </label>
            </div>
            <p role="status" class="text-muted">{{ filtered.length }} cuestionarios visibles</p>
            <Link v-for="item in filtered" :key="item.id" :href="'/terceros?id=' + item.id" class="flex flex-wrap items-center justify-between gap-3 border-t border-line py-3 hover:bg-soft">
                <div>
                    <p class="text-xs font-medium text-muted">#{{ item.id }} · {{ directions[item.direction] }} · {{ item.company }}</p>
                    <h2 class="mt-1 font-bold text-brand">{{ item.title }} · {{ item.recipient }}</h2>
                    <p class="text-muted">{{ item.scope }} · {{ date(item.period_from) }} – {{ date(item.period_until) }}</p>
                </div>
                <TStatus :tone="item.reviewed_at ? 'success' : 'info'">{{ item.reviewed_at ? 'Revisado' : 'En preparación' }}</TStatus>
            </Link>
        </section>
        <template v-else>
            <section class="ds-panel grid gap-3">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <h2 class="ds-title">Respuestas confirmadas · {{ answered }} de {{ answers.length }}</h2>
                    <TProgress class="w-52" label="Preguntas respondidas" :value="100 * answered / answers.length" />
                </div>
                <Link v-if="active.previous_id && records.some(r => r.id === active?.previous_id)" :href="'/terceros?id=' + active.previous_id" class="font-semibold text-brand">
                    Ver versión anterior #{{ active.previous_id }}
                </Link>
                <div v-for="alert in alerts" :key="alert.package_id + '-' + alert.version_id" class="rounded-lg bg-warning-soft p-3 text-warning">
                    Cambió el respaldo #{{ alert.version_id }} que recibió {{ alert.recipient }} el {{ date(alert.sent_at) }}.
                    <Link :href="'/terceros?id=' + alert.questionnaire_id" class="font-semibold underline">Ver entrega #{{ alert.package_id }}</Link>
                </div>
                <div class="flex flex-wrap items-center gap-4">
                    <select class="ds-input" aria-label="Filtrar preguntas" v-model="filter">
                        <option value="">Todas las preguntas</option><option value="igual">Iguales</option>
                        <option value="nueva">Nuevas</option><option value="modificada">Modificadas</option>
                    </select>
                    <a href="#revision" class="font-semibold text-brand">Revisión del conjunto</a>
                    <a v-if="active.reviewed_at" href="#entregas" class="font-semibold text-brand">Paquetes y entregas</a>
                </div>
            </section>
            <ResponseEditor v-for="a in answers.filter(a => !filter || a.comparison === filter)" :key="a.id" :item="a" :page="props" :record="active" />
            <section id="revision" class="ds-panel grid gap-4">
                <h2 class="ds-title">Revisión del conjunto</h2>
                <div v-for="(group,i) in discrepancies" :key="i" class="rounded-lg bg-warning-soft p-4 text-warning">
                    <h3 class="font-bold">Diferencias en {{ group[0].metric }}</h3>
                    <p v-for="metric in group" :key="metric.id">Cuestionario #{{ metric.questionnaire_id }} · {{ metric.code }} · {{ metric.value }}</p>
                </div>
                <template v-if="active.reviewed_at">
                    <TStatus class="justify-self-start" tone="success">Revisado el {{ date(active.reviewed_at) }} UTC</TStatus>
                    <p v-if="clarification" class="whitespace-pre-wrap">{{ clarification }}</p>
                </template>
                <TaskForm v-else-if="officer && answered === answers.length" :action="'/terceros/' + active.id + '/revisar'" submit="Confirmar revisión y bloquear respuestas">
                    <label class="grid gap-1.5 font-medium sm:col-span-2">Aclaración del oficial
                        <textarea name="clarification" rows="3" class="ds-input h-auto py-2" :required="!!discrepancies.length" maxlength="5000" />
                    </label>
                </TaskForm>
                <p v-else class="text-muted">El oficial podrá revisar el conjunto cuando se hayan confirmado todas las respuestas.</p>
            </section>
            <Packages v-if="active.reviewed_at" :page="props" :record="active" />
        </template>
    </div>
</template>
