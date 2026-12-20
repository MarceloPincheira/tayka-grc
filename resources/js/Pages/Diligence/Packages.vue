<script setup lang="ts">
import { computed, ref } from 'vue'
import { Download } from 'lucide-vue-next'
import TStatus from '../../Design/TStatus.vue'
import TaskForm from '../Risk/TaskForm.vue'
import { date } from '../Risk/models'
import type { PageData, Questionnaire } from './types'

const props = defineProps<{ page: PageData; record: Questionnaire }>()
const fields: Record<string,string> = { question: 'Pregunta', answer: 'Respuesta', controls: 'Controles', files: 'Archivos' }
const selection = ref<number | ''>('')
const profileEditor = ref<HTMLDetailsElement>()
const generating = ref<HTMLDetailsElement>()
function profileSaved() {
    if (profileEditor.value) profileEditor.value.open = false
    if (generating.value) generating.value.open = true
    generating.value?.querySelector('select')?.focus()
}
function generated() {
    selection.value = ''
    if (generating.value) generating.value.open = false
}
const profile = computed(() => props.page.profiles.find(p => p.id === selection.value))
const files = computed(() => [...new Set(props.page.answers.flatMap(a => a.versions))])
</script>

<template>
    <section id="entregas" class="ds-panel grid grid-cols-1 gap-4">
        <h2 class="ds-title">Paquetes para {{ record.recipient }}</h2>
        <p class="text-muted">El área responsable entrega el archivo por su canal habitual. Generar o descargar el ZIP deja el envío pendiente de confirmación.</p>
        <template v-if="page.officer">
            <details ref="profileEditor" name="entrega" :open="!page.profiles.length">
                <summary class="font-semibold text-brand">Crear perfil del destinatario</summary>
                <TaskForm class="mt-4" :action="'/terceros/' + record.id + '/perfiles'" submit="Guardar perfil" @saved="profileSaved">
                    <label class="grid gap-1.5 font-medium sm:col-span-2">Nombre del perfil
                        <input class="ds-input" name="name" required maxlength="255" />
                    </label>
                    <fieldset class="flex flex-wrap gap-4 sm:col-span-2">
                        <legend class="mb-2 font-medium">Campos autorizados en el ZIP · Elige al menos uno</legend>
                        <label v-for="(label,key) in fields" :key="key" class="flex items-center gap-2">
                            <input type="checkbox" class="size-4 accent-brand" name="fields[]" :value="key" />{{ label }}
                        </label>
                    </fieldset>
                    <fieldset class="grid max-h-56 min-w-0 content-start gap-2 overflow-auto">
                        <legend class="mb-2 font-medium">Excluir requisitos</legend>
                        <label v-for="item in page.answers" :key="item.id" class="flex items-start gap-2">
                            <input type="checkbox" class="mt-0.5 size-4 shrink-0 accent-brand" name="exclude_codes[]" :value="item.code" />
                            {{ item.code }} · {{ item.question }}
                        </label>
                    </fieldset>
                    <fieldset v-if="files.length" class="grid max-h-56 min-w-0 content-start gap-2 overflow-auto">
                        <legend class="mb-2 font-medium">Excluir archivos</legend>
                        <label v-for="id in files" :key="id" class="flex items-start gap-2">
                            <input type="checkbox" class="mt-0.5 size-4 shrink-0 accent-brand" name="exclude_versions[]" :value="id" />
                            #{{ id }} · {{ page.versions.find(v => v.id === id)?.name || 'Versión anterior' }}
                        </label>
                    </fieldset>
                    <label class="grid gap-1.5 font-medium sm:col-span-2">Términos que se deben ocultar en las copias
                        <textarea class="ds-input h-auto py-2" name="redactions" maxlength="3000" rows="3" />
                        <span class="text-xs font-normal text-muted">Escribe un término por línea. Se ocultan las coincidencias en el índice y los adjuntos de texto UTF-8. Excluye PDF, imágenes y archivos de Office si necesitas ocultar datos en ellos. El tamaño total de adjuntos admite hasta 25 MiB.</span>
                    </label>
                </TaskForm>
            </details>
            <details v-if="page.profiles.length" ref="generating" name="entrega" :open="!page.packages.length">
                <summary class="font-semibold text-brand">Preparar paquete ZIP</summary>
                <TaskForm class="mt-4" @saved="generated" :action="'/terceros/' + record.id + '/paquetes'" submit="Autorizar y generar ZIP">
                    <label class="grid gap-1.5 font-medium">Perfil del destinatario
                        <select v-model="selection" class="ds-input min-w-0" name="profile_id" required>
                            <option value="">Selecciona un perfil</option>
                            <option v-for="p in page.profiles" :key="p.id" :value="p.id">{{ p.name }} · #{{ p.id }}</option>
                        </select>
                    </label>
                    <label class="grid gap-1.5 font-medium">Persona encargada del envío
                        <select class="ds-input min-w-0" name="sender_id" required>
                            <option value="">Selecciona una cuenta autorizada</option>
                            <option v-for="u in page.users" :key="u.id" :value="u.id">{{ u.name }} · #{{ u.id }}</option>
                        </select>
                    </label>
                    <div v-if="profile" class="grid gap-2 rounded-lg bg-soft p-3 sm:col-span-2">
                        <p>Campos · {{ profile.fields.map(key => fields[key]).join(', ') }}</p>
                        <p>Requisitos excluidos · {{ profile.exclude_codes.join(', ') || 'Ninguno' }}</p>
                        <p>Archivos excluidos · {{ profile.exclude_versions.join(', ') || 'Ninguno' }}</p>
                        <p>Términos ocultos · {{ profile.redactions.join(', ') || 'Ninguno' }}</p>
                    </div>
                </TaskForm>
            </details>
        </template>
        <p v-if="!page.packages.length" class="rounded-xl bg-soft p-4 text-muted">Aún no hay paquetes disponibles para este cuestionario.</p>
        <article v-for="p in page.packages" :key="p.id" class="grid gap-3 border-t border-line pt-4">
            <div class="flex flex-wrap items-center gap-3">
                <h3 class="font-bold">Paquete #{{ p.id }} · {{ p.recipient }}</h3>
                <TStatus :tone="p.sent_at ? 'success' : 'warning'">{{ p.sent_at ? 'Envío confirmado · ' + date(p.sent_at) : 'Envío pendiente' }}</TStatus>
            </div>
            <p>Perfil #{{ p.profile_id }} · Autorizado por {{ p.authorized }} · {{ date(p.created_at) }} UTC</p>
            <p>Responsable de envío · {{ p.sender }} · Versiones {{ p.versions.join(', ') || 'sin adjuntos' }}</p>
            <p v-if="p.repeatable" class="text-muted">Para repetir esta entrega, selecciona el paquete #{{ p.id }} en <a href="#crear-cuestionario" class="font-semibold text-brand underline">Preparar nueva versión</a>.</p>
            <p v-if="p.stale.length" class="font-medium text-danger">Revisa los respaldos {{ p.stale.join(', ') }} antes de preparar otra entrega.</p>
            <p v-else-if="!p.available" class="font-medium text-warning">Descarga no disponible. Pide al oficial que revise los permisos y la vigencia de los respaldos.</p>
            <template v-else>
                <a :href="'/terceros/paquetes/' + p.id" class="inline-flex items-center gap-2 justify-self-start font-semibold text-brand">
                    <Download :size="16" aria-hidden="true" /> Descargar ZIP
                </a>
                <details name="entrega" v-if="p.sender_id === page.actor && !p.sent_at">
                    <summary class="font-semibold text-brand">Confirmar entrega realizada</summary>
                    <TaskForm class="mt-3" :action="'/terceros/paquetes/' + p.id + '/confirmar'" submit="Registrar envío">
                        <label class="grid gap-1.5 font-medium">Fecha y hora de envío (UTC)
                            <input type="datetime-local" class="ds-input min-w-0" name="sent_at" step="1" required
                                :min="p.downloaded_at?.slice(0, 19).replace(' ', 'T')" />
                            <span class="text-xs font-normal text-muted">La fecha debe ser igual o posterior a la descarga de la persona encargada.</span>
                        </label>
                        <label class="flex items-center gap-2 font-medium">
                            <input type="checkbox" name="confirmed" required class="size-4 shrink-0 accent-brand" />
                            Ya descargué y entregué este paquete a {{ p.recipient }}.
                        </label>
                    </TaskForm>
                </details>
            </template>
        </article>
    </section>
</template>
