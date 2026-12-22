<script setup lang="ts">
import { ref } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { Inbox as InboxIcon } from 'lucide-vue-next'
import NoticeList from './Shared/NoticeList.vue'
import PageTitle from './Shared/PageTitle.vue'
import Pager from './Shared/Pager.vue'
import type { Notice, Pagination } from './types'
const page = usePage()
defineProps<{ messages: Pagination<Notice>; unread: boolean }>()
const empty = ref<HTMLElement>()
</script>
<template>
    <PageTitle title="Bandeja" description="La flecha abre el registro para que revises el siguiente paso. «Marcar leído» solo cambia el estado del aviso."/>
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
        <NoticeList :messages="messages.data" @empty="empty?.focus()" />
        <Pager :page="messages"/>
    </section>
</template>
