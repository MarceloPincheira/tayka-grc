<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import TButton from '../../Design/TButton.vue'
import TField from '../../Design/TField.vue'
defineProps<{ id: number }>()
const record=useForm({period:'',value:''})
</script>
<template>
    <form class="my-4 flex flex-wrap items-end gap-4" @submit.prevent="record.post('/indicadores/'+id+'/mediciones',{preserveScroll:true,onSuccess:()=>record.reset()})">
            <label class="grid gap-2">Fecha<input type="date" class="ds-input" v-model="record.period" required/></label>
            <TField label="Valor" v-model="record.value" inputmode="decimal" required/>
            <TButton type="submit" :loading="record.processing">Registrar medición</TButton>
        </form>
</template>
