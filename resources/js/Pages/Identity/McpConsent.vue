<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head } from '@inertiajs/vue3'
import { ShieldCheck, TriangleAlert } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TStatus from '../../Design/TStatus.vue'
import { describeAccess } from './Profile/mcp'

const props = defineProps<{
    client: 'ChatGPT' | 'Claude'
    redirectHost: string
    account: string
    categories: string[]
    nonce: string
    csrf: string
}>()
const access = computed(() => describeAccess(props.categories))
const sending = ref(false)

function submit(event: SubmitEvent) {
    if (sending.value) event.preventDefault()
    sending.value = true
}
</script>

<template>
    <Head :title="'Conectar ' + client" />
    <div class="@container mx-auto max-w-[1000px]">
        <header class="mb-5 flex flex-wrap items-center gap-3">
            <h1 class="text-[32px] leading-10 font-extrabold">Conectar {{ client }}</h1>
            <TStatus tone="info">Solo lectura</TStatus>
        </header>
        <div class="ds-panel">
            <div class="grid gap-6 @3xl:grid-cols-[2fr_3fr] @3xl:gap-8">
                <section class="min-w-0" aria-labelledby="request-title">
                    <h2 id="request-title" class="ds-title">Solicitud de acceso</h2>
                    <dl class="mt-4 grid gap-3">
                        <div>
                            <dt class="ds-label">Tu cuenta en Tayka GRC</dt>
                            <dd class="mt-1 font-semibold wrap-anywhere">{{ account }}</dd>
                        </div>
                        <div>
                            <dt class="ds-label">Destino al continuar</dt>
                            <dd class="mt-1 font-semibold wrap-anywhere">{{ redirectHost }}</dd>
                        </div>
                    </dl>
                    <p class="mt-5 leading-relaxed">
                        Cada consulta de {{ client }} se limita a tus permisos vigentes.
                        El asistente no podrá modificar registros ni descargar archivos.
                    </p>
                    <div class="mt-4 flex gap-2 rounded-lg bg-warning-soft p-3 text-warning">
                        <TriangleAlert :size="17" class="mt-0.5 shrink-0" aria-hidden="true" />
                        <p>El asistente puede conservar los datos que reciba. Revocar el acceso en
                            <strong>Mi perfil → Conexiones</strong> detiene las consultas futuras.</p>
                    </div>
                </section>
                <section class="min-w-0" aria-labelledby="data-title">
                    <h2 id="data-title" class="ds-title">Datos que podrá recibir {{ client }}</h2>
                    <template v-if="access">
                        <p class="ds-description">Cada resultado incluye los identificadores del registro y de la empresa.</p>
                        <dl class="mt-3 divide-y divide-line">
                            <div v-for="category in access" :key="category.label" class="py-2 last:pb-0">
                                <dt class="font-semibold">{{ category.label }}</dt>
                                <dd class="text-muted">{{ category.fields }}</dd>
                            </div>
                        </dl>
                    </template>
                    <p v-else role="alert" class="mt-3 rounded-lg bg-danger-soft p-3 text-danger">
                        No se pudieron identificar los datos solicitados. Cancela y vuelve a iniciar la conexión.
                    </p>
                </section>
            </div>
            <form method="post" action="/oauth/authorize" :aria-busy="sending"
                class="mt-5 flex flex-wrap justify-end gap-3 border-t border-line pt-5" @submit="submit">
                <input type="hidden" name="_token" :value="csrf">
                <input type="hidden" name="nonce" :value="nonce">
                <TButton type="submit" name="decision" value="deny" variant="secondary">Cancelar</TButton>
                <TButton type="submit" name="decision" value="approve" :disabled="!access">
                    <template #icon><ShieldCheck /></template>Autorizar conexión
                </TButton>
            </form>
        </div>
    </div>
</template>
