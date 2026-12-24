<script setup lang="ts">
import { ref, onMounted, watch } from 'vue'
import { personal, type Options, type View } from '../Shared/space'
import TButton from '../../../Design/TButton.vue'
const props = defineProps<{ module: string; company: string; search: string; columns: Record<string, string> }>()
const sort = defineModel<string>('sort', { required: true })
const detail = defineModel<boolean>('detail', { required: true })
const emit = defineEmits<{ apply: [options: Options]; block: [] }>()
const views = ref<View[]>([])
const name = ref('')
const id = ref<number>()
const message = ref('')
watch(
    () => props.module,
    () => {
        id.value = undefined
        name.value = ''
        message.value = ''
    }
)
async function load(path = '', payload?: unknown, method?: string) {
    try {
        views.value = (await personal(path, payload, method)).views
        message.value = ''
    } catch {
        message.value = 'No se pudo actualizar la lista de vistas.'
    }
}
onMounted(() => load())
async function save() {
    await load('/vista', {
        id: id.value,
        name: name.value,
        module: props.module,
        options: { company: Number(props.company) || null, search: props.search, sort: sort.value, detail: detail.value },
    })
    if (!message.value) {
        id.value = undefined
        name.value = ''
    }
}
async function open(view: View) {
    await load()
    const current = views.value.find((v) => v.id === view.id)
    if (message.value || !current || current.blocked) {
        emit('block')
        message.value = 'El alcance ya no está disponible. Selecciona otra empresa.'
    } else emit('apply', current.options)
}
</script>
<template>
    <details class="my-3">
        <summary class="cursor-pointer font-medium text-brand">Vistas guardadas</summary>
        <div class="mt-3 flex flex-wrap items-end gap-3 rounded-lg bg-soft p-3">
            <label class="min-w-0 max-w-full">
                Orden
                <select v-model="sort" class="ds-input max-w-full">
                    <option value="">Original</option>
                    <option value="asc">Nombre A–Z</option>
                    <option value="desc">Nombre Z–A</option>
                    <template v-for="(label, column) in columns" :key="column">
                        <option :value="column + ':asc'">{{ label }} · ascendente</option>
                        <option :value="column + ':desc'">{{ label }} · descendente</option>
                    </template>
                </select>
            </label>
            <label class="py-3">
                <input v-model="detail" type="checkbox" />
                Mostrar empresa
            </label>
            <label class="min-w-0">
                Nombre de la vista
                <input v-model.trim="name" maxlength="60" class="ds-input w-full min-w-0" />
            </label>
            <TButton :disabled="!name" size="sm" @click="save">{{ id ? 'Actualizar vista' : 'Guardar vista' }}</TButton>
        </div>
        <p role="status" class="text-muted">{{ message }}</p>
        <div
            v-for="view in views.filter((v) => v.module === module)"
            :key="view.id"
            class="flex flex-wrap gap-4 border-b border-line py-3"
        >
            <button class="font-semibold text-brand" :aria-label="'Abrir ' + view.name" @click="open(view)">
                {{ view.name }}
            </button>
            <button
                class="text-brand"
                @click="id = view.id; name = view.name"
            >
                Editar con filtros actuales
            </button>
            <button
                class="text-danger"
                :aria-label="'Eliminar ' + view.name"
                @click="load('/vista/' + view.id, undefined, 'DELETE')"
            >
                Eliminar
            </button>
        </div>
    </details>
</template>
