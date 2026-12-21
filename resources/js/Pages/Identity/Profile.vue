<script setup lang="ts">
import { nextTick, ref } from 'vue'
import { Head, router, useForm, usePage } from '@inertiajs/vue3'
import { KeyRound, Mail, Save } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TField from '../../Design/TField.vue'
import AppearanceOptions from '../../Design/AppearanceOptions.vue'
import ProfilePhoto from './ProfilePhoto.vue'
import ProfileAuthenticator from './ProfileAuthenticator.vue'

const props = defineProps<{ profile: { name: string, email: string } }>()
const display = useForm({ name: props.profile.name })
const credentials = useForm({ current_password: '', password: '', password_confirmation: '' })
    .dontRemember('current_password', 'password', 'password_confirmation')
const attempt = ref(0)
const security = ref(new URL(usePage().url, window.location.origin).searchParams.get('tab') === 'seguridad')
function selectTab(showSecurity: boolean) {
    if (security.value === showSecurity) return
    if (!showSecurity) {
        attempt.value++
        credentials.resetAndClearErrors()
    }
    security.value = showSecurity
    router.replace({ url: showSecurity ? '/perfil?tab=seguridad' : '/perfil', preserveState:true, preserveScroll:true })
}

function saveName() {
    display.patch('/perfil/nombre', {
        preserveScroll: true,
        onSuccess: () => { display.name = props.profile.name },
    })
}

function changePassword() {
    if (credentials.password !== credentials.password_confirmation) {
        credentials.setError('password_confirmation', 'Las contraseñas no coinciden. Revisa la confirmación.')
        void nextTick(() => document.getElementById('confirm-password')?.focus())
        return
    }
    credentials.put('/perfil/contrasena', {
        preserveScroll: true,
        onStart: () => {
            // Limpiar los campos y volver a ocultarlos antes de que Inertia guarde nuevos valores iniciales.
            credentials.resetAndClearErrors()
            attempt.value++
        },
        onFinish: () => {
            if (credentials.hasErrors) void nextTick(() => document.getElementById('current-password')?.focus())
        },
    })
}
</script>

<template>
    <Head title="Mi perfil" />
    <div class="@container mx-auto max-w-[1080px]">
        <header class="mb-6">
            <h1 class="text-[32px] leading-10 font-extrabold">Mi perfil</h1>
            <p class="ds-description">Personaliza cómo apareces en Tayka GRC y administra el acceso a tu cuenta.</p>
        </header>
        <nav class="mb-5 flex flex-wrap gap-x-5 border-b border-line" aria-label="Mi perfil">
            <button class="flex items-center gap-2 border-b-2 py-3 font-semibold" :aria-current="!security ? 'page' : undefined"
                :class="!security ? 'border-brand text-brand' : 'border-transparent text-muted'" :disabled="credentials.processing"
                @click="selectTab(false)">
                <Mail :size="16" aria-hidden="true" />Datos y foto
            </button>
            <button class="flex items-center gap-2 border-b-2 py-3 font-semibold" :aria-current="security ? 'page' : undefined"
                :class="security ? 'border-brand text-brand' : 'border-transparent text-muted'" :disabled="display.processing" @click="selectTab(true)">
                <KeyRound :size="16" aria-hidden="true" />Seguridad
            </button>
        </nav>
        <div>
            <div v-show="!security" class="grid grid-cols-1 items-start gap-5 @4xl:grid-cols-2">
                <div class="grid min-w-0 gap-5">
                    <ProfilePhoto />
                    <section class="ds-panel @container" aria-labelledby="appearance-title">
                        <h2 id="appearance-title" class="ds-title">Apariencia</h2>
                        <p class="ds-description mb-4">Elige un tema para Tayka GRC. Con Sistema, el tema se adapta a cada dispositivo.</p>
                        <AppearanceOptions />
                    </section>
                </div>
                <form class="ds-panel grid gap-5" aria-labelledby="account-title" @submit.prevent="saveName">
                    <h2 id="account-title" class="ds-title">Datos de la cuenta</h2>
                    <TField v-model="display.name" label="Nombre visible" autocomplete="name" required maxlength="255"
                        :error="display.errors.name" :disabled="display.processing"
                        hint="Tu ficha en Organización conservará su nombre original."
                        @update:model-value="display.clearErrors('name')" />
                    <TField :model-value="profile.email" label="Correo electrónico" type="email" readonly autocomplete="username"
                        hint="Este es tu correo de inicio de sesión. Aquí solo puedes consultarlo.">
                        <template #icon><Mail /></template>
                    </TField>
                    <TButton type="submit" class="justify-self-start" :loading="display.processing"
                        :disabled="!display.name.trim() || display.name.trim() === profile.name || credentials.processing">
                        <template #icon><Save /></template>Guardar nombre
                    </TButton>
                </form>
            </div>
            <div v-if="security" class="ds-panel grid grid-cols-1 items-start gap-6 @4xl:grid-cols-[3fr_2fr]">
                <form class="grid gap-5" aria-labelledby="password-title" @submit.prevent="changePassword">
                    <div>
                        <h2 id="password-title" class="ds-title">Contraseña</h2>
                        <p class="ds-description">Al cambiarla se cerrarán las demás sesiones. Esta seguirá abierta.</p>
                    </div>
                    <fieldset :key="attempt" class="grid min-w-0 gap-5" :disabled="credentials.processing">
                        <TField id="current-password" v-model="credentials.current_password" label="Contraseña actual"
                            autocomplete="current-password" type="password" required :error="credentials.errors.current_password"
                            @update:model-value="credentials.clearErrors('current_password')" />
                        <TField v-model="credentials.password" label="Nueva contraseña" autocomplete="new-password"
                            type="password" minlength="14" maxlength="72" required :error="credentials.errors.password"
                            hint="Usa al menos 14 caracteres y un máximo de 72 bytes."
                            @update:model-value="credentials.clearErrors('password', 'password_confirmation')" />
                        <TField id="confirm-password" v-model="credentials.password_confirmation" label="Confirmar nueva contraseña"
                            autocomplete="new-password" type="password" maxlength="72" required :error="credentials.errors.password_confirmation"
                            @update:model-value="credentials.clearErrors('password_confirmation')" />
                    </fieldset>
                    <TButton type="submit" class="justify-self-start" :loading="credentials.processing" :disabled="display.processing">
                        <template #icon><KeyRound /></template>Cambiar contraseña
                    </TButton>
                </form>
                <ProfileAuthenticator :disabled="credentials.processing || display.processing" />
            </div>
        </div>
    </div>
</template>
