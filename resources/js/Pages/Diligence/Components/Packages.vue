<script setup lang="ts">
import { computed, ref } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { Download } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import TStatus from '../../../Design/TStatus.vue'
import TaskForm from '../../Risk/Actions/TaskForm.vue'
import { date } from '../../Risk/models'
import type { PageData, Questionnaire } from '../types'

const props = defineProps<{ page: PageData; record: Questionnaire }>()
defineEmits<{ repeat: [id: number] }>()
const inertia = usePage()
const fields: Record<string,string> = { question: 'Pregunta', answer: 'Respuesta', controls: 'Controles', files: 'Archivos' }
const selection = ref<number | ''>('')
const profileEditor = ref<HTMLDetailsElement>()
const generating = ref<HTMLDetailsElement>()
const checking = ref(false)
const sentAt = ref<Record<number, string>>({})
function checkDownload() {
    if (checking.value) return
    checking.value = true
    router.reload({ only: ['packages'], onFinish: () => { checking.value = false } })
}
function profileSaved() {
    profileEditor.value?.querySelector('form')?.reset()
    generating.value?.querySelector('form')?.reset()
    selection.value = props.page.profiles.find(item => item.id === inertia.flash.created_delivery_profile_id)?.id ?? ''
    if (profileEditor.value) profileEditor.value.open = false
    if (generating.value) generating.value.open = true
    generating.value?.querySelector<HTMLSelectElement>(selection.value ? '[name=sender_id]' : '[name=profile_id]')?.focus()
}
function generated() {
    generating.value?.querySelector('form')?.reset()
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
                <TaskForm class="mt-4" @saved="generated" :action="'/terceros/' + record.id + '/paquetes'" submit="Autorizar y generar ZIP" :disabled="!page.users.length">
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
                    <p v-if="!page.users.length" class="text-muted sm:col-span-2">Se necesita una cuenta con permiso para consultar y actualizar este cuestionario.</p>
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
        <article v-for="p in page.packages" :key="p.id" :id="'entrega-' + p.id" tabindex="-1"
            class="grid scroll-mt-24 gap-3 border-t border-line pt-4 target:ring-2 target:ring-brand">
            <div class="flex flex-wrap items-center gap-3">
                <h3 class="font-bold">Paquete #{{ p.id }} · {{ p.recipient }}</h3>
                <TStatus :tone="p.sent_at ? 'success' : 'warning'">{{ p.sent_at ? 'Envío confirmado · ' + date(p.sent_at) + ' UTC' : 'Envío pendiente' }}</TStatus>
            </div>
            <p>Perfil #{{ p.profile_id }} · Autorizado por {{ p.authorized }} · {{ date(p.created_at) }} UTC</p>
            <p>Responsable de envío · {{ p.sender }} · Versiones {{ p.versions.join(', ') || 'sin adjuntos' }}</p>
            <TButton v-if="p.repeatable" size="sm" variant="secondary" class="justify-self-start" @click="$emit('repeat', p.id)">
                Preparar nueva versión desde el paquete #{{ p.id }}
            </TButton>
            <p v-if="p.stale.length" class="font-medium text-danger">Revisa los respaldos {{ p.stale.join(', ') }} antes de preparar otra entrega.</p>
            <p v-else-if="!p.available" class="font-medium text-warning">Descarga no disponible. Pide al oficial que revise los permisos y la vigencia de los respaldos.</p>
            <template v-else>
                <a :href="'/terceros/paquetes/' + p.id" class="inline-flex items-center gap-2 justify-self-start font-semibold text-brand">
                    <Download :size="16" aria-hidden="true" /> Descargar ZIP
                </a>
                <details name="entrega" v-if="p.sender_id === page.actor && !p.sent_at"
                    @toggle="$event.newState === 'open' && !p.downloaded_at && checkDownload()">
                    <summary class="font-semibold text-brand">Confirmar entrega realizada</summary>
                    <div v-if="!p.downloaded_at" class="mt-3 flex flex-wrap items-center gap-3 rounded-lg bg-soft p-3">
                        <p role="status">{{ checking ? 'Comprobando la descarga…' : 'Descarga el ZIP con tu cuenta antes de registrar el envío.' }}</p>
                        <TButton variant="secondary" size="sm" :loading="checking" @click="checkDownload">Comprobar descarga</TButton>
                    </div>
                    <TaskForm v-else class="mt-3" :action="'/terceros/paquetes/' + p.id + '/confirmar'" submit="Registrar envío">
                        <div class="grid min-w-0 gap-2">
                            <label class="grid gap-1.5 font-medium">Fecha y hora de envío (UTC)
                                <input v-model="sentAt[p.id]" type="datetime-local" class="ds-input min-w-0" name="sent_at" step="1" required
                                    :min="p.downloaded_at.slice(0, 19).replace(' ', 'T')" />
                                <span class="text-xs font-normal text-muted">Desde la descarga del {{ date(p.downloaded_at) }}{{ p.downloaded_at.slice(16, 19) }} UTC.</span>
                            </label>
                            <TButton variant="secondary" size="sm" class="justify-self-start" @click="sentAt[p.id] = new Date().toISOString().slice(0, 19)">Usar hora actual</TButton>
                        </div>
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
