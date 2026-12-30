<script setup lang="ts">
import { computed, ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import TButton from '../../../Design/TButton.vue'
import TField from '../../../Design/TField.vue'
import IdentityDialog from '../Shared/IdentityDialog.vue'
import Permissions from './Permissions.vue'
import { compatibleScopes, configurable, dependencies, permissionDiff, scopesText, type Operations, type Version } from './access'

const props = defineProps<{
    operations: Operations, version?: Version, profileId?: number, copy?: boolean,
}>()
const emit = defineEmits<{ close: [], saved: [name: string] }>()
const editing = props.version?.status === 'draft'
const title = props.copy ? 'Duplicar perfil' : editing ? 'Editar borrador' : props.version ? 'Nueva versión' : 'Nuevo perfil'
const form = useForm({
    name: props.copy ? '' : props.version?.name ?? '',
    description: props.version?.description ?? '',
    permissions: [...(props.version?.permissions ?? [])],
    profile_id: props.copy ? null : props.profileId,
    version_id: editing ? props.version?.id : null,
    revision: editing ? props.version?.revision : null,
    copy_id: props.copy ? props.version?.id : null,
})
const search = ref('')
const area = ref('')
const selectedOnly = ref(false)
const choices = computed(() => configurable(props.operations, ''))
const areas = computed(() => [...new Set(choices.value.map(key => props.operations[key].area))].sort())
const matching = computed(() => configurable(props.operations, search.value)
    .filter(key => (!area.value || props.operations[key].area === area.value) && (!selectedOnly.value || form.permissions.includes(key))))
const groups = computed(() => {
    const sections = new Map<string, string[]>()
    for (const key of matching.value) {
        const op = props.operations[key]
        const name = op.area + ' · ' + op.resource
        if (!sections.has(name)) sections.set(name, [])
        sections.get(name)!.push(key)
    }
    return sections
})
const missing = computed(() => dependencies(props.operations, form.permissions))
const scopes = computed(() => scopesText(compatibleScopes(props.operations, form.permissions)))
const conflict = computed(() => editing && props.version && props.version.revision !== form.revision ? props.version : null)
const differences = computed(() => permissionDiff(conflict.value?.permissions ?? [], form.permissions))
function save() {
    form.post('/accesos/perfiles', { preserveScroll: true, onSuccess: () => emit('saved', form.name) })
}
</script>

<template>
    <IdentityDialog :title submit="Guardar borrador" :busy="form.processing" :disabled="!!conflict"
        :errors="form.errors" @close="emit('close')" @save="save">
        <p v-if="copy" class="text-muted">Copia de {{ version?.name }} · v{{ version?.number }}. Guarda el borrador y ábrelo para ajustar los permisos. Las asignaciones quedan en el perfil original.</p>
        <TField v-model="form.name" label="Nombre del perfil" required maxlength="120" autocomplete="off" />
        <TField v-model="form.description" label="Finalidad" required maxlength="2000" />
        <div class="grid gap-3 rounded-lg bg-soft p-3">
            <p role="status" class="font-semibold">{{ form.permissions.length }} permisos seleccionados · {{ scopes }}</p>
            <div v-if="missing.length" class="grid justify-items-start gap-2">
                <p class="text-sm">Antes de publicar, agrega los siguientes requisitos o retira los permisos que dependen de ellos.</p>
                <ul class="list-disc pl-5 text-sm">
                    <li v-for="key in missing" :key>{{ operations[key]?.resource }} · {{ operations[key]?.label ?? key }}</li>
                </ul>
                <TButton variant="secondary" size="sm" @click="form.permissions.push(...missing)">Agregar requisitos</TButton>
            </div>
            <p class="text-xs text-muted">Puedes guardar un borrador incompleto. Solo los perfiles publicados se pueden asignar.</p>
        </div>
        <Permissions v-if="copy" :operations :permissions="form.permissions" label="Permisos que se copiarán" open />
        <template v-else>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <TField v-model="search" type="search" label="Buscar permiso" placeholder="Acción, recurso o código" />
                <label class="grid min-w-0 gap-1.5 font-medium">Área
                    <select v-model="area" class="ds-input w-full font-normal">
                        <option value="">Todas</option>
                        <option v-for="name in areas" :key="name">{{ name }}</option>
                    </select>
                </label>
            </div>
            <label class="flex items-center gap-2">
                <input v-model="selectedOnly" type="checkbox" class="size-4 accent-brand">Solo seleccionados
            </label>
            <p v-if="!matching.length" role="status" class="flex flex-wrap items-center gap-2 text-muted">
                Sin coincidencias. <TButton variant="ghost" size="sm" @click="search = ''; area = ''; selectedOnly = false">Limpiar filtros</TButton>
            </p>
            <div v-else class="grid max-h-[42dvh] gap-4 overflow-y-auto rounded-lg border border-line p-3"
                tabindex="0" role="region" aria-label="Permisos disponibles">
                <fieldset v-for="[name, keys] in groups" :key="name" class="min-w-0 border-t border-line">
                    <legend class="pr-2 font-semibold">{{ name }}</legend>
                    <label v-for="key in keys" :key class="mt-2 flex cursor-pointer gap-3 rounded-lg p-2 hover:bg-soft">
                        <input v-model="form.permissions" type="checkbox" :value="key" class="mt-1 size-4 shrink-0 accent-brand">
                        <span class="grid gap-1">
                            <span class="font-medium">{{ operations[key].label }}</span>
                            <span class="text-xs font-semibold text-muted">{{ scopesText(operations[key].scopes) }}</span>
                            <span v-if="operations[key].condition" class="text-xs text-muted">{{ operations[key].condition }}</span>
                        </span>
                    </label>
                </fieldset>
            </div>
        </template>
        <div v-if="conflict" class="grid justify-items-start gap-2 rounded-lg bg-warning-soft p-3">
            <p class="font-semibold">El borrador cambió en otra sesión.</p>
            <p>Última revisión guardada · {{ conflict.name }} · {{ conflict.description }}</p>
            <Permissions :operations :permissions="differences.added" label="Solo en tu edición" />
            <Permissions :operations :permissions="differences.removed" label="Solo en la revisión guardada" />
            <TButton v-if="conflict.status === 'draft'" size="sm" variant="secondary"
                @click="form.revision = conflict.revision; form.clearErrors()">
                Usar mi edición sobre la revisión guardada
            </TButton>
        </div>
    </IdentityDialog>
</template>
