<script setup lang="ts">
import { Check, Copy } from 'lucide-vue-next'
import { useCopy } from '../../../Design/useCopy'

defineProps<{ value: string; label: string; detail?: string; paper?: boolean }>()
const { copy, copied, failed } = useCopy()
</script>

<template>
    <div class="min-w-0 text-left text-xs leading-5">
        <div class="flex flex-wrap items-center justify-between gap-x-3">
            <div class="min-w-0">
                <span class="font-semibold">{{ label }}</span>
                <span v-if="detail" class="block sm:inline" :class="paper ? 'text-[#425b67]' : 'text-muted'"><span class="hidden sm:inline"> · </span>{{ detail }}</span>
            </div>
            <button type="button" class="inline-flex min-h-8 shrink-0 items-center gap-1.5 rounded-md px-1.5 font-semibold hover:underline focus-visible:outline-2"
                :class="paper ? 'text-[#00675d]' : 'text-brand'" :aria-label="'Copiar ' + label.toLowerCase() + (detail ? ' · ' + detail : '')"
                @click="copy(value)">
                <Check v-if="copied === value" :size="14" aria-hidden="true"/>
                <Copy v-else :size="14" aria-hidden="true"/>
                {{ copied === value ? 'Copiado' : 'Copiar' }}
            </button>
        </div>
        <code class="block select-all break-all text-balance font-mono font-normal tracking-normal">{{ value }}</code>
        <span role="status" :class="failed !== value && 'sr-only'">
            {{ failed === value ? 'Selecciona el hash para copiarlo manualmente.' : copied === value ? 'Hash copiado' : '' }}
        </span>
    </div>
</template>
