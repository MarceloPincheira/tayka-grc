<script setup lang="ts">
import { router } from '@inertiajs/vue3'
import { computed, nextTick, ref } from 'vue'
import { QrCode, ShieldCheck } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TField from '../../Design/TField.vue'
import TStatus from '../../Design/TStatus.vue'
import SessionShell from './Shared/SessionShell.vue'

const props = defineProps<{ changePassword: boolean }>()
const code = ref('')
const password = ref('')
const confirmation = ref('')
const enrollment = ref<{ key: string, qr: string }>()
const codes = ref<string[]>([])
const nextPage = ref('/')
const busy = ref(false)
const error = ref('')
const confirmed = computed(() => codes.value.length > 0)
const description = computed(() => confirmed.value
    ? 'Guarda estos códigos en un lugar seguro antes de continuar. Solo se muestran una vez y cada uno permite un único ingreso.'
    : 'Usa una aplicación de autenticación compatible con TOTP. Dispones de cinco minutos desde el inicio de sesión para completar el registro.')

// Mantener la clave y los códigos fuera de las propiedades de Inertia y su historial.
async function register() {
    if (busy.value) return
    busy.value = true
    error.value = ''
    const action = enrollment.value ? 'confirmar' : 'activar'
    const credentials = props.changePassword ? { password: password.value, password_confirmation: confirmation.value } : {}
    try {
        const token = document.cookie.split('; ').find(row => row.startsWith('XSRF-TOKEN='))?.slice('XSRF-TOKEN='.length)
        const response = await fetch('/mfa/' + action, {
            method: 'POST',
            headers: { 'X-XSRF-TOKEN': decodeURIComponent(token ?? ''), Accept: 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify(action === 'confirmar' ? { code: code.value, ...credentials } : {}),
            cache: 'no-store',
        })
        if (response.redirected || [401, 403, 419].includes(response.status)) {
            window.location.replace('/login')
            return
        }
        if (response.status === 422) {
            const result = await response.json()
            error.value = result.errors?.password?.[0] ?? 'Código incorrecto o vencido. Comprueba la hora del teléfono y prueba el siguiente código.'
        } else if (response.status === 429) {
            error.value = 'Espera un minuto antes de volver a intentarlo.'
        } else if (!response.ok) {
            error.value = 'No se pudo completar la verificación. Inténtalo de nuevo.'
        } else if (action === 'activar') {
            enrollment.value = await response.json()
        } else {
            const result = await response.json()
            codes.value = result.codes
            nextPage.value = result.next ?? '/'
            enrollment.value = undefined
        }
    } catch {
        error.value = 'No hay conexión. Comprueba la red e inténtalo otra vez.'
    } finally {
        code.value = ''
        password.value = ''
        confirmation.value = ''
        busy.value = false
        await nextTick()
        if (confirmed.value) document.getElementById('recovery-codes')?.focus()
        else if (enrollment.value) document.getElementById(props.changePassword ? 'enrollment-password' : 'enrollment-code')?.focus()
    }
}
</script>

<template>
    <SessionShell :title="confirmed ? 'Códigos de recuperación' : 'Configurar el segundo factor'" :description="description">
        <div v-if="confirmed" id="recovery-codes" tabindex="-1" class="mt-6 grid gap-5">
            <TStatus tone="success" class="justify-self-start">Segundo factor activo</TStatus>
            <ul class="grid gap-3 rounded-xl border border-line bg-soft p-4 text-center font-mono text-sm sm:grid-cols-2">
                <li v-for="item in codes" :key="item">{{ item }}</li>
            </ul>
            <TButton size="lg" @click="router.visit(nextPage, { replace: true })">
                <template #icon><ShieldCheck /></template>Ya los guardé. Continuar
            </TButton>
        </div>
        <form v-else class="mt-6 grid gap-5" @submit.prevent="register">
            <p v-if="changePassword && !enrollment">También deberás elegir una contraseña personal distinta de la que usaste para entrar.</p>
            <template v-if="enrollment">
                <template v-if="changePassword">
                    <TField id="enrollment-password" v-model="password" label="Nueva contraseña personal" type="password" required autocomplete="new-password"
                        hint="Usa al menos 14 caracteres y un máximo de 72 bytes." minlength="14" maxlength="72" />
                    <TField v-model="confirmation" label="Repetir contraseña" type="password" required autocomplete="new-password" minlength="14" maxlength="72" />
                </template>
                <p>Escanea el código QR y escribe los seis dígitos que muestra la aplicación.</p>
                <img :src="'data:image/svg+xml;base64,' + enrollment.qr" alt="Código QR para vincular tu cuenta" width="192" height="192" class="mx-auto rounded-lg bg-[#fff] p-2">
                <details>
                    <summary class="font-medium text-brand">Introducir la clave manualmente</summary>
                    <code class="mt-3 block break-all rounded-lg bg-soft p-3">{{ enrollment.key }}</code>
                </details>
                <TField id="enrollment-code" v-model="code" label="Código de verificación" inputmode="numeric" pattern="[0-9]{6}"
                    placeholder="000000" autocomplete="one-time-code" maxlength="6" required />
            </template>
            <p v-if="error" role="alert" class="text-danger">{{ error }}</p>
            <TButton type="submit" size="lg" :loading="busy">
                <template #icon><QrCode /></template>{{ enrollment ? 'Confirmar código' : 'Mostrar código QR' }}
            </TButton>
            <TButton variant="ghost" :disabled="busy" @click="router.post('/logout')">Cerrar sesión</TButton>
        </form>
    </SessionShell>
</template>
