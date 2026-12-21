<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { ArrowRight, ShieldCheck, Mail, LockKeyhole } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TField from '../../Design/TField.vue'
import SessionShell from './Shared/SessionShell.vue'

const form = useForm({ email: '', password: '' })
function submit() {
    form.post('/login', { onFinish: () => form.reset('password') })
}
</script>

<template>
    <SessionShell title="Iniciar sesión" description="Accede con tu cuenta de la organización.">
        <form class="mt-9 grid gap-6" @submit.prevent="submit">
            <TField v-model="form.email" label="Correo electrónico" autocomplete="username" type="email"
                placeholder="nombre@empresa.com" maxlength="255" required>
                <template #icon><Mail /></template>
            </TField>
            <TField v-model="form.password" label="Contraseña" autocomplete="current-password"
                type="password" placeholder="••••••••" required>
                <template #icon><LockKeyhole /></template>
            </TField>
            <p v-if="form.hasErrors" role="alert" class="text-danger">
                {{ 'rate' in form.errors ? 'Demasiados intentos. Espera un minuto antes de continuar.' : 'No se pudo iniciar sesión. Verifica los datos e inténtalo de nuevo.' }}
            </p>
            <TButton type="submit" size="lg" :loading="form.processing">
                {{ form.processing ? 'Verificando…' : 'Continuar' }} <ArrowRight aria-hidden="true" />
            </TButton>
        </form>
        <p class="mt-8 flex items-start justify-center gap-2 text-[13px] text-muted">
            <ShieldCheck :size="18" class="shrink-0 text-brand" aria-hidden="true" />
            Acceso protegido con verificación en dos pasos
        </p>
    </SessionShell>
</template>
