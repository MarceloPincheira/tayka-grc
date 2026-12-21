<script setup lang="ts">
import { nextTick, onBeforeUnmount, ref, useId, watch } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { ArrowRight, Bell, BellOff, LoaderCircle, X } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import { dateTime, type Notice } from '../types'

const props = defineProps<{ unread: number }>()
const page = usePage()
const id = useId()
const root = ref<HTMLElement>()
const trigger = ref<HTMLButtonElement>()
const panel = ref<HTMLElement>()
const open = ref(false)
const busy = ref(false)
const failed = ref(false)
const count = ref(props.unread)
const messages = ref<Omit<Notice, 'url'>[]>([])
let request: AbortController | undefined

async function load() {
    panel.value?.focus({ preventScroll: true })
    request?.abort()
    const controller = new AbortController()
    request = controller
    busy.value = true
    failed.value = false
    try {
        const response = await fetch('/bandeja/resumen', {
            mode: 'same-origin', credentials: 'same-origin', cache: 'no-store', redirect: 'error',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            signal: controller.signal,
        })
        if (!response.ok) throw new Error()
        const data = await response.json()
        if (controller.signal.aborted) return
        count.value = data.unread
        messages.value = data.messages
    } catch {
        if (!controller.signal.aborted) failed.value = true
    } finally {
        if (!controller.signal.aborted) busy.value = false
    }
}

function dismiss(restoreFocus = false) {
    open.value = false
    request?.abort()
    messages.value = []
    document.removeEventListener('pointerdown', outside)
    document.removeEventListener('focusin', outside)
    if (restoreFocus) trigger.value?.focus()
}
function outside(event: Event) {
    if (event.target instanceof Node && !root.value?.contains(event.target)) dismiss()
}
async function toggle() {
    if (open.value) return dismiss(true)
    open.value = true
    document.addEventListener('pointerdown', outside)
    document.addEventListener('focusin', outside)
    void load()
    await nextTick()
    panel.value?.focus({ preventScroll: true })
}
watch(() => page.props, () => {
    dismiss()
    count.value = props.unread
})
onBeforeUnmount(() => dismiss())
</script>

<template>
    <div ref="root" class="relative shrink-0" @keydown.esc.stop.prevent="dismiss(true)">
        <button ref="trigger" type="button" :aria-label="count ? 'Notificaciones · ' + (count > 99 ? '99+' : count) + ' sin leer' : 'Notificaciones'" :aria-expanded="open"
            :aria-controls="open ? id : undefined"
            class="relative grid size-10 place-items-center rounded-lg text-ink hover:bg-soft aria-expanded:bg-soft aria-expanded:text-brand"
            @click="toggle">
            <Bell :size="20" aria-hidden="true" />
            <span v-if="count" aria-hidden="true" class="absolute -right-1 -top-0.5 min-w-5 rounded-full border-2 border-white bg-brand px-1 text-[10px] leading-4 font-bold tabular-nums text-on-brand">
                {{ count > 99 ? '99+' : count }}
            </span>
        </button>
        <section v-if="open" :id ref="panel" aria-label="Notificaciones recientes" tabindex="-1"
            class="fixed inset-x-3 top-16 z-40 flex max-h-[calc(100dvh-5rem)] flex-col rounded-panel border border-line bg-white text-sm text-ink shadow-xl focus:outline-none sm:absolute sm:inset-x-auto sm:top-full sm:right-0 sm:mt-2 sm:w-96">
            <div class="flex items-center justify-between gap-2 border-b border-line py-3 pr-3 pl-4">
                <h2 class="font-display text-base font-bold">Notificaciones</h2>
                <span class="ml-auto text-xs font-medium tabular-nums text-muted">{{ count }} sin leer</span>
                <button type="button" aria-label="Cerrar avisos" class="grid size-8 shrink-0 place-items-center rounded-lg hover:bg-soft" @click="dismiss(true)">
                    <X :size="17" aria-hidden="true" />
                </button>
            </div>
            <div class="min-h-0 overflow-y-auto overscroll-contain">
                <p v-if="busy" role="status" class="flex items-center justify-center gap-2 p-6 text-muted">
                    <LoaderCircle aria-hidden="true" :size="16" class="motion-safe:animate-spin" />Cargando avisos…
                </p>
                <div v-else-if="failed" class="grid justify-items-center gap-3 p-5 text-center">
                    <p role="alert">No se pudieron cargar los avisos.</p>
                    <TButton variant="secondary" size="sm" @click="load">Reintentar</TButton>
                </div>
                <p v-else-if="!messages.length" role="status" class="flex items-center justify-center gap-2 p-6 text-muted">
                    <BellOff aria-hidden="true" :size="17" />No tienes avisos.
                </p>
                <ul v-else class="divide-y divide-line">
                    <li v-for="notice in messages" :key="notice.id">
                        <Link as="button" method="post" :href="'/bandeja/' + notice.id + '/abrir'" :preserve-state="false"
                            type="button"
                            class="flex w-full items-start gap-3 px-4 py-3 text-left hover:bg-soft focus-visible:-outline-offset-2"
                            @start="dismiss()">
                            <span aria-hidden="true" class="mt-1.5 size-2 shrink-0 rounded-full" :class="!notice.read_at && 'bg-brand'" />
                            <span class="min-w-0">
                                <span class="line-clamp-2 wrap-anywhere" :class="notice.read_at ? 'text-muted' : 'font-semibold'">{{ notice.message }}</span>
                                <span class="mt-1 block text-xs text-muted">
                                    {{ notice.read_at ? 'Leído' : 'Sin leer' }} · {{ dateTime(notice.created_at) }}
                                </span>
                            </span>
                        </Link>
                    </li>
                </ul>
            </div>
            <Link href="/bandeja" class="flex items-center justify-center gap-2 rounded-b-panel border-t border-line py-3 font-semibold text-brand hover:bg-soft" @start="dismiss()">
                Ver más <ArrowRight :size="16" aria-hidden="true" />
            </Link>
        </section>
    </div>
</template>
