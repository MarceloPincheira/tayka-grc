<script setup lang="ts">
import { computed, ref } from 'vue'
import { Building2, CheckCircle2, LockKeyhole, Mail, Server } from 'lucide-vue-next'
import TButton from './TButton.vue'
import TCode from './TCode.vue'
import TField from './TField.vue'

const asset = ref('')
const category = ref('Información')
const organization = ref('Grupo Andino')
const password = ref('ejemplo')
const evidence = ref('')
const email = ref('')
const submitted = ref(false)

const evidenceError = computed(() => submitted.value && !evidence.value.trim() ? 'Indica qué evidencia necesitas.' : '')
const emailError = computed(() => {
    if (!submitted.value) return ''
    if (!email.value) return 'Indica el correo de contacto.'
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value) ? '' : 'Usa un correo con el formato nombre@empresa.com.'
})

function reset() {
    submitted.value = false
    evidence.value = ''
    email.value = ''
}

const code = `<TField
    v-model="email"
    type="email"
    label="Correo de contacto"
    placeholder="nombre@empresa.com"
    :error="emailError"
    required
>
    <template #icon><Mail /></template>
</TField>`
</script>

<template>
    <div class="grid min-w-0 gap-5">
        <section class="ds-panel">
            <h2 class="ds-title">Tipos de campo</h2>
            <p class="ds-description">Prueba los campos con datos ficticios. La organización está desactivada.</p>
            <div class="mt-5 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                <TField v-model="asset" label="Nombre del activo" placeholder="Servidor de producción" hint="Incluye el entorno si corresponde.">
                    <template #icon><Server /></template>
                </TField>
                <label class="grid min-w-0 content-start gap-1.5 font-medium">
                    Tipo de activo
                    <select v-model="category" class="ds-input w-full font-normal">
                        <option>Información</option>
                        <option>Sistema</option>
                        <option>Infraestructura</option>
                        <option>Servicio</option>
                    </select>
                    <span class="text-xs font-normal text-muted">Abre la lista y escribe para buscar.</span>
                </label>
                <TField v-model="password" type="password" label="Contraseña de ejemplo" autocomplete="new-password">
                    <template #icon><LockKeyhole /></template>
                </TField>
                <TField v-model="organization" label="Organización" disabled>
                    <template #icon><Building2 /></template>
                </TField>
            </div>
        </section>

        <section class="ds-panel min-w-0">
            <h2 class="ds-title">Validación de una solicitud</h2>
            <p class="ds-description">Valida el formulario vacío para ver los errores. Esta prueba no guarda ni envía datos.</p>
            <form class="my-5 grid gap-5" novalidate autocomplete="off" @submit.prevent="submitted = true" @reset.prevent="reset">
                <div class="grid gap-5 sm:grid-cols-2">
                    <TField
                        v-model="evidence" label="Evidencia solicitada" placeholder="Informe de accesos"
                        hint="Nombra el documento que necesitas revisar." :error="evidenceError" required
                    />
                    <TField
                        v-model="email" label="Correo de contacto" placeholder="nombre@empresa.com"
                        type="email" :error="emailError" required
                    >
                        <template #icon><Mail /></template>
                    </TField>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <TButton type="submit">Validar campos</TButton>
                    <TButton type="reset" variant="secondary">Restablecer</TButton>
                    <p role="status" class="flex items-center gap-2 text-sm font-medium text-brand">
                        <template v-if="submitted && !evidenceError && !emailError">
                            <CheckCircle2 aria-hidden="true" :size="17" /> Campos válidos
                        </template>
                    </p>
                </div>
            </form>
            <TCode :code="code" />
        </section>
    </div>
</template>
