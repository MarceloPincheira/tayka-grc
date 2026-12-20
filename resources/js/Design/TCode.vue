<script setup lang="ts">
import { Check, CodeXml, Copy } from 'lucide-vue-next'
import { useCopy } from './useCopy'

defineProps<{ code: string }>()
const { copy, copied, failed } = useCopy()
</script>

<template>
    <div class="mt-5 overflow-hidden rounded-xl bg-ink text-white">
        <div class="flex items-center gap-2 border-b border-white/15 px-4 py-2 text-xs font-medium">
            <CodeXml :size="16" aria-hidden="true" /> Vue
            <button class="ml-auto flex items-center gap-2 rounded-md px-2 py-2 hover:bg-white/10 focus-visible:outline-mint"
                    type="button" aria-live="polite" @click="copy(code)">
                <Check v-if="copied === code" :size="15" aria-hidden="true"/>
                <Copy v-else :size="15" aria-hidden="true"/>
                {{ failed ? 'Selecciona el código para copiarlo' : copied === code ? 'Copiado' : 'Copiar código' }}
            </button>
        </div>
        <pre tabindex="0" aria-label="Código del ejemplo" class="overflow-x-auto p-4 text-[13px] leading-6 text-teal-100 focus-visible:-outline-offset-4 focus-visible:outline-mint"><code>{{ code }}</code></pre>
    </div>
</template>
