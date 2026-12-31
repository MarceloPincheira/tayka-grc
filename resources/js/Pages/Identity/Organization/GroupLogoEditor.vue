<script setup lang="ts">
import { computed, onBeforeUnmount, ref, useId } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { Image, Trash2 } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import IdentityDialog from '../Shared/IdentityDialog.vue'
import { logoAlignments, logoDraft, logoFileError, logoPreviewSize, type GroupLogo } from './groupLogo'

const props = defineProps<{ saved: GroupLogo }>()
const emit = defineEmits<{ close: [] }>()
const id = useId()
const endpoint = '/organizacion/grupo/logo'
const form = useForm(logoDraft(props.saved)).dontRemember('logo')
const removal = useForm({ revision: props.saved.revision })
const confirming = ref(false)
const preview = ref('')
const source = computed(() => preview.value || props.saved.url)
const natural = ref({ width: 0, height: 0 })
const size = computed(() => logoPreviewSize(form.width, natural.value.width, natural.value.height))
const positions = { left: 'justify-start', center: 'justify-center', right: 'justify-end' }
const busy = computed(() => form.processing || removal.processing)

function releasePreview() {
    if (preview.value) URL.revokeObjectURL(preview.value)
    preview.value = ''
}
onBeforeUnmount(releasePreview)

function choose(event: Event) {
    const file = (event.target as HTMLInputElement).files?.[0]
    if (busy.value) return
    releasePreview()
    form.clearErrors('logo')
    form.logo = null
    if (!file) return
    const error = logoFileError(file)
    if (error) {
        form.setError('logo', error)
        return
    }
    natural.value = { width: 0, height: 0 }
    form.logo = file
    preview.value = URL.createObjectURL(file)
}

function measure(event: Event) {
    const { naturalWidth, naturalHeight } = event.target as HTMLImageElement
    natural.value = { width: naturalWidth, height: naturalHeight }
    if (naturalWidth > 4096 || naturalHeight > 4096) form.setError('logo', 'Elige una imagen de hasta 4096 píxeles por lado.')
}

function save() {
    form.transform(({ logo, ...settings }) => logo ? { ...settings, logo } : settings)
        .post(endpoint, { forceFormData: true, preserveScroll: true, onSuccess: () => emit('close') })
}

function remove() {
    removal.delete(endpoint, { preserveScroll: true, onSuccess: () => emit('close') })
}
</script>

<template>
    <IdentityDialog title="Logo de la organización" submit="Guardar logo" :busy :errors="form.errors"
        :disabled="!size || !!form.errors.logo || !!form.errors.revision" @close="emit('close')" @save="save">
        <p class="text-sm text-muted">El logo aparecerá al inicio de las copias de Word y Markdown de todas las empresas. Los originales se conservan.</p>
        <div class="grid min-w-0 gap-1.5">
            <label :for="id" class="ds-label">Archivo del logo</label>
            <input :id type="file" accept="image/png,image/jpeg" :required="!saved.url" :disabled="busy"
                :aria-describedby="id + '-formats'" :aria-invalid="!!form.errors.logo" @change="choose"
                class="w-full min-w-0 truncate rounded-lg border border-slate-300 text-sm file:me-3 file:min-h-11 file:cursor-pointer file:bg-soft file:px-3 file:font-semibold file:text-brand hover:file:bg-selected focus-visible:outline-2 focus-visible:outline-brand" />
            <p :id="id + '-formats'" class="text-xs leading-5 text-muted">
                PNG o JPEG de hasta 2 MiB y 4096 píxeles por lado.
                <span v-if="saved.url">Para conservar la imagen actual, deja el campo vacío.</span>
            </p>
        </div>
        <div class="grid gap-4 sm:grid-cols-[1fr_12rem]">
            <fieldset class="min-w-0" :disabled="busy">
                <legend class="ds-label mb-1.5">Posición</legend>
                <div class="flex flex-wrap gap-1.5">
                    <label v-for="(label, value) in logoAlignments" :key="value"
                        class="flex min-h-11 flex-auto cursor-pointer items-center justify-center gap-1.5 rounded-lg border px-2 text-sm font-medium"
                        :class="form.alignment === value ? 'border-brand bg-selected text-brand' : 'border-slate-300 hover:bg-soft'">
                        <input v-model="form.alignment" type="radio" name="alignment" :value="value" class="size-4 accent-brand" />
                        {{ label }}
                    </label>
                </div>
            </fieldset>
            <div class="grid content-start gap-1.5">
                <label :for="id + '-width'" class="ds-label">Ancho de referencia (px)</label>
                <input :id="id + '-width'" v-model.number="form.width" class="ds-input w-full" type="number"
                    required min="40" max="320" step="1" :disabled="busy" :aria-describedby="id + '-limits'" />
            </div>
        </div>
        <p :id="id + '-limits'" class="text-xs leading-5 text-muted">Elige un ancho de 40 a 320 px. Si la altura supera los 320 px, el logo se reduce de forma proporcional.</p>
        <figure class="grid gap-1.5">
            <figcaption class="flex flex-wrap items-center justify-between gap-1">
                <span class="ds-label">Vista previa</span>
                <span v-if="size" class="text-xs text-muted">{{ size.width }} × {{ size.height }} px</span>
            </figcaption>
            <div v-if="source" class="flex min-h-24 items-center rounded-lg border border-line bg-[#fff] p-4" :class="positions[form.alignment]">
                <img v-show="size" :key="source" :src="source" alt="Vista previa del logo" :width="size?.width" :height="size?.height"
                    class="h-auto max-h-[320px] max-w-full object-contain" @load="measure" @error="form.setError('logo', 'No se pudo leer el logo. Elige otra imagen.')" />
            </div>
            <div v-else class="flex min-h-24 items-center justify-center gap-2 rounded-lg border border-dashed border-slate-300 bg-soft p-4 text-sm text-muted">
                <Image aria-hidden="true" class="size-5 shrink-0" /> Elige una imagen para ver cómo quedará.
            </div>
        </figure>
        <TButton v-if="saved.url" variant="ghost" size="sm" class="justify-self-start" :disabled="busy"
            aria-haspopup="dialog" @click="removal.clearErrors(); confirming = true">
            <template #icon><Trash2 /></template>Quitar logo
        </TButton>
    </IdentityDialog>
    <IdentityDialog v-if="confirming" title="Quitar logo de la organización" submit="Confirmar eliminación" danger
        :busy="removal.processing" :errors="removal.errors" @close="confirming = false" @save="remove">
        <p>Las nuevas copias de Word y Markdown de todas las empresas se generarán sin logo. Las copias ya descargadas se conservarán.</p>
    </IdentityDialog>
</template>
