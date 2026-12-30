<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Check, CircleCheck, Copy, Download, Globe, Monitor, Terminal } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import { useCopy } from '../../../Design/useCopy'
import { client, setupCommand, type ChatGptWeb, type Client } from '../helpers'

const props = defineProps<{ destination: string; web: ChatGptWeb; expanded: boolean }>()
const { copy, copied, failed } = useCopy()
const options = {
    chatgpt: client.chatgpt,
    desktop: client.desktop,
    codex: client.codex,
    code: client.code,
    web: 'ChatGPT web',
}
const selected = ref<keyof typeof options>('chatgpt')
const downloads: Record<Client, string> = {
    chatgpt: 'Descargar para ChatGPT Desktop',
    codex: 'Descargar para Codex CLI',
    code: 'Descargar instalador para Claude Code',
    desktop: 'Descargar extensión para Claude Desktop',
}
const reasons = {
    private: 'El servidor usa una dirección local o privada. Para la conexión web directa necesitas un servidor HTTPS accesible desde ChatGPT.',
    disabled: 'El administrador debe habilitar el conector remoto y permitir ChatGPT como proveedor.',
    unregistered: 'El administrador debe registrar un cliente OAuth de ChatGPT con la dirección de retorno exacta de tu espacio.',
    ineligible: 'Comprueba la verificación en dos pasos y pide al administrador que habilite tu cuenta para consultas remotas.',
}
const command = computed(() => selected.value === 'web' ? null : setupCommand(selected.value, props.destination))
const desktopApp = computed(() => selected.value === 'chatgpt' || selected.value === 'desktop')
</script>

<template>
    <details class="ds-panel" :open="expanded">
        <summary class="ds-title cursor-pointer">Instalar el conector</summary>
        <p class="mt-4 mb-2 text-sm font-semibold">¿Dónde quieres usar Tayka GRC?</p>
        <div class="grid grid-cols-2 gap-2 md:flex md:flex-wrap" role="group" aria-label="Elegir aplicación">
            <TButton
                v-for="(name, key) in options"
                :key="key"
                class="transition-none! last:col-span-2 max-md:px-2"
                :aria-pressed="selected === key"
                :variant="selected === key ? 'primary' : 'secondary'"
                @click="selected = key"
            >
                <template #icon>
                    <Globe v-if="key === 'web'"/>
                    <Monitor v-else-if="key === 'chatgpt' || key === 'desktop'"/>
                    <Terminal v-else/>
                </template>
                {{ name }}
            </TButton>
        </div>

        <section v-if="selected === 'web'" class="mt-4 grid gap-3 border-t border-line pt-4">
            <h2 class="font-bold">ChatGPT web · Solo lectura</h2>
            <p>La web usa su propia conexión MCP con OAuth. La configuración de escritorio se queda en tu equipo.</p>
            <template v-if="web.status === 'available'">
                <p>
                    En ChatGPT abre Plugins y añade un servidor MCP personalizado. Elige la conexión por URL y OAuth con
                    el cliente registrado por tu administrador. Revisa los permisos antes de autorizar en Tayka GRC.
                </p>
                <div class="flex flex-wrap items-center gap-3">
                    <code class="select-all rounded-lg bg-soft p-3">{{ web.url }}</code>
                    <TButton variant="secondary" size="sm" @click="copy(web.url)">
                        <template #icon><Copy /></template>Copiar URL
                    </TButton>
                </div>
                <p class="ds-description">
                    El servidor debe ser accesible desde ChatGPT y tu espacio debe admitir servidores personalizados.
                    Usa el alcance <code>mcp:use</code>. No pegues secretos en el chat.
                </p>
            </template>
            <template v-else>
                <p>{{ reasons[web.status] }}</p>
                <p class="ds-description">Si trabajas en una red privada, puedes usar ChatGPT Desktop o Codex CLI.</p>
            </template>
            <Link class="w-fit font-semibold text-brand hover:underline" href="/perfil?tab=conexiones">
                Revisar o revocar conexiones remotas
            </Link>
        </section>

        <section v-else :aria-label="'Instalar en ' + client[selected]"
            class="mt-4 grid items-start gap-5 border-t border-line pt-4 text-sm leading-relaxed"
            :class="selected === 'chatgpt' ? 'xl:grid-cols-[minmax(0,1fr)_19rem]' : 'lg:grid-cols-2'">
            <div class="grid min-w-0 gap-4">
                <p v-if="selected === 'chatgpt' || selected === 'codex'" class="text-muted">
                    ChatGPT Desktop y Codex CLI comparten la configuración en el mismo equipo.
                    Si ya aparece <strong>tayka-grc</strong>, revisa su destino y pasa a comprobar la conexión.
                </p>
                <div v-if="selected === 'desktop'" class="grid gap-2">
                    <h2 class="font-bold">1. Descarga la extensión</h2>
                    <p>Claude Desktop incluye Node.js. Puedes instalar el archivo <code>.mcpb</code> sin abrir una terminal.</p>
                </div>
                <div v-else class="grid gap-2">
                    <h2 class="font-bold">1. Prepara la carpeta del conector</h2>
                    <p>
                        Necesitas Node.js 22 o superior<template v-if="!desktopApp"> y {{ client[selected] }} en la terminal</template>.
                        Descomprime el ZIP en una carpeta permanente. Si la mueves, la aplicación perderá la ruta del conector.
                    </p>
                </div>
                <a class="inline-flex w-fit items-center gap-2 font-semibold text-brand hover:underline"
                    :href="'/asistencia-local/instalador/' + selected">
                    <Download class="size-4 shrink-0" aria-hidden="true"/>{{ downloads[selected] }}
                </a>
                <div v-if="selected === 'desktop'" class="grid gap-2">
                    <h2 class="font-bold">2. Instala el archivo en Claude Desktop</h2>
                    <p>En Configuración → Aplicación de escritorio, abre Extensiones → Administrar.
                        En Ajustes avanzados, elige <strong>Instalar extensión</strong> y selecciona <code>tayka-grc.mcpb</code>.</p>
                    <h2 class="mt-2 font-bold">3. Indica el servidor y activa la extensión</h2>
                    <p>Pega esta dirección en <strong>Servidor privado de Tayka GRC</strong>, guarda y activa la extensión.</p>
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-soft px-3 py-2">
                        <code class="min-w-0 select-all">{{ destination }}</code>
                        <TButton size="sm" variant="ghost" @click="copy(destination)">
                            <template #icon><Check v-if="copied === destination"/><Copy v-else/></template>Copiar dirección
                        </TButton>
                    </div>
                </div>
                <template v-else-if="command">
                    <div class="grid gap-2">
                        <h2 class="font-bold">2. {{ selected === 'chatgpt' ? 'Obtén los valores del formulario' : 'Ejecuta el instalador' }}</h2>
                        <p v-if="selected === 'chatgpt'">
                            Abre una terminal en la carpeta descomprimida y ejecuta el comando.
                            Verifica la dirección y deja a mano las rutas que imprime. El registro se hace en el paso 3.
                        </p>
                        <p v-else>
                            Abre una terminal en la carpeta descomprimida. Para comprobar solo el destino, agrega
                            <code>--check</code> al final. Para instalar, ejecuta el comando tal como aparece aquí.
                        </p>
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-soft px-3 py-2">
                            <code class="min-w-0 select-all">{{ command }}</code>
                            <TButton size="sm" variant="ghost" :aria-label="'Copiar comando para ' + client[selected]" @click="copy(command)">
                                <template #icon><Check v-if="copied === command"/><Copy v-else/></template>Copiar
                            </TButton>
                        </div>
                    </div>
                    <div v-if="selected === 'chatgpt'" class="grid gap-2">
                        <h2 class="font-bold">3. Añade el servidor en ChatGPT Desktop</h2>
                        <p>Ve a Configuración → Plugins → MCPs. Pulsa <strong>Add</strong> y elige un MCP personalizado.</p>
                        <dl class="grid gap-2 rounded-lg border border-line p-3 sm:grid-cols-[auto_1fr] sm:gap-x-5">
                            <dt class="font-semibold">Name</dt>
                            <dd><code class="select-all">tayka-grc</code></dd>
                            <dt class="font-semibold">Type</dt>
                            <dd><code>STDIO</code></dd>
                            <dt class="font-semibold">Command to launch</dt>
                            <dd>Solo la ruta completa de Node que muestra la terminal.</dd>
                            <dt class="font-semibold">Arguments</dt>
                            <dd>
                                Usa <strong>Add argument</strong> para añadir un campo por valor, en este orden.
                                <ol class="mt-1 list-decimal pl-5" aria-label="Argumentos de ChatGPT Desktop">
                                    <li>Ruta completa de <code>server.mjs</code> que muestra la terminal</li>
                                    <li><code class="select-all">{{ destination }}</code></li>
                                    <li><code class="select-all">chatgpt</code></li>
                                </ol>
                            </dd>
                        </dl>
                        <p>Deja vacíos Environment variables, Environment variable passthrough y Working directory.
                            Pulsa <strong>Save</strong> y luego <strong>Restart</strong>.</p>
                    </div>
                    <div v-else class="grid gap-2">
                        <h2 class="font-bold">3. Completa el registro</h2>
                        <p>
                            Autoriza en el navegador y espera a que el instalador registre <code>tayka-grc</code> en {{ client[selected] }}.
                            <template v-if="selected === 'code'">También copia la guía de uso en tu carpeta de habilidades de Claude Code.</template>
                            <template v-else>Si el nombre ya existe, revisa el servidor que está guardado.</template>
                        </p>
                    </div>
                </template>
                <p v-else role="alert">Pide al administrador que revise la dirección del servidor antes de continuar.</p>
            </div>

            <div class="grid gap-3 rounded-xl bg-soft p-4">
                <h2 class="font-bold">Autoriza en el navegador</h2>
                <p>El oficial debe habilitar tu cuenta para {{ client[selected] }}. Accede a Tayka GRC con verificación en dos pasos.</p>
                <p v-if="desktopApp">La solicitud se abre cuando {{ client[selected] }} consulta las herramientas por primera vez.</p>
                <p>Inicia <strong>una sola solicitud a la vez</strong>. Mantén {{ desktopApp ? 'la aplicación' : 'la terminal' }} abierta.
                    Tienes <strong>5 minutos</strong> para revisar el servidor, la aplicación y los permisos y confirmar el acceso.</p>
                <h2 class="flex items-center gap-2 border-t border-line pt-3 font-bold">
                    <CircleCheck class="size-4 shrink-0 text-brand" aria-hidden="true"/>Comprueba la conexión
                </h2>
                <p>Actualiza esta página. En <strong>Mis conexiones</strong> debe figurar «Activa».</p>
                <p v-if="selected === 'chatgpt'">Escribe <code>/mcp</code> en ChatGPT Desktop y busca <code>tayka-grc</code>.</p>
                <p v-else-if="selected === 'desktop'">En un chat de Claude, abre <strong>+ → Conectores</strong> y revisa las herramientas de Tayka GRC.</p>
                <p v-else>
                    Ejecuta <code>{{ selected === 'code' ? 'claude mcp get tayka-grc' : 'codex mcp list' }}</code> en la terminal.
                    Abre {{ client[selected] }} y revisa las herramientas con <code>/mcp</code>.
                </p>
                <p class="text-muted">Para comprobar el acceso puedes dejar vacíos los datos del fragmento. No necesitas una clave de API.</p>
                <p class="border-t border-line pt-3">
                    <strong>Si caduca la solicitud,</strong>
                    <template v-if="desktopApp">reinicia {{ client[selected] }} y vuelve a consultar las herramientas.</template>
                    <template v-else>repite el comando de instalación si el servidor aún no está registrado.</template>
                    Usa solo la nueva solicitud del navegador.
                </p>
            </div>
        </section>
        <p role="status" class="text-sm">
            <span v-if="copied">Copiado al portapapeles.</span>
            <span v-else-if="failed">Selecciona el texto y cópialo manualmente.</span>
        </p>
    </details>
</template>
