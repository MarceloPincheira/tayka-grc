<script setup lang="ts">
import { computed, nextTick, ref, useId } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import { ArrowRight, CheckCheck, Info } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import { dateTime, type Notice } from '../types'
import { noticeRow } from './notices'

const props = defineProps<{ messages: Notice[]; compact?: boolean }>()
const emit = defineEmits<{ empty: []; dismiss: [restoreFocus: boolean] }>()
const rows = computed(() => props.messages.map(noticeRow))
const list = ref<HTMLUListElement>()
const reading = ref<number>()
const messagePrefix = useId() + '-notice-'

function markRead(index: number) {
    const row = rows.value[index]
    if (!row.readUrl || reading.value !== undefined) return
    reading.value = row.id
    router.post(row.readUrl, {}, {
        preserveScroll: true,
        onStart: () => emit('dismiss', true),
        onFinish: async () => {
            reading.value = undefined
            await nextTick()
            const next = list.value?.children[Math.min(index, rows.value.length - 1)]
            if (next instanceof HTMLElement) (next.querySelector('button') ?? next).focus()
            else emit('empty')
        },
    })
}
</script>

<template>
    <ul v-if="rows.length" ref="list" class="divide-y divide-line">
        <li
            v-for="(row, index) in rows"
            :key="row.id"
            tabindex="-1"
            class="flex min-w-0 items-start gap-2.5 py-3 focus-visible:-outline-offset-2"
            :class="[compact ? 'px-4' : 'px-2 sm:px-3', row.readUrl && !compact && 'bg-teal-50/50']"
        >
            <span aria-hidden="true" class="mt-1.5 size-2 shrink-0 rounded-full" :class="row.readUrl && 'bg-brand'" />
            <div class="grid min-w-0 flex-1 items-center gap-x-4 gap-y-1" :class="!compact && 'md:grid-cols-[minmax(0,1fr)_auto]'">
                <Link
                    v-if="row.open"
                    as="button"
                    type="button"
                    method="post"
                    :href="row.open.href"
                    :preserve-state="false"
                    class="group grid min-w-0 gap-1 text-left wrap-anywhere"
                    @start="emit('dismiss', false)"
                >
                    <span :id="messagePrefix + row.id" :class="[compact && 'line-clamp-2', row.readUrl ? 'font-semibold' : 'text-muted']">{{ row.message }}</span>
                    <span class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand group-hover:underline">
                        {{ row.open.label }} <ArrowRight :size="15" aria-hidden="true" class="shrink-0" />
                    </span>
                </Link>
                <div v-else class="grid min-w-0 gap-1 wrap-anywhere">
                    <p :id="messagePrefix + row.id" :class="row.readUrl ? 'font-semibold' : 'text-muted'">{{ row.message }}</p>
                    <p class="flex items-start gap-1.5 text-sm text-muted">
                        <Info :size="15" aria-hidden="true" class="mt-0.5 shrink-0" /> {{ row.hint }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1" :class="!compact && 'md:w-80'">
                    <p class="text-xs leading-5 text-muted">
                        <span :class="row.readUrl && 'font-semibold text-brand'">{{ row.readUrl ? 'Sin leer' : 'Leído' }}</span>
                        · {{ dateTime(row.created_at) }}
                    </p>
                    <TButton
                        v-if="row.readUrl"
                        :variant="compact ? 'ghost' : 'secondary'"
                        size="sm"
                        :aria-describedby="messagePrefix + row.id"
                        :loading="reading === row.id"
                        :disabled="reading !== undefined"
                        @click="markRead(index)"
                    >
                        <template #icon><CheckCheck /></template>
                        Marcar leído
                    </TButton>
                </div>
            </div>
        </li>
    </ul>
</template>
