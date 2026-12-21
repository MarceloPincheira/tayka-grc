<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { QrCode, ShieldCheck, Smartphone, X } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import TField from '../../../Design/TField.vue'
import TStatus from '../../../Design/TStatus.vue'

defineProps<{ disabled: boolean }>()

// La clave temporal y los códigos nunca se envían a Inertia ni a su historial.
const dialog = ref<HTMLDialogElement>()
const opened = ref(false)
const recovery = ref(false)
const password = ref('')
const code = ref('')
const enrollment = ref<{ key: string, qr: string }>()
const codes = ref<string[]>([])
const error = ref('')
const cancellationFailed = ref(false)
const busy = ref(false)
const attempt = ref(0)
let timer: number | undefined
let request: AbortController | undefined

function focus(id: string) {
    void nextTick(() => document.getElementById(id)?.focus())
}

async function open() {
    cancellationFailed.value = false
    opened.value = true
    await nextTick()
    dialog.value?.showModal()
    focus('factor-password')
}

function toggle() {
    recovery.value = !recovery.value
    code.value = error.value = ''
    focus('factor-code')
}

function reset() {
    request?.abort()
    window.clearTimeout(timer)
    dialog.value?.close()
    opened.value = busy.value = recovery.value = false
    password.value = code.value = error.value = ''
    enrollment.value = undefined
    codes.value = []
}

onMounted(() => window.addEventListener('pagehide', reset))
onBeforeUnmount(() => {
    window.removeEventListener('pagehide', reset)
    reset()
})

function expire() {
    enrollment.value = undefined
    code.value = ''
    error.value = 'El código QR caducó. Confirma tu identidad para solicitar otro.'
    focus('factor-password')
}

function cancel() {
    if (busy.value || codes.value.length) return
    if (enrollment.value) void send('cancelar')
    else reset()
}

async function send(action: 'iniciar' | 'confirmar' | 'cancelar') {
    if (busy.value) return
    busy.value = true
    error.value = ''
    request = new AbortController()
    const { signal } = request
    const cancelling = action === 'cancelar'
    const token = document.cookie.split('; ').find(row => row.startsWith('XSRF-TOKEN='))?.slice('XSRF-TOKEN='.length)
    const body = action === 'iniciar'
        ? { current_password: password.value, [recovery.value ? 'recovery_code' : 'code']: code.value.trim() }
        : { code: code.value }
    password.value = code.value = ''
    attempt.value++
    try {
        const response = await fetch('/perfil/2fa' + (cancelling ? '' : '/' + action), {
            method: cancelling ? 'DELETE' : 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(token ?? '') },
            body: cancelling ? undefined : JSON.stringify(body),
            cache: 'no-store',
            signal,
        })
        if (response.redirected || [401, 403, 419].includes(response.status)) {
            reset()
            window.location.replace('/login')
        } else if (response.status === 422) {
            const { errors } = await response.json()
            error.value = errors?.current_password?.[0] ?? errors?.code?.[0] ?? errors?.recovery_code?.[0] ?? 'Revisa los datos de verificación.'
        } else if (response.status === 429) {
            error.value = 'Espera un minuto antes de volver a intentarlo.'
        } else if (!response.ok) {
            error.value = 'No se pudo completar la solicitud. Vuelve a intentarlo.'
        } else if (cancelling) {
            reset()
        } else if (action === 'iniciar') {
            enrollment.value = await response.json()
            timer = window.setTimeout(expire, 10 * 60 * 1000)
        } else {
            codes.value = (await response.json()).codes
            window.clearTimeout(timer)
            enrollment.value = undefined
        }
    } catch {
        if (!signal.aborted) error.value = 'No se pudo confirmar la operación. Revisa la conexión e inténtalo de nuevo.'
    } finally {
        if (!signal.aborted && cancelling) {
            reset()
            cancellationFailed.value = true
        } else if (!signal.aborted) {
            busy.value = false
            focus(codes.value.length ? 'factor-success' : enrollment.value ? 'factor-code' : 'factor-password')
        }
    }
}
</script>

<template>
    <section aria-labelledby="factor-title" class="flex min-w-0 items-start gap-3 rounded-lg bg-soft p-4">
        <ShieldCheck aria-hidden="true" class="mt-0.5 size-5 shrink-0 text-brand" />
        <div>
            <h2 id="factor-title" class="font-sans text-sm font-semibold tracking-normal">Verificación en dos pasos activa</h2>
            <p class="mt-1 text-[13px] leading-5 text-muted">Si cambias de teléfono o de aplicación, vincula el nuevo autenticador antes de retirar el actual.</p>
            <TButton class="mt-3" variant="secondary" aria-haspopup="dialog" :disabled="disabled" @click="open">
                <template #icon><Smartphone /></template>Cambiar autenticador
            </TButton>
            <p v-if="cancellationFailed" role="alert" class="mt-3 text-danger">
                No se pudo confirmar la cancelación. El autenticador actual sigue activo y la clave temporal caducará en diez minutos.
            </p>
        </div>
    </section>
    <dialog v-if="opened" ref="dialog" aria-labelledby="change-factor-title" @cancel.prevent="cancel"
            class="ds-dialog m-auto w-[min(94vw,32rem)] rounded-panel bg-white text-ink shadow-xl backdrop:bg-inverse/45">
        <div class="ds-dialog-header">
            <h2 id="change-factor-title" class="ds-title">
                {{ codes.length ? 'Códigos de recuperación' : enrollment ? 'Vincular el nuevo autenticador' : 'Cambiar autenticador' }}
            </h2>
            <TButton v-if="!codes.length" variant="ghost" aria-label="Cerrar diálogo" :disabled="busy" @click="cancel">
                <template #icon><X /></template>
            </TButton>
        </div>
        <div v-if="codes.length" id="factor-success" class="ds-dialog-body grid gap-4" tabindex="-1">
            <TStatus tone="success" class="justify-self-start">Autenticador actualizado</TStatus>
            <p>Guarda los códigos nuevos en un lugar seguro. Solo se muestran esta vez y cada uno permite un único acceso.</p>
            <ul class="grid gap-3 rounded-xl border border-line bg-soft p-4 text-center font-mono text-sm sm:grid-cols-2">
                <li v-for="item in codes" :key="item">{{ item }}</li>
            </ul>
            <TButton @click="reset">Ya guardé los códigos</TButton>
        </div>
        <form v-else class="ds-dialog-body grid gap-4" @submit.prevent="send(enrollment ? 'confirmar' : 'iniciar')">
            <template v-if="!enrollment">
                <p>El autenticador actual seguirá activo hasta que confirmes el nuevo. Al confirmar, se cerrarán las demás sesiones y se reemplazarán los códigos de recuperación.</p>
                <TField id="factor-password" :key="attempt" v-model="password" label="Contraseña actual" required
                        type="password" maxlength="72" autocomplete="current-password" :disabled="busy" />
                <div class="grid min-w-0 gap-2">
                    <TField v-if="recovery" id="factor-code" v-model="code" label="Código de recuperación" required
                            autocomplete="off" autocapitalize="off" :spellcheck="false" maxlength="100" :disabled="busy"
                            hint="Al mostrar el QR, este código dejará de servir aunque después canceles." />
                    <TField v-else id="factor-code" v-model="code" label="Código de la aplicación actual" required
                            inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" :disabled="busy" />
                    <TButton variant="ghost" size="sm" class="justify-self-start" :disabled="busy" @click="toggle">
                        {{ recovery ? 'Usar la aplicación actual' : 'Usar un código de recuperación' }}
                    </TButton>
                </div>
            </template>
            <template v-else>
                <p>Escanea el QR con la nueva aplicación. Tienes diez minutos para confirmar el cambio con el código de seis dígitos.</p>
                <img :src="'data:image/svg+xml;base64,' + enrollment.qr" alt="Código QR del nuevo autenticador" width="192" height="192" class="mx-auto rounded-lg bg-[#fff] p-2" />
                <details>
                    <summary class="font-medium text-brand">Introducir la clave manualmente</summary>
                    <code class="mt-2 block break-all rounded-lg bg-soft p-3">{{ enrollment.key }}</code>
                </details>
                <TField id="factor-code" v-model="code" label="Código de la nueva aplicación" required
                        inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" :disabled="busy" />
            </template>
            <p v-if="error" role="alert" class="text-danger">{{ error }}</p>
            <div class="flex flex-wrap justify-end gap-2">
                <TButton variant="secondary" :disabled="busy" @click="cancel">Cancelar cambio</TButton>
                <TButton type="submit" :loading="busy">
                    <template #icon><component :is="enrollment ? ShieldCheck : QrCode" /></template>
                    {{ enrollment ? 'Confirmar nuevo autenticador' : 'Mostrar código QR' }}
                </TButton>
            </div>
        </form>
    </dialog>
</template>
