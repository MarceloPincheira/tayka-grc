<script setup lang="ts">
import {ref} from 'vue'
import TField from '../../../Design/TField.vue'
const props=defineProps<{name:string;label:string;value?:string|null;optional?:boolean;hint?:string;error?:string}>()
const input=ref(props.value ?? '')
</script>

<template>
    <div>
        <TField v-model="input" :label :required="!optional" :hint :error :name maxlength="255"/>
    </div>
</template>
