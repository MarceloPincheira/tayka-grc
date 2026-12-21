<script setup lang="ts">
import { computed, ref, useId, watch } from 'vue'
import { CircleAlert, FileSpreadsheet, Upload, X } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'

const props = defineProps<{ label: string; error?: string; disabled?: boolean }>()
const file = defineModel<File | null>({ required: true })
const id = useId()
const input = ref<HTMLInputElement>()
const trigger = ref<InstanceType<typeof TButton>>()
const dragging = ref(false)
const localError = ref('')
const message = computed(() => localError.value || props.error)
const description = computed(() => id + '-hint' + (message.value ? ' ' + id + '-error' : ''))

function size(bytes: number) {
    if (bytes < 1024) return bytes + ' B'
    const mb = bytes >= 1024 * 1024
    const amount = bytes / (mb ? 1024 * 1024 : 1024)
    return amount.toLocaleString('es-CL', { maximumFractionDigits: 1 }) + (mb ? ' MB' : ' KB')
}

function select(files?: FileList | null) {
    dragging.value = false
    if (props.disabled || !files?.length) return
    const candidate = files[0]
    if (files.length !== 1) localError.value = 'Elige un solo archivo XLSX.'
    else if (!/\.xlsx$/i.test(candidate.name)) localError.value = 'Elige un archivo de Excel con extensión .xlsx.'
    else if (!candidate.size) localError.value = 'El archivo está vacío. Elige un libro con datos.'
    else if (candidate.size > 2048 * 1024) localError.value = 'El archivo supera los 2 MB. Elige uno más pequeño.'
    else localError.value = ''

    if (localError.value) {
        if (input.value) input.value.value = ''
        file.value = null
        return
    }
    if (input.value && input.value.files !== files) input.value.files = files
    file.value = candidate
}

function remove() {
    file.value = null
    trigger.value?.$el.focus()
}

watch(file, value => {
    if (!value && input.value) input.value.value = ''
})
</script>

<template>
    <div class="grid min-w-0 gap-1.5">
        <label :for="id" class="font-medium">{{ label }}</label>
        <div
            class="flex min-w-0 flex-wrap items-center gap-3 rounded-xl border border-dashed p-3 sm:p-4"
            :class="[
                disabled && 'opacity-60',
                dragging && !disabled ? 'border-brand bg-teal-50' : message ? 'border-danger bg-danger-soft' : 'border-slate-300 bg-soft',
            ]"
            @dragover.prevent="dragging = !disabled"
            @dragleave="dragging = false"
            @drop.prevent="select($event.dataTransfer?.files)"
        >
            <input
                :id ref="input" type="file" class="sr-only" accept=".xlsx" multiple tabindex="-1"
                :disabled :aria-describedby="description" :aria-invalid="!!message"
                @change="select(input?.files)"
            >
            <div class="flex min-w-0 flex-[1_1_14rem] items-center gap-3">
                <component :is="file ? FileSpreadsheet : Upload" :size="22" class="shrink-0 text-brand" aria-hidden="true" />
                <div class="min-w-0">
                    <p role="status" class="text-sm font-medium wrap-anywhere">
                        <template v-if="file">{{ file.name }} <span class="font-normal text-muted">· {{ size(file.size) }}</span></template>
                        <template v-else>Arrastra y suelta tu archivo aquí</template>
                    </p>
                    <p :id="id + '-hint'" class="mt-1 text-xs leading-5 text-muted">XLSX · 1 hoja · hasta 2 MB y 1000 filas</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-1">
                <TButton ref="trigger" variant="secondary" size="sm" :disabled :aria-controls="id" :aria-describedby="description" @click="input?.click()">
                    {{ file ? 'Cambiar archivo' : 'Elegir archivo' }}
                </TButton>
                <TButton v-if="file" variant="ghost" size="sm" :disabled @click="remove">
                    <template #icon><X /></template>Quitar
                </TButton>
            </div>
        </div>
        <p v-if="message" :id="id + '-error'" role="alert" class="flex min-w-0 items-start gap-1.5 text-xs leading-5 wrap-anywhere text-danger">
            <CircleAlert :size="14" class="mt-0.5 shrink-0" aria-hidden="true" />{{ message }}
        </p>
    </div>
</template>
