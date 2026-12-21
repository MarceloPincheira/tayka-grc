<script setup lang="ts">
import { nextTick, ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { Unplug } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import TStatus from '../../../Design/TStatus.vue'
import WorkDialog from '../../Compliance/Shared/WorkDialog.vue'
import { dateTime } from '../../Workspace/types'
import { describeAccess, type Connection } from './mcp'

defineProps<{ connections: Connection[] }>()
const title = ref<HTMLHeadingElement>()
const selected = ref<Connection>()
const form = useForm({})
const failed = ref(false)

function revokeFailed() {
    failed.value = true
    return false
}

function revoke() {
    if (!selected.value || form.processing) return
    failed.value = false
    form.delete('/perfil/conexiones/' + selected.value.id, {
        preserveScroll: true,
        onSuccess() {
            selected.value = undefined
            void nextTick(() => title.value?.focus())
        },
        onError: revokeFailed,
        onHttpException: revokeFailed,
        onNetworkError: revokeFailed,
    })
}
</script>

<template>
    <section class="ds-panel" aria-labelledby="connections-title">
        <h2 ref="title" id="connections-title" class="ds-title" tabindex="-1">Conexiones de IA</h2>
        <p class="ds-description">Cada asistente solo puede consultar datos de Tayka GRC según tus permisos vigentes.</p>
        <ul v-if="connections.length" class="mt-5 divide-y divide-line border-t border-line">
            <li v-for="connection in connections" :key="connection.id"
                class="flex flex-wrap items-center justify-between gap-4 py-5 last:pb-0">
                <div class="grid min-w-0 gap-2">
                    <div class="flex flex-wrap items-center gap-3">
                        <h3 class="text-base font-bold">{{ connection.client }}</h3>
                        <TStatus tone="info">Solo lectura</TStatus>
                    </div>
                    <p>{{ describeAccess(connection.categories)?.map(item => item.label).join(' · ') ?? 'Categorías no disponibles' }}</p>
                    <dl class="flex flex-wrap gap-x-6 gap-y-2 text-muted">
                        <div>
                            <dt class="ds-label">Conexión autorizada</dt>
                            <dd><time :datetime="connection.created_at">{{ dateTime(connection.created_at) }}</time></dd>
                        </div>
                        <div>
                            <dt class="ds-label">Último uso</dt>
                            <dd>
                                <time v-if="connection.last_used_at" :datetime="connection.last_used_at">{{ dateTime(connection.last_used_at) }}</time>
                                <template v-else>Sin consultas</template>
                            </dd>
                        </div>
                    </dl>
                </div>
                <TButton variant="secondary" aria-haspopup="dialog" :aria-label="'Revocar acceso de ' + connection.client"
                    @click="selected = connection">
                    <template #icon><Unplug /></template>Revocar acceso
                </TButton>
            </li>
        </ul>
        <div v-else class="mt-5 rounded-lg bg-soft p-4">
            <p class="font-semibold">No tienes conexiones activas.</p>
            <p class="ds-description">Si tu organización habilitó la integración, inicia la conexión desde ChatGPT o Claude.
                Podrás revisar los datos solicitados antes de autorizar el acceso.</p>
        </div>
    </section>
    <WorkDialog v-if="selected" :title="'Revocar acceso de ' + selected.client" @close="selected = undefined; failed = false">
        <p>{{ selected.client }} perderá el acceso que autorizaste el {{ dateTime(selected.created_at) }}.
            Puede conservar los datos que ya recibió. Para volver a conectarlo tendrás que autorizarlo de nuevo.</p>
        <p v-if="failed" role="alert" class="mt-3 text-danger">No se pudo confirmar la revocación. Revisa la conexión y vuelve a intentarlo.</p>
        <form method="dialog" class="mt-5 flex flex-wrap justify-end gap-3">
            <TButton type="submit" autofocus variant="secondary" :disabled="form.processing">Cancelar</TButton>
            <TButton variant="danger" :loading="form.processing" @click="revoke">Confirmar revocación</TButton>
        </form>
    </WorkDialog>
</template>
