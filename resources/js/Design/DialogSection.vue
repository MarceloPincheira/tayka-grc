<script setup lang="ts">
import { nextTick, ref, shallowRef } from 'vue'
import { Send, Trash2, X } from 'lucide-vue-next'
import TButton from './TButton.vue'
import TCode from './TCode.vue'
import TStatus from './TStatus.vue'

const actions = [
    {
        type: 'Confirmación',
        variant: 'primary',
        icon: Send,
        action: 'Enviar a revisión',
        hint: 'Identifica el documento y quién lo recibirá.',
        title: '¿Enviar el informe a revisión?',
        description: 'Ana Soto recibirá el informe «Revisión de accesos» y podrá solicitar correcciones.',
        result: 'Informe enviado',
        message: '«Revisión de accesos» quedó pendiente de revisión por Ana Soto.',
    },
    {
        type: 'Acción destructiva',
        variant: 'danger',
        icon: Trash2,
        action: 'Eliminar borrador',
        hint: 'Explica qué se perderá y deja el foco en Cancelar.',
        title: '¿Eliminar el borrador?',
        description: 'Se eliminará el borrador «Plan de remediación». Esta acción no se puede deshacer.',
        result: 'Borrador eliminado',
        message: '«Plan de remediación» se eliminó de la lista de borradores.',
    },
] as const

type Action = typeof actions[number]
const selected = shallowRef<Action>(actions[0])
const notice = shallowRef<Action>()
const dialog = ref<HTMLDialogElement>()
let trigger: HTMLElement | undefined

async function open(action: Action, event: MouseEvent) {
    if (!(event.currentTarget instanceof HTMLElement)) return
    trigger = event.currentTarget
    trigger.focus()
    selected.value = action
    await nextTick()
    dialog.value?.showModal()
}

function confirm() {
    dialog.value?.close()
    notice.value = selected.value
}

function dismiss() {
    notice.value = undefined
    trigger?.focus()
}

const example = `<TButton variant="danger" aria-haspopup="dialog" @click="dialog.showModal()">
    Eliminar borrador
</TButton>
<dialog ref="dialog" class="ds-dialog m-auto" aria-labelledby="title" aria-describedby="detail">
    <div class="ds-dialog-header">
        <h3 id="title">¿Eliminar el borrador?</h3>
        <TButton variant="ghost" aria-label="Cerrar diálogo" @click="dialog.close()">
            <X aria-hidden="true" />
        </TButton>
    </div>
    <div class="ds-dialog-body">
        <p id="detail">Esta acción no se puede deshacer.</p>
        <TButton variant="secondary" autofocus @click="dialog.close()">Cancelar</TButton>
        <TButton variant="danger" @click="confirm">Eliminar borrador</TButton>
    </div>
</dialog>
<p role="status">{{ message }}</p>`
</script>

<template>
    <div class="grid min-w-0 gap-5">
        <section class="ds-panel @container">
            <h2 class="ds-title">Confirmar una acción</h2>
            <p class="ds-description">Prueba cada diálogo con datos ficticios. Puedes cancelar con Escape. Los cambios solo se simulan aquí.</p>
            <div class="mt-5 grid gap-4 @2xl:grid-cols-2">
                <article v-for="item in actions" :key="item.variant" class="flex flex-col items-start rounded-xl border border-line bg-soft p-4 sm:p-5">
                    <h3 class="font-display text-base font-bold">{{ item.type }}</h3>
                    <p class="ds-description mb-5 grow">{{ item.hint }}</p>
                    <TButton :variant="item.variant" aria-haspopup="dialog" @click="open(item, $event)">
                        <template #icon><component :is="item.icon" /></template>
                        {{ item.action }}
                    </TButton>
                </article>
            </div>
        </section>

        <section class="ds-panel min-w-0" aria-labelledby="notification-title">
            <h2 id="notification-title" class="ds-title">Notificación de resultado</h2>
            <p class="ds-description">El mensaje permanece visible hasta que lo cierres o confirmes otra acción.</p>
            <div class="mt-4 flex items-start gap-2 rounded-xl border border-line p-4">
                <div class="grow" role="status" aria-atomic="true">
                    <template v-if="notice">
                        <TStatus tone="success">{{ notice.result }}</TStatus>
                        <p class="mt-2 text-[13px] leading-5">{{ notice.message }}</p>
                    </template>
                    <template v-else>
                        <TStatus tone="info">Vista previa</TStatus>
                        <p class="mt-2 text-[13px] leading-5 text-muted">Confirma una acción para ver aquí su resultado.</p>
                    </template>
                </div>
                <TButton v-if="notice" variant="ghost" size="sm" aria-label="Cerrar notificación" @click="dismiss">
                    <X aria-hidden="true" />
                </TButton>
            </div>
            <TCode :code="example" />
        </section>

        <dialog ref="dialog" aria-labelledby="confirmation-title" aria-describedby="confirmation-detail"
                class="ds-dialog m-auto max-h-[90dvh] w-[min(28rem,100%_-_2rem)] rounded-2xl bg-white text-ink shadow-xl backdrop:bg-inverse/45">
            <div class="ds-dialog-header pb-0">
                <div class="flex items-center gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl" :class="selected.variant === 'danger' ? 'bg-danger-soft text-danger' : 'bg-success-soft text-brand'">
                        <component :is="selected.icon" :size="20" aria-hidden="true" />
                    </span>
                    <h3 id="confirmation-title" class="ds-title">{{ selected.title }}</h3>
                </div>
                <TButton variant="ghost" aria-label="Cerrar diálogo" @click="dialog?.close()">
                    <X aria-hidden="true" />
                </TButton>
            </div>
            <div class="ds-dialog-body">
                <p id="confirmation-detail" class="ds-description">{{ selected.description }}</p>
                <div class="mt-6 flex flex-wrap justify-end gap-2">
                    <TButton variant="secondary" autofocus @click="dialog?.close()">Cancelar</TButton>
                    <TButton :variant="selected.variant" @click="confirm">{{ selected.action }}</TButton>
                </div>
            </div>
        </dialog>
    </div>
</template>
