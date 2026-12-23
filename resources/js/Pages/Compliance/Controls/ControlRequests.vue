<script setup lang="ts">
import { ChevronRight } from 'lucide-vue-next'
import TStatus from '../../../Design/TStatus.vue'
import { requestAction, requestOwner } from '../Evidence/requestBatches'
import { versionDate } from '../Documents/libraryContent'
import { stateNames, type EvidenceItem } from '../types'

defineProps<{ items: EvidenceItem[], title: string }>()
defineEmits<{ open: [id: number] }>()
</script>

<template>
    <section :aria-label="title" class="grid gap-2">
        <h3>{{ title }}</h3>
        <button v-for="item in items" :key="item.id" type="button" :data-request="item.id" aria-haspopup="dialog"
            class="grid grid-cols-1 gap-2 rounded-lg border border-line p-3 text-left hover:bg-soft focus-visible:outline-2 focus-visible:outline-brand sm:grid-cols-[1fr_auto]"
            @click="$emit('open',item.id)">
            <span class="min-w-0 wrap-anywhere">
                <span class="font-semibold">#{{ item.id }} · {{ item.title }}</span>
                <span class="mt-1 block text-xs text-muted">{{ requestOwner(item) }} · Plazo {{ versionDate(item.due_on) }}</span>
            </span>
            <span class="flex flex-wrap items-center justify-between gap-2 sm:flex-col sm:items-end">
                <TStatus :tone="item.late ? 'danger' : item.status === 'approved' ? 'success' : item.status === 'review' ? 'info' : 'warning'">
                    {{ stateNames[item.status] }}{{ item.late ? ' · Atrasada' : '' }}
                </TStatus>
                <span class="inline-flex items-center gap-1 text-sm font-semibold text-brand">{{ requestAction(item) }}<ChevronRight :size="15" aria-hidden="true"/></span>
            </span>
        </button>
        <slot/>
    </section>
</template>
