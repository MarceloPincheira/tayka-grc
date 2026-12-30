<script setup lang="ts">
import { computed, ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { Plus, Search } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import TField from '../../../Design/TField.vue'
import TStatus from '../../../Design/TStatus.vue'
import TSortHeader from '../../../Design/TSortHeader.vue'
import { useTableSort } from '../../../Design/tableSort'
import IdentityDialog from '../Shared/IdentityDialog.vue'
import { grantStatus, nameOf, normalize, type Entry } from '../Organization/organization'
import Editor from './Editor.vue'
import Permissions from './Permissions.vue'
import { permissionDiff, profileName, protectedProfile, scopesText, type Grant, type Operations, type Profile, type Version } from './access'

const props = defineProps<{ profiles: Profile[], operations: Operations, requests: Grant[], users: Entry[] }>()
defineEmits<{ assign: [profile: Profile], account: [id: number] }>()
const search = ref('')
const filter = ref('')
const editor = ref<{ profileId?: number, versionId?: number, copy?: boolean }>()
const editing = computed(() => props.profiles.flatMap(p => p.versions).find(v => v.id === editor.value?.versionId))
const confirming = ref<{ profile: Profile, draft?: Version }>()
const decision = useForm({ revision: undefined as number | undefined })
const diff = computed(() => permissionDiff(confirming.value?.profile.permissions ?? [], confirming.value?.draft?.permissions ?? []))
const affected = computed(() => {
    const ids = confirming.value?.profile.versions.map(v => v.id)
    return props.requests.filter(r => r.profile_version_id && ids?.includes(r.profile_version_id)
        && ['pending','committee','verification','granted','scheduled'].includes(grantStatus(r)))
})
const rows = computed(() => props.profiles.map(profile => {
    const published = profile.versions.find(v => v.status === 'published')
    const draft = profile.versions.find(v => v.status === 'draft')
    const system = protectedProfile(profile)
    const status = profile.retired ? 'Retirado' : system ? 'Protegido' : published ? 'Publicada' : 'Borrador'
    const type = system ? 'Sistema' : profile.code ? 'Plantilla' : 'Personalizado'
    const permissions = (published ?? draft ?? profile).permissions
    return { profile, published, draft, system, status, type, permissions }
}).filter(row => {
    const term = normalize(search.value.trim())
    return (!filter.value || filter.value === row.status || (filter.value === 'Borrador' && row.draft && !row.profile.retired))
        && normalize([profileName(row.profile), row.profile.description, row.draft?.name, row.type].join(' ')).includes(term)
}))
const order = useTableSort(() => rows.value, {
    name: r => r.profile.name, state: r => [r.status,r.published?.number], actions: r => [r.type, r.permissions.length],
})
function saved(name: string) {
    editor.value = undefined
    search.value = name.trim()
    filter.value = ''
}
function confirm() {
    const target = confirming.value!
    const path = target.draft ? target.draft.id + '/publicar' : target.profile.id + '/retirar'
    decision.revision = target.draft?.revision
    decision.post('/accesos/perfiles/' + path, {
        preserveScroll: true, onSuccess() { confirming.value = undefined; filter.value = '' },
    })
}
</script>

<template>
    <section class="ds-panel wrap-anywhere">
        <header class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="ds-title">Perfiles de permisos · {{ rows.length }}</h2>
                <p class="ds-description">Publicar un perfil permite solicitarlo. Cada asignación necesita su propia aprobación.</p>
            </div>
            <TButton aria-haspopup="dialog" @click="editor = {}"><template #icon><Plus /></template>Nuevo perfil</TButton>
        </header>
        <div class="mb-4 grid grid-cols-1 gap-3 sm:grid-cols-[2fr_1fr_auto] sm:items-end">
            <TField v-model="search" label="Buscar perfil" type="search" placeholder="Nombre, código o finalidad">
                <template #icon><Search /></template>
            </TField>
            <label class="grid min-w-0 gap-1.5 font-medium">Estado del perfil
                <select v-model="filter" class="ds-input w-full font-normal">
                    <option value="">Todos</option>
                    <option v-for="name in ['Protegido','Publicada','Borrador','Retirado']" :key="name">{{ name }}</option>
                </select>
            </label>
            <TButton variant="ghost" @click="search = ''; filter = ''">Limpiar filtros</TButton>
        </div>
        <p v-if="!rows.length" role="status" class="rounded-lg bg-soft p-3">No hay perfiles para estos filtros.</p>
        <div v-else class="flex flex-wrap gap-x-4 rounded-lg bg-soft px-3 py-2 text-xs font-semibold text-muted lg:grid lg:grid-cols-[2fr_1fr_1.5fr]">
            <TSortHeader as="div" :order column="name" label="Perfil" />
            <TSortHeader as="div" :order column="state" label="Estado y versión" />
            <TSortHeader as="div" :order column="actions" label="Gestión" class="lg:justify-self-end" />
        </div>
        <article v-for="{profile,published,draft,status,type,system,permissions} in order.rows.value" :key="profile.code ?? profile.id!"
            class="grid grid-cols-1 gap-3 border-b border-line py-4 last:border-b-0 lg:grid-cols-[2fr_1fr_1.5fr] lg:gap-4 lg:px-3">
            <div class="min-w-0">
                <h3 class="font-bold">{{ profileName(profile) }}</h3>
                <p class="mt-1 text-sm text-muted">{{ profile.description }}</p>
                <p class="my-1 text-xs text-muted">{{ type }} · {{ scopesText((published ?? draft ?? profile).scopes) }}</p>
                <Permissions :operations :permissions label="Permisos" />
            </div>
            <div class="grid content-start justify-items-start gap-2">
                <TStatus :tone="profile.retired ? 'neutral' : system ? 'info' : published ? 'success' : 'warning'">
                    {{ status }}{{ published ? ' · v' + published.number : '' }}
                </TStatus>
                <p v-if="published" class="text-xs text-muted">
                    {{ published.active }} vigentes · {{ published.scheduled }} programadas · {{ published.pending }} pendientes
                </p>
                <p v-if="draft" class="text-sm">Borrador · v{{ draft.number }} · {{ draft.name }}</p>
            </div>
            <div class="flex flex-wrap content-start items-start gap-1.5 lg:justify-end">
                <template v-if="!profile.retired">
                    <TButton v-if="system || published" size="sm" variant="secondary" aria-haspopup="dialog" @click="$emit('assign', profile)">Asignar</TButton>
                    <TButton v-if="published" size="sm" variant="ghost" aria-haspopup="dialog" @click="editor = { versionId: published.id, copy: true }">Duplicar</TButton>
                    <template v-if="draft">
                        <TButton size="sm" variant="secondary" aria-haspopup="dialog" @click="editor = { profileId: profile.id!, versionId: draft.id }">Editar borrador</TButton>
                        <TButton size="sm" aria-haspopup="dialog" @click="confirming = { profile, draft }">Publicar</TButton>
                    </template>
                    <TButton v-else-if="published && !profile.code" size="sm" variant="ghost" aria-haspopup="dialog"
                        @click="editor = { profileId: profile.id!, versionId: published.id }">Nueva versión</TButton>
                    <TButton v-if="!system" size="sm" variant="ghost" aria-haspopup="dialog" @click="confirming = { profile }">Retirar</TButton>
                </template>
                <span v-else class="text-sm text-muted">Cerrado para nuevas solicitudes</span>
            </div>
            <details v-if="profile.versions.some(v => v.status === 'closed')" class="lg:col-span-3">
                <summary class="cursor-pointer text-sm font-semibold text-brand">Historial de versiones</summary>
                <div v-for="version in profile.versions.filter(v => v.status === 'closed')" :key="version.id" class="mt-3 rounded-lg bg-soft p-3">
                    <p>{{ version.name }} · v{{ version.number }} · {{ version.active }} vigentes · {{ version.scheduled }} programadas · {{ version.pending }} pendientes</p>
                    <Permissions :operations :permissions="version.permissions" label="Permisos aprobados" />
                    <TButton v-for="item in requests.filter(r => r.profile_version_id === version.id)" :key="item.id" size="sm" variant="ghost"
                        @click="$emit('account', item.user_id)">#{{ item.id }} · {{ nameOf(users,item.user_id) }}</TButton>
                </div>
            </details>
        </article>
    </section>
    <Editor v-if="editor" :operations :version="editing" :profile-id="editor.profileId" :copy="editor.copy"
        @close="editor = undefined" @saved="saved" />
    <IdentityDialog v-if="confirming" :title="confirming.draft ? 'Publicar versión' : 'Retirar perfil'"
        :submit="confirming.draft ? 'Confirmar publicación' : 'Confirmar retiro'" :danger="!confirming.draft"
        :busy="decision.processing" :errors="decision.errors" @close="confirming = undefined; decision.resetAndClearErrors()" @save="confirm">
        <template v-if="confirming.draft">
            <strong>{{ confirming.draft.name }} · v{{ confirming.draft.number }}</strong>
            <p>{{ confirming.draft.description }}</p>
            <p>Alcances · <span v-if="confirming.draft.number > 1">{{ scopesText(confirming.profile.scopes) }} → </span>{{ scopesText(confirming.draft.scopes) }}</p>
            <Permissions :operations :permissions="diff.added" label="Permisos añadidos" open />
            <Permissions :operations :permissions="diff.removed" label="Permisos retirados" open />
            <p v-if="!diff.added.length && !diff.removed.length">Sin cambios de permisos.</p>
            <p>Solo esta versión estará disponible para nuevas solicitudes.</p>
        </template>
        <p v-else>Se cerrará <strong>{{ profileName(confirming.profile) }}</strong> para nuevas solicitudes.</p>
        <p>Las asignaciones vigentes y programadas conservan su versión. Revisa las solicitudes pendientes antes de volver a presentarlas.</p>
        <p class="font-semibold">Asignaciones y solicitudes afectadas · {{ affected.length }}</p>
        <ul v-if="affected.length" class="grid gap-2">
            <li v-for="item in affected" :key="item.id">#{{ item.id }} · {{ nameOf(users,item.user_id) }} · {{ item.label }}</li>
        </ul>
    </IdentityDialog>
</template>
