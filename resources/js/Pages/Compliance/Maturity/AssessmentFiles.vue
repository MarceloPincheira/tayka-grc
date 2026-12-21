<script setup lang="ts">
import { computed } from 'vue'
import { FileCheck2 } from 'lucide-vue-next'
import DocumentLink from '../Documents/DocumentLink.vue'
import type { Attachment, Cell } from '../types'

const props = defineProps<{
    assessment: Cell['history'][number]
    evidence: Attachment[]
    policies: Attachment[]
    skipListed?: boolean
}>()
const proof = computed(() => props.evidence.find(file => file.id === props.assessment.version_id))
const policy = computed(() => props.policies.find(file => file.id === props.assessment.document_version_id))
const showProof = computed(() => props.assessment.version_id && !(props.skipListed && proof.value))
</script>

<template>
    <div v-if="showProof || assessment.document_version_id" class="flex flex-wrap gap-x-5 gap-y-2">
        <a v-if="showProof" :href="'/evidencias/versiones/'+assessment.version_id">
            <FileCheck2 aria-hidden="true" class="size-4 shrink-0"/>
            <span v-if="proof"><span class="sr-only">Evidencia </span>{{ proof.title }} · v{{ proof.number }}</span>
            <span v-else>Evidencia #{{ assessment.version_id }}</span>
        </a>
        <DocumentLink v-if="assessment.document_version_id" :id="assessment.document_version_id" :previewable="assessment.document_previewable">
            <span v-if="policy"><span class="sr-only">Documento </span>{{ policy.title }} · v{{ policy.number }}</span>
            <span v-else>Versión documental #{{ assessment.document_version_id }}</span>
        </DocumentLink>
    </div>
</template>
