<script setup lang="ts">
import {Form} from '@inertiajs/vue3'
import {ref} from 'vue'
import TButton from '../../../Design/TButton.vue'
defineProps<{action:string; submit:string; inline?:boolean; danger?:boolean; disabled?:boolean; stickyActions?:boolean}>()
const emit=defineEmits<{saved:[]}>()
const failed=ref(false)
</script>

<template>
    <Form :action method="post" :options="{preserveScroll:true}" disable-while-processing
        :class="inline ? 'flex flex-wrap items-center gap-3' : 'grid grid-cols-1 gap-5 sm:grid-cols-2'"
        v-slot="{processing,errors,recentlySuccessful,progress}" @success="emit('saved')"
        @start="failed=false" @network-error="failed=true" @http-exception="failed=true">
        <slot :errors />
        <div class="col-span-full flex flex-wrap items-center gap-3" :class="{'sticky bottom-0 z-10 max-h-[32dvh] overflow-y-auto border-t border-line bg-white py-3':stickyActions}">
            <TButton type="submit" :variant="danger ? 'danger' : inline ? 'secondary' : 'primary'"
                :size="inline ? 'sm' : 'md'" :disabled :loading="processing">{{failed?'Reintentar':submit}}</TButton>
            <slot name="secondary" :processing/>
            <slot name="actions" :processing>
                <span v-if="stickyActions && !processing && !failed && !Object.keys(errors).length" class="text-xs text-muted">El borrador quedará pendiente de revisión.</span>
            </slot>
            <span v-if="processing" role="status" class="text-muted">{{progress ? 'Cargando '+progress.percentage+' %' : 'Guardando…'}}</span>
            <span v-else-if="recentlySuccessful" role="status" class="text-success">Cambios guardados</span>
            <span v-if="failed" role="alert" class="text-danger">No se pudo completar la operación. Comprueba el estado antes de reintentar.</span>
            <p v-for="(error,name) in errors" :key="name" role="alert" class="text-danger">{{error}}</p>
        </div>
    </Form>
</template>
