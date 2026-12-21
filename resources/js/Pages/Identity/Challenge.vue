<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3'
import { nextTick, ref } from 'vue'
import { KeyRound, Smartphone } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TField from '../../Design/TField.vue'
import SessionShell from './Shared/SessionShell.vue'

const recovery = ref(false)
const form = useForm({ code: '', recovery_code: '' })
function focusCode() {
    void nextTick(() => document.getElementById('challenge-code')?.focus())
}
function toggle() {
    form.reset()
    form.clearErrors()
    recovery.value = !recovery.value
    focusCode()
}
function submit() {
    form.post('/two-factor-challenge', { onFinish: () => { form.reset(); if (form.hasErrors) focusCode() } })
}
</script>

<template>
    <SessionShell title="Verificar tu identidad" :description="recovery
        ? 'Escribe uno de los códigos de recuperación que guardaste al activar tu cuenta. Cada código funciona una sola vez.'
        : 'Abre tu aplicación de autenticación y escribe el código de seis dígitos de Tayka GRC.'">
        <form class="mt-8 grid gap-5" @submit.prevent="submit">
            <TField id="challenge-code" v-if="recovery" v-model="form.recovery_code" label="Código de recuperación"
                autocomplete="off" autocapitalize="off" :spellcheck="false" required>
                <template #icon><KeyRound /></template>
            </TField>
            <TField id="challenge-code" v-else v-model="form.code" label="Código de verificación" inputmode="numeric" pattern="[0-9]{6}"
                placeholder="000000" maxlength="6" autocomplete="one-time-code" required>
                <template #icon><Smartphone /></template>
            </TField>
            <p v-if="form.hasErrors" role="alert" class="text-danger">
                {{ 'rate' in form.errors ? 'Espera un minuto antes de volver a intentarlo.' : 'Código incorrecto o vencido. Prueba con otro.' }}
            </p>
            <TButton type="submit" :loading="form.processing" size="lg">Verificar e ingresar</TButton>
            <TButton variant="secondary" :disabled="form.processing" @click="toggle">
                {{ recovery ? 'Usar la aplicación de autenticación' : 'Usar un código de recuperación' }}
            </TButton>
        </form>
        <p class="mt-6 text-sm text-muted">Si perdiste ambos métodos, solicita un restablecimiento a quien administra tu cuenta.</p>
        <Link href="/login" class="mt-4 inline-block font-semibold text-brand">Volver al inicio de sesión</Link>
    </SessionShell>
</template>
