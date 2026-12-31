<script setup lang="ts">
import { computed, ref, useId } from 'vue'
import InputText from 'primevue/inputtext'
import { CircleAlert, Eye, EyeOff } from 'lucide-vue-next'
import TClearSearch from './TClearSearch.vue'

defineOptions({ inheritAttrs: false })

const props = withDefaults(defineProps<{
    id?: string
    label: string
    error?: string
    hint?: string
    placeholder?: string
    type?: 'text' | 'search' | 'email' | 'password'
    required?: boolean
    disabled?: boolean
    readonly?: boolean
}>(), { type: 'text' })

const value = defineModel<string>({ required: true })
const generatedId = useId()
const inputId = computed(() => props.id || generatedId)
const clearable = computed(() => props.type === 'search' && !props.disabled && !props.readonly)
const visible = ref(false)
</script>

<template>
    <div class="grid min-w-0 content-start gap-1.5">
        <label :id="inputId + '-label'" :for="inputId" class="text-sm font-medium text-ink">
            {{ label }}<span v-if="required" aria-hidden="true" class="ml-1 text-red-700">*</span>
        </label>
        <div class="relative flex items-center">
            <span v-if="$slots.icon" aria-hidden="true" class="pointer-events-none absolute left-3 text-slate-500 [&_svg]:size-[17px]">
                <slot name="icon" />
            </span>
            <InputText
                v-bind="$attrs"
                unstyled
                :id="inputId"
                :type="type === 'password' && visible ? 'text' : type"
                :model-value="value"
                :required="required"
                :disabled="disabled"
                :readonly="readonly"
                :placeholder="placeholder"
                :invalid="!!error"
                :aria-describedby="error || hint ? inputId + '-message' : undefined"
                class="ds-touch-target h-11 w-full min-w-0 rounded-lg border bg-white px-3 text-base text-ink placeholder:text-slate-500 disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-500 sm:text-sm"
                :class="[
                    $slots.icon && 'pl-10',
                    type === 'search' && '[&::-webkit-search-cancel-button]:hidden',
                    (type === 'password' || (clearable && value)) && 'pr-12',
                    error ? 'border-red-600 focus-visible:outline-red-600' : 'border-slate-300 focus:border-brand',
                ]"
                @update:model-value="value = $event ?? ''"
            />
            <TClearSearch v-if="clearable" v-model="value" :input-id="inputId"
                label="Borrar texto de búsqueda" :aria-describedby="inputId + '-label'" class="absolute right-0" />
            <button
                v-if="type === 'password'"
                type="button"
                :aria-controls="inputId"
                :aria-label="visible ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                :disabled="disabled"
                class="ds-touch-target absolute right-0 grid size-11 place-items-center rounded-lg text-slate-500 enabled:hover:text-brand focus-visible:outline-2 focus-visible:-outline-offset-4"
                @click="visible = !visible"
            >
                <component :is="visible ? EyeOff : Eye" :size="17" aria-hidden="true" />
            </button>
        </div>
        <p v-if="error" :id="inputId + '-message'" role="alert" class="flex items-start gap-1.5 text-xs leading-5 text-red-700">
            <CircleAlert aria-hidden="true" :size="14" class="mt-0.5 shrink-0" />{{ error }}
        </p>
        <p v-else-if="hint" :id="inputId + '-message'" class="text-xs leading-5 text-slate-600">{{ hint }}</p>
    </div>
</template>
