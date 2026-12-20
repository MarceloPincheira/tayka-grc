<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3'
import { Bell, CheckCheck, ArrowUpRight } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import PageTitle from './PageTitle.vue'
import Pager from './Pager.vue'
import { dateTime, type Notice, type Pagination } from './types'
defineProps<{ messages: Pagination<Notice>; unread: boolean }>()
</script>
<template>
    <PageTitle title="Bandeja" description="Solicitudes, decisiones y recordatorios de tus actividades.">
        <Link class="rounded-lg border border-line bg-white px-4 py-2 font-semibold text-brand" :href="unread?'/bandeja':'/bandeja?unread=1'">{{ unread?'Ver todos':'Solo sin leer' }}</Link>
    </PageTitle>
    <section class="ds-panel">
        <p v-if="!messages.data.length" class="py-8 text-center text-muted">No tienes avisos {{ unread?'sin leer':'' }}.</p>
        <ul class="divide-y divide-line">
            <li v-for="m in messages.data" :key="m.id" class="flex flex-wrap items-center gap-4 py-4">
                <Bell :size="18" :class="m.read_at?'text-muted':'text-brand'" aria-hidden="true"/>
                <div class="min-w-40 flex-1 wrap-anywhere" :class="m.read_at?'text-muted':'font-semibold'">
                    <Link as="button" method="post" :href="'/bandeja/'+m.id+'/abrir'" :preserve-state="false"
                        class="w-full text-left hover:text-brand hover:underline">
                        {{ m.message }} <ArrowUpRight v-if="m.url" :size="14" class="inline" aria-hidden="true" />
                    </Link>
                    <p class="mt-1 text-xs font-normal text-muted">{{ dateTime(m.created_at) }} · {{ m.read_at ? 'Leído' : 'Sin leer' }}</p>
                </div>
                <TButton v-if="!m.read_at" variant="secondary" size="sm" @click="router.post('/bandeja/'+m.id, {}, {preserveScroll:true})"><template #icon><CheckCheck/></template>Marcar leído</TButton>
            </li>
        </ul>
        <Pager :page="messages"/>
    </section>
</template>
