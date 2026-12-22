<script setup lang="ts">
import { nextTick, ref } from 'vue'
import { router } from '@inertiajs/vue3'
import TButton from '../../../Design/TButton.vue'
const props = defineProps<{ target: string; submit: string; version?: number; cancel?: boolean }>()
defineEmits<{ cancel: [] }>()
const errors = ref<string[]>([])
const alert = ref<HTMLElement>()
const busy = ref(false)
function send(event: SubmitEvent) {
    if (busy.value) return
    const data = new FormData(event.currentTarget as HTMLFormElement)
    busy.value = true
    errors.value = []
    router.post(props.target, data, {
        preserveState: 'errors',
        preserveScroll: 'errors',
        onError: (messages) => {
            errors.value = Object.values(messages).flat()
            nextTick(() => alert.value?.focus())
        },
        onFinish: () => {
            busy.value = false
        },
    })
}
</script>

<template>
    <form
        class="grid min-w-0 gap-4 py-3 sm:grid-cols-2"
        @submit.prevent="send"
        @keydown.esc="cancel && !busy && $emit('cancel')"
    >
        <input v-if="version" name="version" :value="version" type="hidden" />
        <ul
            v-if="errors.length"
            ref="alert"
            class="col-span-full rounded-lg bg-danger-soft p-3 text-sm text-danger"
            role="alert"
            tabindex="-1"
        >
            <li v-for="message in errors" :key="message">{{ message }}</li>
        </ul>
        <slot />
        <div class="col-span-full flex flex-wrap gap-2">
            <TButton type="submit" :loading="busy">{{ submit }}</TButton>
            <TButton v-if="cancel" variant="secondary" :disabled="busy" @click="$emit('cancel')">Cancelar</TButton>
        </div>
    </form>
</template>
