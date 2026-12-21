<script setup lang="ts">
import { ref } from 'vue'
import TaskDialog from './TaskDialog.vue'
import TaskForm from '../Actions/TaskForm.vue'

defineProps<{ name: string; action: string }>()
const initial = ref('')
</script>

<template>
    <TaskDialog title="Corregir título" @open="initial = name" v-slot="{ saved }">
        <TaskForm :action submit="Guardar título" @saved="saved">
            <input type="hidden" name="previous_name" :value="initial" />
            <label class="grid gap-1.5 font-medium sm:col-span-2">Título
                <input class="ds-input" name="name" :value="initial" maxlength="255" required autofocus />
            </label>
        </TaskForm>
    </TaskDialog>
</template>
