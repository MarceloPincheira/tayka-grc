<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import TButton from '../../../Design/TButton.vue'
import TField from '../../../Design/TField.vue'
import IdentityDialog from '../Shared/IdentityDialog.vue'
import SelectEntry from '../Shared/SelectEntry.vue'
import { roles as roleNames, type Account, type Entry } from '../Organization/organization'
import Permissions from './Permissions.vue'
import {
    assignmentOptions, assignmentPayload, configurable, dependencies, emptyRequest, permissionDiff,
    previewGroups, recordType, scopeNames, type Audit, type Operations, type Preview, type Profile, type RequestContext,
} from './access'

const props = defineProps<{
    context: RequestContext, operations: Operations, profiles: Profile[], candidates: Account[], roles: string[],
    audits: Audit[], companies: Entry[], account: number | null, bootstrap: boolean,
}>()
const emit = defineEmits<{ close: [], saved: [account: number] }>()
const { previous, profile } = props.context
const form = useForm({
    ...emptyRequest(), user_id: previous?.user_id ?? props.account,
    resource: previous ? 'profile' : !profile ? '' : profile.code === 'P01' ? 'oficial' : profile.code === 'P06' ? 'auditor' : 'profile',
    scope_kind: previous?.scope_kind ?? '', company_id: previous?.company_id ?? null,
    resource_id: previous?.resource_id ? String(previous.resource_id) : '',
    profile_version_id: profile?.versions.find(v => v.status === 'published')?.id ?? null, supersedes_id: previous?.id ?? null,
})
const role = computed(() => props.roles.includes(form.resource))
const auditor = computed(() => form.resource === 'auditor')
const versions = computed(() => assignmentOptions(props.profiles).filter(v => !previous ||
    (v.id !== previous.profile_version_id && v.scopes.includes(previous.scope_kind ?? '')
    && (!previous.scope_type || recordType(v.permissions[0]) === previous.scope_type))))
const version = computed(() => versions.value.find(v => v.id === form.profile_version_id))
const search = ref('')
const choices = computed(() => configurable(props.operations, search.value))
const operation = computed(() => props.operations[form.permission_code])
const permissions = computed(() => version.value?.permissions ?? (form.permission_code ? [form.permission_code] : []))
const requires = computed(() => dependencies(props.operations, permissions.value))
const scopes = computed(() => auditor.value ? 'R' : version.value?.scopes ?? operation.value?.scopes ?? '')
const root = computed(() => auditor.value ? 'audits' : recordType(permissions.value[0] ?? ''))
const auditsForCompany = computed(() => props.audits.filter(a => a.company_id === form.company_id))
const audit = computed(() => auditsForCompany.value.find(a => a.id === Number(form.resource_id)))
const diff = computed(() => permissionDiff(previous?.permissions ?? [], permissions.value))
const subject = computed(() => props.candidates.find(user => user.id === form.user_id))
const preview = ref<Preview>()
const simulating = ref(false)
const error = ref('')
const results = ref<HTMLElement>()
const pending = computed(() => form.processing || simulating.value)
const payload = computed(() => assignmentPayload(form.data(), root.value))
watch(() => form.resource, () => {
    form.reset('action','permission_code','starts_at','ends_at','slack_url','indefinite')
    form.profile_version_id = null
    search.value = ''
})
watch([() => form.resource, () => form.permission_code, () => form.profile_version_id], () => {
    form.reset('scope_kind','group_confirmed','company_id','resource_id')
})
watch(() => form.scope_kind, () => form.reset('group_confirmed','company_id','resource_id'))
watch(() => form.company_id, () => form.reset('resource_id'))
watch([() => form.user_id, () => form.action], () => form.reset('group_confirmed'))
watch(search, () => { if (!choices.value.includes(form.permission_code)) form.permission_code = '' })
watch(payload, () => { preview.value = undefined; error.value = '' })
function save() {
    form.transform(data => assignmentPayload(data, root.value)).post('/accesos', {
        preserveScroll: true, onSuccess: () => emit('saved', form.user_id!),
    })
}
async function anticipate() {
    if (pending.value) return
    simulating.value = true
    preview.value = undefined
    error.value = ''
    const snapshot = payload.value
    const token = document.cookie.split('; ').find(row => row.startsWith('XSRF-TOKEN='))?.slice('XSRF-TOKEN='.length)
    try {
        const response = await fetch('/accesos/anticipar', {
            method: 'POST', cache: 'no-store',
            headers: { 'X-XSRF-TOKEN': decodeURIComponent(token ?? ''), Accept: 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify(snapshot),
        })
        const data = await response.json()
        if (snapshot !== payload.value) return
        if (response.ok) preview.value = data
        else if (response.status === 422) error.value = Object.values(data.errors ?? {}).flat().join(' ') || 'Comprueba los datos.'
        else error.value = 'No se pudo consultar la vista previa. Comprueba tus permisos.'
    } catch {
        if (snapshot === payload.value) error.value = 'No se pudo consultar la vista previa. Revisa la conexión y vuelve a intentarlo.'
    } finally {
        simulating.value = false
        await nextTick()
        results.value?.focus()
    }
}
</script>

<template>
    <IdentityDialog :title="previous ? 'Reemplazar asignación' : 'Solicitar acceso'" submit="Registrar solicitud"
        :busy="pending" :errors="form.errors" @close="emit('close')" @save="save">
        <SelectEntry v-model="form.user_id" label="Cuenta" :options="candidates" :disabled="!!previous" />
        <p v-if="previous" class="rounded-lg bg-soft p-3">
            Se reemplazará la solicitud #{{ previous.id }} · {{ previous.label }}. Mantiene su vigencia hasta que el reemplazo aprobado entre en vigor.
        </p>
        <label v-else class="grid min-w-0 gap-1.5 font-medium">Tipo de acceso
            <select v-model="form.resource" class="ds-input w-full font-normal" required>
                <option value="" disabled>Seleccionar…</option>
                <option v-if="!bootstrap" value="profile">Perfil publicado</option>
                <option v-if="!bootstrap" value="permission">Permiso individual</option>
                <option v-if="!bootstrap" value="auditor">P06 · Auditor</option>
                <optgroup label="Roles de grupo">
                    <option v-for="key in roles" :key :value="key">{{ key === 'oficial' ? 'P01 · OSI' : roleNames[key] }}</option>
                </optgroup>
            </select>
        </label>
        <template v-if="role">
            <label v-if="!bootstrap" class="grid min-w-0 gap-1.5 font-medium">Acción
                <select v-model="form.action" class="ds-input w-full font-normal">
                    <option value="grant">Asignar rol</option>
                    <option value="remove">Retirar rol</option>
                </select>
            </label>
            <p class="text-muted">El rol se aplica al grupo completo sin fecha de término.</p>
        </template>
        <template v-else-if="form.resource">
            <template v-if="form.resource === 'profile'">
                <SelectEntry v-model="form.profile_version_id" label="Perfil publicado"
                    :options="versions.map(v => ({ id: v.id, name: v.name + ' · v' + v.number }))" />
                <p v-if="!versions.length" role="status" class="text-muted">No hay versiones publicadas compatibles.</p>
                <p v-if="version" class="text-sm text-muted">{{ version.description }}</p>
                <Permissions v-if="!previous" :operations :permissions label="Permisos del perfil" />
                <template v-else-if="version">
                    <Permissions :operations :permissions="diff.added" label="Permisos añadidos" open />
                    <Permissions :operations :permissions="diff.removed" label="Permisos retirados" open />
                </template>
            </template>
            <template v-else-if="form.resource === 'permission'">
                <TField v-model="search" label="Buscar permiso" type="search" placeholder="Acción, recurso o código" />
                <label class="grid min-w-0 gap-1.5 font-medium">Permiso individual
                    <select v-model="form.permission_code" class="ds-input w-full truncate font-normal" required>
                        <option value="" disabled>Seleccionar…</option>
                        <option v-for="code in choices" :key="code" :value="code">{{ operations[code].resource }} · {{ operations[code].label }}</option>
                    </select>
                </label>
                <p v-if="!choices.length" role="status">Sin coincidencias. Prueba con otro término.</p>
                <p v-if="operation" class="text-muted">{{ operation.condition }}</p>
                <Permissions :operations :permissions="requires" label="Requisitos durante toda la vigencia" open />
            </template>
            <p v-else-if="auditor" class="rounded-lg bg-info-soft p-3 text-info">Solo lectura de la auditoría seleccionada y del material liberado durante el período autorizado.</p>
            <label class="grid min-w-0 gap-1.5 font-medium">Alcance
                <select v-model="form.scope_kind" :disabled="!!previous || !scopes" class="ds-input w-full font-normal" required>
                    <option value="" disabled>Seleccionar…</option>
                    <option v-for="key in (previous?.scope_kind || scopes)" :key :value="key">{{ scopeNames[key] }}</option>
                </select>
            </label>
            <SelectEntry v-if="['E','R'].includes(form.scope_kind)" v-model="form.company_id" label="Empresa" :options="companies" :disabled="!!previous" />
            <template v-if="form.scope_kind === 'R'">
                <template v-if="auditor">
                    <label class="grid min-w-0 gap-1.5 font-medium">Auditoría
                        <select v-model="form.resource_id" class="ds-input w-full truncate font-normal" required>
                            <option value="" disabled>Seleccionar…</option>
                            <option v-for="a in auditsForCompany" :key="a.id" :value="String(a.id)">#{{ a.id }} · {{ a.name }}</option>
                        </select>
                    </label>
                    <p v-if="form.company_id && !auditsForCompany.length" role="status">No hay auditorías disponibles para esta empresa.</p>
                    <p v-if="audit" class="text-sm text-muted">Período permitido en UTC · {{ audit.min_utc.replace('T',' ') }} a {{ audit.max_utc.replace('T',' ') }}</p>
                </template>
                <TField v-else v-model="form.resource_id" label="Identificador del registro" :disabled="!!previous" inputmode="numeric" required pattern="[1-9][0-9]*"
                    :hint="'Copia el número de la ficha de ' + (operations[root + '.view']?.resource ?? root) + ' en la empresa elegida.'" />
            </template>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <label class="grid min-w-0 gap-1.5 font-medium">Inicio UTC
                    <input v-model="form.starts_at" type="datetime-local" required :min="audit?.min_utc" :max="audit?.max_utc" class="ds-input w-full min-w-0">
                </label>
                <label class="grid min-w-0 gap-1.5 font-medium">Fin UTC
                    <input v-model="form.ends_at" type="datetime-local" :required="!form.indefinite" :disabled="form.indefinite"
                        :min="form.starts_at || audit?.min_utc" :max="audit?.max_utc" class="ds-input w-full min-w-0 disabled:bg-soft">
                </label>
            </div>
            <label v-if="!auditor" class="flex items-center gap-2">
                <input v-model="form.indefinite" type="checkbox" class="size-4 accent-brand">Sin fecha de término
            </label>
            <p class="text-xs text-muted">El acceso comienza en el instante de inicio y cesa al llegar al fin indicado.</p>
            <TField v-model="form.slack_url" label="Enlace de Slack" hint="Si incluyes un enlace, se deberá verificar la concesión antes de activar el permiso." />
        </template>
        <label v-if="!bootstrap && (role || form.scope_kind === 'G')" class="flex gap-3 rounded-lg bg-warning-soft p-3">
            <input v-model="form.group_confirmed" type="checkbox" required class="mt-0.5 size-4 shrink-0 accent-brand">
            Confirmo que el cambio abarca todas las empresas actuales y futuras del grupo.
        </label>
        <p v-if="!bootstrap && (form.resource === 'oficial' || subject?.roles.includes('oficial'))" class="text-sm text-muted">
            La solicitud se someterá al comité. El beneficiario queda excluido de la decisión.
        </p>
        <TField v-model="form.reason" label="Motivo" required minlength="5" maxlength="1000" />
        <template v-if="!bootstrap && !role && form.resource">
            <TButton variant="secondary" class="justify-self-start" :loading="simulating" :disabled="pending" @click="anticipate">Vista previa</TButton>
            <div v-if="preview || error" ref="results" tabindex="-1" class="grid gap-2 rounded-lg bg-soft p-3">
                <p v-if="error" role="alert" class="text-danger">{{ error }}</p>
                <template v-if="preview">
                    <p role="status" class="font-semibold">Vista previa · {{ subject?.name }}</p>
                    <p class="text-sm">Las condiciones se comprueban al usar cada permiso. Esta consulta conserva los accesos actuales.</p>
                    <div v-for="group in previewGroups(preview)" :key="group.label">
                        <Permissions v-if="group.permissions.length" :operations :permissions="group.permissions" :label="group.label" open />
                        <span v-else class="text-sm text-muted">{{ group.label }} · 0</span>
                    </div>
                </template>
            </div>
        </template>
    </IdentityDialog>
</template>
