<script setup lang="ts">
import { inject, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import TButton from '../../../Design/TButton.vue'
import { refreshOperations } from './context'

const props = defineProps<{ path: string; label: string }>()
const refresh = inject(refreshOperations, null)
const busy = ref(false)
const message = ref('')
const errors = ref<Record<string, string[]>>({})
async function submit(event: SubmitEvent) {
    const form = event.currentTarget as HTMLFormElement
    const values = new FormData(form)
    const body: Record<string, unknown> = Object.fromEntries(values)
    for (const key of ['effective', 'escalate']) if (key in body) body[key] = body[key] === 'yes'
    if (values.has('question')) {
        const answers = values.getAll('answer')
        body.causes = values.getAll('question').map((question, i) => ({ question, answer: answers[i] }))
        delete body.answer
        delete body.question
    }
    const token = document.cookie
        .split('; ')
        .find((c) => c.startsWith('XSRF-TOKEN='))
        ?.slice(11)
    busy.value = true
    errors.value = {}
    try {
        const response = await fetch('/operaciones/' + props.path, {
            method: 'POST',
            body: JSON.stringify(body),
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-XSRF-TOKEN': decodeURIComponent(token ?? ''),
            },
        })
        if (response.ok) {
            message.value = 'Registro guardado.'
            if (refresh) await refresh()
            else router.reload()
        } else if (response.status === 422) {
            errors.value = (await response.json()).errors
            message.value = 'Revisa los campos indicados.'
        } else
            message.value =
                response.status === 409
                    ? 'El estado cambió o la comprobación aún no se cumple.'
                    : 'La operación no está disponible con tus permisos actuales.'
    } catch {
        message.value = 'No se pudo confirmar la operación. Actualiza antes de reintentar.'
    } finally {
        busy.value = false
    }
}
</script>
<template>
    <form @submit.prevent="submit" class="grid min-w-0 items-end gap-3 rounded-lg bg-soft p-4 sm:grid-cols-2">
        <slot />
        <div class="flex flex-wrap items-center gap-3 sm:col-span-2">
            <TButton type="submit" size="sm" :loading="busy">{{ label }}</TButton>
            <p role="status">{{ message }}</p>
            <p v-for="(error, key) in errors" :key="key" class="text-danger">{{ error[0] }}</p>
        </div>
    </form>
</template>
<style scoped>
form :deep(label) {
    display: grid;
    gap: 0.35rem;
    min-width: 0;
    font-weight: 500;
}
form :deep(.ds-input) {
    min-width: 0;
    width: 100%;
    font-weight: 400;
}
</style>
