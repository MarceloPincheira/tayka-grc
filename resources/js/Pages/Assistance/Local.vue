<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { Link, router, useForm, usePage } from '@inertiajs/vue3'
import { Fingerprint, LockKeyhole, PlugZap } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TStatus from '../../Design/TStatus.vue'
import PageTitle from '../Workspace/Shared/PageTitle.vue'
import ConnectionSummary from './Local/ConnectionSummary.vue'
import ConnectorSetup from './Local/ConnectorSetup.vue'
import ShareFragment from './Local/ShareFragment.vue'
import { canReceive, client, fragmentUrl, sourceFromLink, sourceNames, validFragment, type Client, type ChatGptWeb, type ContentPermission, type LocalConnection } from './helpers'

type Grants = { operations: string[]; classes: string[] }
type Rule = Grants & { account: number; client: Client }
type Proposal = {
    id: number
    company: number
    revision: string
    client: Client
    target: number | null
    writable: boolean
    pending: string[]
    sources: { id: number; type: string; version: string; fragment: string }[]
    suggestion: { name?: string; owner_position_id?: number }
    owner?: string
    before: { name?: string; owner_position_id?: number }
}
const props = defineProps<
    Grants & {
        admin: boolean
        chatgptWeb: ChatGptWeb
        accounts: { id: number; name: string }[]
        rules: Rule[]
        destination: string
        pending: null | (Grants & { code: string; client: Client; destination: string })
        connections: (Grants & LocalConnection & ContentPermission)[]
        fragments: { id: number; session_id: number }[]
        proposals: Proposal[]
        campaign: { id: number; name: string } | null
        preview: {
            id: number
            connection: number
            type: string
            client: Client
            destination: string
            version: string
            classification: string
            text: string
            revision: string
        } | null
    }
>()
const names: Record<string, string> = {
    read: 'Consultar metadatos',
    content: 'Recibir fragmentos autorizados',
    propose: 'Preparar propuestas',
    write: 'Aplicar cambios de procesos tras confirmación humana',
    public: 'Pública',
    internal: 'Interna',
    confidential: 'Confidencial',
    restricted: 'Restringida',
    ...sourceNames,
}
const route = '/asistencia-local'
const rule = useForm<Rule>({ account: 0, client: 'code', operations: [], classes: [] })
const consent = useForm({
    code: props.pending?.code ?? '',
    operations: [] as string[],
    classes: [] as string[],
    accept: false,
})
const share = useForm({
    connection: props.preview?.connection ?? 0,
    type: props.preview?.type ?? '',
    id: props.preview?.id ?? 0,
    revision: props.preview?.revision ?? '',
    fragment: '',
    accept: false,
})
const revoke = ref(0)
const editing = ref(0)
const edit = reactive({ name: '', owner_position_id: '' })
const notice = ref('')
const page = usePage()
const sourceId = computed(() => sourceFromLink(page.url))
const available = computed(() => {
    const type = props.campaign ? 'training' : sourceId.value ? 'source' : undefined
    return props.connections.filter(item => canReceive(item, type))
})
function loadRule() {
    notice.value = ''
    const saved = props.rules.find((item) => item.account === rule.account && item.client === rule.client)
    rule.operations = [...(saved?.operations ?? [])]
    rule.classes = [...(saved?.classes ?? [])]
}
function start(p: Proposal) {
    editing.value = p.id
    edit.name = p.suggestion.name ?? ''
    edit.owner_position_id = String(p.suggestion.owner_position_id ?? '')
}
function decide(p: Proposal, action: string) {
    router.post(
        route + '/propuestas/' + p.id,
        { action, revision: p.revision, ...(action === 'edit' ? edit : {}) },
        {
            onSuccess: () => {
                editing.value = 0
                notice.value = action === 'confirm' ? 'Cambio aplicado al proceso.' : 'Revisión guardada.'
            },
            onHttpException: () => {
                notice.value = 'La propuesta o tus permisos cambiaron. Actualiza la página antes de volver a decidir.'
                return false
            },
        }
    )
}
</script>

<template>
    <PageTitle title="Asistencia local" description="Conecta tu aplicación a Tayka GRC y elige qué información compartir.">
        <Link href="/perfil?tab=conexiones" class="font-semibold text-brand">Volver a Mi perfil</Link>
    </PageTitle>
    <div class="grid min-w-0 gap-5 wrap-anywhere">
        <div class="flex items-start gap-3 rounded-xl border border-line bg-soft p-4">
            <LockKeyhole class="shrink-0 text-brand" aria-hidden="true" />
            <p>
                Aunque la conexión sea local, el proveedor del modelo puede recibir y procesar los datos que compartas.
                Verifica tu servidor
                <strong>{{ destination }}</strong>
                y autoriza solo las operaciones necesarias.
            </p>
        </div>
        <p v-if="notice" role="status" class="font-semibold">{{ notice }}</p>
        <ConnectorSetup
            :destination="destination"
            :web="chatgptWeb"
            :expanded="!pending && !preview && !connections.length"
        />
        <section v-if="pending" class="ds-panel grid gap-4">
            <h2 class="ds-title">Autorizar {{ client[pending.client] }}</h2>
            <p>
                Solo continúa si acabas de iniciar esta conexión en tu equipo. El acceso a {{ pending.destination }} vence en
                30 días. Podrás revocarlo aquí.
            </p>
            <p v-if="!pending.operations.length || !pending.classes.length" role="alert">
                El oficial debe habilitar la cuenta y las clasificaciones antes de conectar.
            </p>
            <div class="grid gap-4 sm:grid-cols-2">
                <fieldset v-for="key in ['operations', 'classes'] as const" :key="key" class="grid content-start gap-2">
                    <legend class="mb-2 font-bold">{{ key === 'operations' ? 'Operaciones' : 'Clasificaciones' }}</legend>
                    <label v-for="item in pending[key]" :key="item" class="flex items-center gap-2">
                        <input v-model="consent[key]" type="checkbox" :value="item" />
                        {{ names[item] }}
                    </label>
                </fieldset>
            </div>
            <p class="ds-description">
                Los registros sin clasificación explícita se tratan como restringidos. Cada envío de texto requiere otra
                autorización.
            </p>
            <div class="flex flex-wrap gap-3">
                <TButton
                    variant="secondary"
                    @click="consent.accept = false; consent.post(route + '/autorizar')"
                >
                    Cancelar solicitud
                </TButton>
                <TButton
                    :disabled="!consent.operations.length || !consent.classes.length"
                    :loading="consent.processing"
                    @click="consent.accept = true; consent.post(route + '/autorizar')"
                >
                    Autorizar selección
                </TButton>
            </div>
        </section>
        <section v-if="preview" class="ds-panel grid gap-4">
            <h2 class="ds-title">Revisar envío a {{ client[preview.client] }}</h2>
            <p class="ds-description">Aún no se ha enviado nada. Comprueba el destino y elige solo el texto necesario.</p>
            <p>
                Conexión #{{ preview.connection }} · {{ preview.destination }} · {{ names[preview.type] }} #{{ preview.id }} · Versión {{ preview.version }} ·
                {{ names[preview.classification] }}
            </p>
            <pre class="max-h-64 overflow-auto rounded-lg bg-soft p-4 font-sans whitespace-pre-wrap">{{
                preview.text || 'No hay texto legible.'
            }}</pre>
            <label class="grid gap-2">
                Copia solo el fragmento que quieres enviar
                <textarea
                    v-model="share.fragment"
                    class="ds-input"
                    rows="4"
                    maxlength="4000"
                    @input="share.accept = false"
                />
            </label>
            <p v-if="share.fragment && !validFragment(preview.text, share.fragment)" role="alert">
                Copia un fragmento exacto, sin espacios adicionales al inicio o al final.
            </p>
            <label class="flex items-center gap-2">
                <input v-model="share.accept" type="checkbox" />
                Autorizo un envío de este fragmento a {{ client[preview.client] }} durante los próximos 15 minutos.
            </label>
            <div class="flex flex-wrap items-center gap-3">
                <Link class="font-semibold text-brand" :href="fragmentUrl(preview.type, preview.id)">Cancelar</Link>
                <TButton
                    :disabled="!share.accept || !validFragment(preview.text, share.fragment)"
                    :loading="share.processing"
                    @click="share.post(route + '/compartir', { preserveState: false })"
                >
                    Autorizar envío
                </TButton>
            </div>
        </section>
        <section class="ds-panel grid gap-4">
            <h2 class="ds-title flex items-center gap-2">
                <PlugZap aria-hidden="true" />
                Mis conexiones
            </h2>
            <p v-if="!connections.length" class="ds-description">
                No tienes conexiones locales activas. Elige tu aplicación en «Instalar el conector» y autoriza el acceso desde el navegador.
            </p>
            <p v-else-if="connections.some(item => item.connected)" class="ds-description">
                Vuelve a tu aplicación y pídele que use Tayka GRC. Puedes usar una conexión activa sin compartir fragmentos.
            </p>
            <div
                v-for="item in connections"
                :key="item.id"
                class="flex flex-wrap items-start justify-between gap-3 border-t border-line pt-4"
            >
                <div class="grid min-w-0 flex-1 basis-96 gap-2">
                    <ConnectionSummary :connection="item" heading="h3"/>
                    <p v-if="!item.connected">
                        Mantén abierta tu aplicación. Tiene cinco minutos desde el inicio de la solicitud para conectarse.
                        Si el plazo vence, reinicia el servidor MCP en tu aplicación para volver a intentarlo.
                    </p>
                    <TButton v-if="!item.connected" class="justify-self-start" size="sm" variant="secondary"
                        @click="router.reload({ only: ['connections'] })">Actualizar estado</TButton>
                    <dl class="grid gap-1 text-sm">
                        <div class="flex flex-wrap gap-x-2">
                            <dt class="font-semibold">Autorizaste</dt>
                            <dd>{{ item.operations.map((key) => names[key]).join(' · ') }}</dd>
                        </div>
                        <div class="flex flex-wrap gap-x-2">
                            <dt class="font-semibold">Clasificaciones</dt>
                            <dd>{{ item.classes.map((key) => names[key]).join(' · ') }}</dd>
                        </div>
                    </dl>
                </div>
                <TButton v-if="revoke !== item.id" variant="secondary" @click="revoke = item.id">Revocar</TButton>
                <div v-else class="flex flex-wrap gap-2">
                    <TButton variant="ghost" @click="revoke = 0">Cancelar</TButton>
                    <TButton variant="danger" @click="router.delete(route + '/' + item.id)">Confirmar revocación</TButton>
                </div>
            </div>
        </section>
        <ShareFragment v-if="available.length && !preview" :campaign="campaign" :source-id="sourceId"
            :destinations="available" @review="router.get(route, $event)" />
        <section v-else-if="sourceId" id="compartir" class="ds-panel">
            <h2 class="ds-title">Archivo de incorporación #{{ sourceId }}</h2>
            <p class="ds-description">
                Para revisar el texto necesitas una conexión activa con permiso para recibir fragmentos de clasificación restringida.
                Puedes seguir trabajando en el lote sin compartir nada.
            </p>
        </section>
        <section v-else-if="campaign" id="compartir" class="ds-panel">
            <h2 class="ds-title">Preparar preguntas para {{ campaign.name }}</h2>
            <p class="ds-description">Para revisar el material necesitas una conexión activa con permiso para recibir fragmentos de clasificación restringida. También puedes escribir las preguntas directamente en Capacitación.</p>
        </section>
        <section v-if="fragments.length" class="ds-panel grid gap-4">
            <h2 class="ds-title">Envíos autorizados pendientes</h2>
            <div v-for="item in fragments" :key="item.id" class="flex flex-wrap items-center justify-between gap-3">
                <p>
                    Conexión #{{ item.session_id }} · Pide a la aplicación que use «recibir» con el número de envío
                    <strong>{{ item.id }}</strong>.
                </p>
                <TButton variant="secondary" @click="router.delete(route + '/fragmentos/' + item.id)">
                    Cancelar envío
                </TButton>
            </div>
        </section>
        <section class="ds-panel grid gap-4">
            <h2 class="ds-title">Propuestas de procesos</h2>
            <p v-if="!proposals.length" class="ds-description">
                No tienes propuestas pendientes. Las sugerencias de documentos, respuestas e informes se revisan en su
                módulo.
            </p>
            <article v-for="p in proposals" :key="p.id" class="grid gap-3 border-t border-line pt-4">
                <h3 class="font-bold">
                    {{ client[p.client] }} · Empresa #{{ p.company }} ·
                    {{ p.target ? 'Modificar proceso #' + p.target : 'Crear proceso' }}
                </h3>
                <blockquote v-for="source in p.sources" :key="source.id" class="border-l-4 border-line pl-3">
                    {{ names[source.type] }} #{{ source.id }} · {{ source.version }}
                    <br />
                    {{ source.fragment }}
                </blockquote>
                <p>
                    Nombre actual · {{ p.before.name || 'Sin registrar' }} · Cargo
                    {{ p.before.owner_position_id || 'Sin asignar' }}
                </p>
                <p>
                    Propuesta · {{ p.suggestion.name || 'Pendiente' }} · Cargo
                    {{ p.suggestion.owner_position_id || 'Pendiente' }}
                    <span v-if="p.owner"> · {{ p.owner }}</span>
                </p>
                <TStatus v-for="reason in p.pending" :key="reason" tone="warning">{{ reason }}</TStatus>
                <form v-if="editing === p.id" class="flex flex-wrap items-end gap-2" @submit.prevent="decide(p, 'edit')">
                    <label class="grid gap-1">
                        Nombre
                        <input v-model="edit.name" required class="ds-input" />
                    </label>
                    <label class="grid gap-1">
                        ID del cargo
                        <input v-model="edit.owner_position_id" type="number" min="1" required class="ds-input" />
                    </label>
                    <TButton type="submit">Guardar corrección</TButton>
                    <TButton variant="ghost" @click="editing = 0">Cancelar</TButton>
                </form>
                <div v-else class="flex flex-wrap items-center gap-2">
                    <TButton variant="secondary" @click="start(p)">Corregir</TButton>
                    <TButton variant="ghost" @click="decide(p, 'discard')">Descartar</TButton>
                    <TButton v-if="p.writable" :disabled="!!p.pending.length" @click="decide(p, 'confirm')">
                        Confirmar y aplicar al proceso
                    </TButton>
                    <p v-else class="text-muted">La conexión carece de permiso de escritura.</p>
                </div>
            </article>
        </section>
        <details v-if="admin" class="ds-panel">
            <summary class="ds-title cursor-pointer">
                <span>Administrar permisos locales</span>
                <span class="ds-description block font-normal">Permisos máximos por cuenta y aplicación</span>
            </summary>
            <p class="mt-4 text-sm">
                Define qué puede autorizar cada persona. Guardar permisos no crea una conexión.
                El titular debe iniciar la conexión en su aplicación y autorizarla en el navegador.
            </p>
            <form
                class="mt-4 grid min-w-0 gap-4 [&_label]:min-w-0 [&_select]:min-w-0"
                @submit.prevent="
                    rule.post(route + '/reglas', {
                        onSuccess: () => {
                            notice = 'Permisos actualizados.'
                        },
                    })
                "
            >
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="grid gap-1">
                        Cuenta
                        <select v-model="rule.account" class="ds-input" @change="loadRule">
                            <option :value="0" disabled>Selecciona una cuenta</option>
                            <option v-for="account in accounts" :key="account.id" :value="account.id">
                                {{ account.name }}
                            </option>
                        </select>
                    </label>
                    <label class="grid gap-1">
                        Aplicación
                        <select v-model="rule.client" class="ds-input" @change="loadRule">
                            <option v-for="(label, key) in client" :key="key" :value="key">{{ label }}</option>
                        </select>
                    </label>
                </div>
                <fieldset v-for="key in ['operations', 'classes'] as const" :key="key" class="flex flex-wrap gap-4">
                    <legend class="mb-2 font-semibold">
                        {{ key === 'operations' ? 'Operaciones habilitadas' : 'Clasificaciones habilitadas' }}
                    </legend>
                    <label v-for="permission in props[key]" :key="permission" class="flex items-center gap-2">
                        <input v-model="rule[key]" type="checkbox" :value="permission" />
                        {{ names[permission] }}
                    </label>
                </fieldset>
                <p class="ds-description">
                    Desmarca todas las operaciones para retirar el acceso de esta aplicación. Una ampliación requiere un
                    nuevo consentimiento del titular.
                </p>
                <TButton type="submit" class="justify-self-start" :loading="rule.processing" :disabled="!rule.account">
                    <template #icon><Fingerprint /></template>
                    Guardar permisos
                </TButton>
            </form>
        </details>
    </div>
</template>
