<script setup lang="ts">
import { nextTick, ref } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import { Inbox as InboxIcon, CheckCheck, ArrowUpRight } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import PageTitle from './Shared/PageTitle.vue'
import Pager from './Shared/Pager.vue'
import { dateTime, type Notice, type Pagination } from './types'
const page = usePage()
const props = defineProps<{ messages: Pagination<Notice>; unread: boolean }>()
const reading = ref<number>()
const list = ref<HTMLUListElement>()
const empty = ref<HTMLElement>()

function markRead(id: number) {
    if (reading.value !== undefined) return
    const index = props.messages.data.findIndex(item => item.id === id)
    reading.value = id
    router.post('/bandeja/' + id, {}, {
        preserveScroll: true,
        onFinish: async () => {
            reading.value = undefined
            await nextTick()
            const next = Math.min(index, props.messages.data.length - 1)
            const message = list.value?.children[next]?.querySelector<HTMLElement>('button, [data-read]')
            if (message) message.focus()
            else empty.value?.focus()
        },
    })
}
</script>
<template>
    <PageTitle title="Bandeja" :description="unread ? 'Avisos pendientes de lectura. Al abrir uno irás al registro de origen.' : 'Abre un aviso para marcarlo como leído y consultar su origen.'"/>
    <section class="ds-panel">
        <nav aria-label="Filtrar avisos" class="flex gap-5 border-b border-line">
            <Link href="/bandeja" :aria-current="!unread?'page':undefined"
                class="border-b-2 border-transparent px-1 pb-3 font-semibold text-muted hover:text-ink aria-[current=page]:border-brand aria-[current=page]:text-brand">Todos</Link>
            <Link href="/bandeja?unread=1" :aria-current="unread?'page':undefined"
                class="flex items-center gap-2 border-b-2 border-transparent px-1 pb-3 font-semibold text-muted hover:text-ink aria-[current=page]:border-brand aria-[current=page]:text-brand">
                Sin leer <span class="rounded-full bg-teal-50 px-2 text-xs leading-5 text-brand">{{ (page.props.auth as {unread:number}).unread }}</span>
            </Link>
        </nav>
        <div v-if="!messages.data.length" class="grid justify-items-center gap-2 py-8 text-center">
            <InboxIcon class="text-muted" aria-hidden="true"/>
            <h2 ref="empty" tabindex="-1" class="ds-title">{{ messages.prev_page_url ? 'No hay más avisos en esta página' : unread?'No tienes avisos sin leer':'No hay avisos en esta página' }}</h2>
            <Link v-if="unread" href="/bandeja" class="font-semibold text-brand">Ver todos los avisos</Link>
        </div>
        <ul ref="list" class="divide-y divide-line">
            <li v-for="m in messages.data" :key="m.id" class="flex flex-wrap items-center gap-3 px-3 py-3 hover:bg-soft" :class="!m.read_at && 'bg-teal-50/50'">
                <span class="size-2 shrink-0 rounded-full" :class="!m.read_at && 'bg-brand'" aria-hidden="true"/>
                <div class="min-w-40 flex-1 wrap-anywhere md:grid md:grid-cols-[minmax(0,1fr)_11rem] md:items-center md:gap-5" :class="m.read_at?'text-muted':'font-semibold'">
                    <Link v-if="m.url" as="button" method="post" :href="'/bandeja/'+m.id+'/abrir'" :preserve-state="false"
                        class="w-full text-left hover:text-brand hover:underline">
                        {{ m.message }} <ArrowUpRight :size="14" class="inline" aria-hidden="true" />
                    </Link>
                    <button v-else-if="!m.read_at" type="button" :disabled="reading!==undefined"
                        class="w-full text-left hover:text-brand hover:underline" @click="markRead(m.id)">{{ m.message }}</button>
                    <span v-else tabindex="-1" data-read>{{ m.message }}</span>
                    <p class="mt-1 text-xs font-normal text-muted md:mt-0">{{ dateTime(m.created_at) }}
                        <span class="block" :class="!m.read_at && 'font-semibold text-brand'">{{ m.read_at ? 'Leído' : 'Sin leer' }}</span>
                    </p>
                </div>
                <div class="ml-5 empty:max-md:hidden md:ml-0 md:w-36 md:text-right"><TButton v-if="!m.read_at" variant="secondary" size="sm" :loading="reading===m.id" :disabled="reading!==undefined" @click="markRead(m.id)"><template #icon><CheckCheck/></template>Marcar leído</TButton></div>
            </li>
        </ul>
        <Pager :page="messages"/>
    </section>
</template>
