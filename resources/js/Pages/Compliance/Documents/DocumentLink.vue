<script setup lang="ts">
import { ref } from 'vue'
import { BookOpen, Download } from 'lucide-vue-next'
import DocumentReader from './DocumentReader.vue'
import WorkDialog from '../Shared/WorkDialog.vue'

defineOptions({ inheritAttrs: false })
withDefaults(defineProps<{ id: number; previewable: boolean; allowDownload?: boolean; allowExport?: boolean }>(), { allowDownload: true, allowExport: true })
const open = ref(false)
const title = ref('')
</script>

<template>
    <component :is="previewable ? 'button' : 'a'" v-bind="$attrs"
        :type="previewable ? 'button' : undefined" :href="previewable ? undefined : '/evidencias/versiones/' + id"
        :aria-haspopup="previewable ? 'dialog' : undefined" :data-preview-version="previewable ? id : undefined"
        class="inline-flex max-w-full items-center gap-1.5 text-left font-semibold text-brand hover:underline"
        @click="open = previewable">
        <component :is="previewable ? BookOpen : Download" aria-hidden="true" class="size-4 shrink-0"/>
        <span class="[overflow-wrap:anywhere]"><slot/></span>
    </component>
    <Teleport v-if="open && previewable" to="body">
        <WorkDialog reading :key="id" :title="title || 'Vista del documento'" @close="open=false; title=''">
            <DocumentReader :id :allow-download :allow-export @title="title=$event"/>
        </WorkDialog>
    </Teleport>
</template>
