<script setup lang="ts">
import { Download } from 'lucide-vue-next'
import { documentPeriod } from '../Documents/libraryContent'
import { stateNames, type DocumentVersion } from '../types'

defineProps<{ version: DocumentVersion }>()
</script>

<template>
    <div class="mt-3 border-t border-line pt-3">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a v-if="!version.damaged_at" :href="'/evidencias/versiones/'+version.id"><Download :size="16" aria-hidden="true"/>Versión {{version.number}}</a>
            <span v-else class="text-danger">Versión {{version.number}} dañada</span>
            <span class="ds-label">{{stateNames[version.status]}} · {{ documentPeriod(version.valid_from, version.valid_until) }}</span>
        </div>
        <p v-if="version.comment" class="mt-2 whitespace-pre-line">{{version.comment}}</p>
    </div>
</template>
