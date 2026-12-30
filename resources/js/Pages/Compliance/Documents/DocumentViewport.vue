<script setup lang="ts">
import { computed, ref, useId } from 'vue'
import { Maximize2, Minimize2 } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'

const props = defineProps<{ collapsible?: boolean; startExpanded?: boolean; padded?: boolean }>()
const contentId = useId()
const expanded = ref(props.startExpanded)
const constrained = computed(() => props.collapsible && !expanded.value)
</script>

<template>
    <div v-if="collapsible" class="flex flex-wrap items-center justify-between gap-2">
        <h3 class="text-sm font-semibold">Vista previa</h3>
        <TButton variant="secondary" size="sm" :aria-controls="contentId" :aria-expanded="expanded"
            @click="expanded = !expanded">
            <template #icon><Minimize2 v-if="expanded"/><Maximize2 v-else/></template>
            {{ expanded ? 'Reducir vista' : 'Ampliar vista' }}
        </TButton>
    </div>
    <div :id="contentId" data-document-preview :role="collapsible ? 'region' : undefined"
        :aria-label="collapsible ? 'Vista previa del documento' : undefined" :tabindex="constrained ? 0 : undefined"
        class="min-w-0 rounded-xl border border-line bg-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand"
        :class="{
            'max-h-[var(--reader-height,45dvh)] overflow-y-auto overscroll-contain': constrained,
            'px-5 py-6 sm:px-10': padded,
        }">
        <slot :constrained/>
    </div>
</template>
