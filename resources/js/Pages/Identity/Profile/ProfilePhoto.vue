<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, ref, useId } from 'vue'
import { useForm, usePage } from '@inertiajs/vue3'
import { Camera, CircleAlert, Save, Trash2, X } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'

const page = usePage()
const account = computed(() => page.props.auth as { name: string, photo: string | null })
const initials = computed(() => account.value.name.trim().split(/\s+/).slice(0, 2).map(word => word[0]).join('').toUpperCase())
const id = useId()
const input = ref<HTMLInputElement>()
const chooseButton = ref<InstanceType<typeof TButton>>()
const confirmation = ref<HTMLDialogElement>()
const upload = useForm({ photo: null as File | null }).dontRemember('photo')
const removal = useForm({})
const removalError = ref('')
const description = computed(() => id + '-hint' + (upload.errors.photo ? ' ' + id + '-error' : ''))
const busy = computed(() => upload.processing || removal.processing)
const preview = ref('')
const ready = ref(false)
const unavailable = ref('')
const source = computed(() => preview.value || (account.value.photo === unavailable.value ? null : account.value.photo))
const url = '/perfil/foto'

function clearPreview() {
    if (preview.value) URL.revokeObjectURL(preview.value)
    preview.value = ''
    ready.value = false
    upload.resetAndClearErrors()
}
onBeforeUnmount(clearPreview)

function choose() {
    if (!input.value?.files?.length || busy.value) return
    const photo = input.value.files[0]
    input.value.value = ''
    clearPreview()
    if (!/\.(jpe?g|png)$/i.test(photo.name) || !['image/jpeg', 'image/png'].includes(photo.type)) {
        upload.setError('photo', 'Elige una foto en formato JPEG o PNG.')
    } else if (!photo.size || photo.size > 2048 * 1024) {
        upload.setError('photo', 'Elige una foto que contenga datos y pese como máximo 2 MB.')
    } else {
        upload.photo = photo
        preview.value = URL.createObjectURL(photo)
    }
}

function checkPreview(event: Event) {
    if (!preview.value) return
    const image = event.target as HTMLImageElement
    if (image.naturalWidth > 4096 || image.naturalHeight > 4096) {
        clearPreview()
        upload.setError('photo', 'Elige una foto de hasta 4096 píxeles por lado.')
        return
    }
    ready.value = true
}

function imageError() {
    if (preview.value) {
        clearPreview()
        upload.setError('photo', 'No se pudo leer la foto. Elige otro archivo JPEG o PNG.')
    } else {
        unavailable.value = account.value.photo ?? ''
    }
}

function focusChooser() {
    void nextTick(() => chooseButton.value?.$el.focus())
}

function saveFailed() {
    upload.setError('photo', 'No se pudo confirmar el cambio. Revisa la conexión y vuelve a intentarlo.')
    return false
}

function save() {
    if (!upload.photo || !ready.value || busy.value) return
    upload.clearErrors()
    upload.post(url, {
        preserveScroll: true,
        onSuccess: clearPreview,
        onError: errors => {
            clearPreview()
            upload.setError('photo', errors.photo || 'Elige otra foto e inténtalo de nuevo.')
        },
        onHttpException: response => {
            if (response.status !== 429) return saveFailed()
            upload.setError('photo', 'Espera un minuto antes de volver a guardar la foto.')
            return false
        },
        onNetworkError: saveFailed,
        onFinish: focusChooser,
    })
}

function removalFailed() {
    removalError.value = 'No se pudo confirmar la eliminación. Vuelve a intentarlo.'
    return false
}

function remove() {
    if (!account.value.photo || busy.value) return
    removalError.value = ''
    removal.delete(url, {
        preserveScroll: true,
        onSuccess() {
            clearPreview()
            confirmation.value?.close()
        },
        onError: removalFailed,
        onHttpException: removalFailed,
        onNetworkError: removalFailed,
        onFinish() {
            if (!confirmation.value?.open) focusChooser()
        },
    })
}
</script>

<template>
    <section class="ds-panel grid gap-4" :aria-labelledby="id + '-title'">
        <h2 :id="id + '-title'" class="ds-title">Foto de perfil</h2>
        <div class="flex flex-wrap items-center gap-5">
            <div class="grid size-24 shrink-0 place-items-center overflow-hidden rounded-full bg-teal-50 ring-1 ring-teal-100">
                <img v-if="source" :key="source" :src="source" class="size-full object-cover"
                    :alt="preview ? 'Vista previa de la foto' : 'Foto de perfil de ' + account.name"
                    @load="checkPreview" @error="imageError" />
                <span v-else class="font-display text-3xl font-extrabold text-brand" aria-hidden="true">{{ initials }}</span>
            </div>
            <div class="grid min-w-0 flex-[1_1_14rem] gap-2.5">
                <p :id="id + '-hint'" class="text-sm text-muted">JPEG o PNG de hasta 2 MB y 4096 píxeles por lado. Se recortará el centro de la imagen.</p>
                <label :for="id" class="sr-only">Seleccionar foto de perfil</label>
                <input :id ref="input" type="file" accept="image/jpeg,image/png" class="sr-only" tabindex="-1"
                    :disabled="busy" :aria-invalid="!!upload.errors.photo" :aria-describedby="description" @change="choose" />
                <div class="flex flex-wrap items-center gap-2">
                    <TButton ref="chooseButton" size="sm" variant="secondary" :disabled="busy" :aria-controls="id"
                        :aria-describedby="description" @click="input?.click()">
                        <template #icon><Camera /></template>{{ account.photo || preview ? 'Cambiar foto' : 'Elegir foto' }}
                    </TButton>
                    <TButton v-if="account.photo && !preview" size="sm" variant="ghost" :disabled="busy"
                        aria-haspopup="dialog" @click="confirmation?.showModal()">
                        <template #icon><Trash2 /></template>Eliminar foto
                    </TButton>
                </div>
            </div>
        </div>
        <p v-if="upload.errors.photo" :id="id + '-error'" role="alert" class="flex items-start gap-1.5 text-sm text-danger">
            <CircleAlert :size="16" class="mt-0.5 shrink-0" aria-hidden="true" />{{ upload.errors.photo }}
        </p>
        <div v-if="preview" class="grid gap-3 border-t border-line pt-4">
            <p role="status" class="text-sm font-medium">Vista previa · {{ upload.photo?.name }}</p>
            <div class="flex flex-wrap gap-2">
                <TButton :loading="upload.processing" :disabled="!ready || removal.processing" @click="save">
                    <template #icon><Save /></template>Guardar foto
                </TButton>
                <TButton variant="secondary" :disabled="busy" @click="clearPreview(); focusChooser()">Cancelar</TButton>
            </div>
        </div>
        <dialog ref="confirmation" :aria-labelledby="id + '-confirm'" :aria-describedby="id + '-detail'"
            class="ds-dialog m-auto w-[min(94vw,28rem)] rounded-panel bg-white text-ink shadow-xl backdrop:bg-inverse/45"
            @cancel="busy && $event.preventDefault()" @close="removalError = ''">
            <div class="ds-dialog-header">
                <h2 :id="id + '-confirm'" class="ds-title">¿Eliminar la foto de perfil?</h2>
                <TButton variant="ghost" aria-label="Cerrar diálogo" :disabled="busy" @click="confirmation?.close()">
                    <template #icon><X /></template>
                </TButton>
            </div>
            <div class="ds-dialog-body grid gap-5">
                <p :id="id + '-detail'">Se borrará la foto actual y volverás a ver tus iniciales.</p>
                <p v-if="removalError" role="alert" class="text-danger">{{ removalError }}</p>
                <div class="flex flex-wrap justify-end gap-2">
                    <TButton variant="secondary" autofocus :disabled="busy" @click="confirmation?.close()">Cancelar</TButton>
                    <TButton variant="danger" :loading="removal.processing" @click="remove">Confirmar eliminación</TButton>
                </div>
            </div>
        </dialog>
    </section>
</template>
