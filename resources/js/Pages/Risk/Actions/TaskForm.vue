<script setup lang="ts">
import { ref } from 'vue'
import { Form, router } from '@inertiajs/vue3'
import TButton from '../../../Design/TButton.vue'

defineProps<{ action: string; submit: string; compact?: boolean; danger?: boolean; disabled?: boolean }>()
defineEmits<{ saved: []; busy: [processing: boolean] }>()
const failure = ref('')
</script>

<template>
    <Form :action="action" method="post" :options="{ preserveScroll: true, preserveUrl: action.startsWith('/comite/') }" disable-while-processing
          :class="compact ? 'flex flex-wrap items-center gap-2' : 'grid min-w-0 grid-cols-1 gap-x-5 gap-y-4 sm:grid-cols-2 [&_label]:min-w-0 [&_.ds-input]:min-w-0'"
          @start="failure = ''; $emit('busy', true)" @finish="$emit('busy', false)" @success="$emit('saved')"
          @http-exception="() => { failure = 'No se pudo guardar. Comprueba tus permisos y el estado actual del registro.'; return false }"
          @network-error="() => { failure = 'No se pudo conectar. Comprueba si se guardó el cambio antes de repetirlo.'; return false }"
          v-slot="{ processing, errors, recentlySuccessful }">
        <slot :errors="errors" />
        <div :class="{ 'sm:col-span-2': !compact }" class="flex flex-wrap items-center gap-3">
            <TButton type="submit" :disabled="disabled" :loading="processing" :variant="danger ? 'danger' : compact ? 'secondary' : 'primary'" :size="compact ? 'sm' : 'md'">
                {{ submit }}
            </TButton>
            <slot name="actions" :processing />
            <span v-if="recentlySuccessful" role="status" class="text-sm text-success">Guardado</span>
            <span v-if="Object.keys(errors).length" role="alert" class="text-sm text-danger">{{ Object.values(errors).join(' · ') }}</span>
            <template v-if="failure"><span role="alert" class="text-danger">{{ failure }}</span>
                <TButton variant="ghost" size="sm" @click="router.reload()">Actualizar datos</TButton>
            </template>
        </div>
    </Form>
</template>
