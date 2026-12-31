<script setup lang="ts">
import Button from 'primevue/button'
import { LoaderCircle } from 'lucide-vue-next'

const variants = {
    primary: 'border-transparent bg-brand text-on-brand enabled:hover:bg-brand-hover enabled:active:bg-brand-active',
    secondary: 'border-slate-300 bg-white text-ink enabled:hover:bg-slate-50 enabled:active:bg-slate-100',
    ghost: 'border-transparent bg-transparent text-brand enabled:hover:bg-teal-50 enabled:active:bg-teal-100',
    danger: 'border-transparent bg-danger text-on-brand enabled:hover:bg-red-800 enabled:active:bg-red-900',
}

const sizes = {
    sm: 'min-h-8 gap-1.5 px-3 py-1 text-[13px] [&_svg]:size-3.5',
    md: 'min-h-10 gap-2 px-4 py-2 text-sm [&_svg]:size-4',
    lg: 'min-h-12 gap-2 px-5 py-2.5 text-[15px] [&_svg]:size-[18px]',
}

withDefaults(defineProps<{
    variant?: keyof typeof variants
    size?: keyof typeof sizes
    type?: 'button' | 'submit' | 'reset'
    loading?: boolean
    disabled?: boolean
}>(), {
    variant: 'primary',
    size: 'md',
    type: 'button',
})

const emit = defineEmits<{ click: [event: MouseEvent] }>()
</script>

<template>
    <Button
        unstyled
        :type="type"
        :loading="loading"
        :disabled="disabled || loading"
        :aria-busy="loading || undefined"
        class="ds-action inline-flex items-center justify-center rounded-lg border font-semibold leading-5 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand motion-reduce:transition-none"
        :class="[variants[variant], sizes[size], loading && !$slots.icon && 'relative',
            loading ? 'cursor-wait opacity-90' : 'disabled:cursor-not-allowed disabled:opacity-50']"
        @click="emit('click', $event)"
    >
        <span v-if="$slots.icon" aria-hidden="true" class="inline-flex shrink-0">
            <LoaderCircle v-if="loading" class="motion-safe:animate-spin" />
            <slot v-else name="icon" />
        </span>
        <span v-else-if="loading" aria-hidden="true"
            class="absolute bottom-0.5 left-1/2 w-4 -translate-x-1/2 border-b-[3px] border-dotted border-current motion-safe:animate-pulse" />
        <slot />
    </Button>
</template>
