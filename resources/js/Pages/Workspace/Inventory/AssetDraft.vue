<script setup lang="ts">
import { onMounted, onBeforeUnmount, ref, watch } from 'vue'
import { personal } from '../Shared/space'
type Fields = Record<string, string>
const props = defineProps<{ id: number; version: string; fields: Fields; original: Fields }>()
const emit = defineEmits<{ restore: [fields: Fields] }>()
const path = '/borrador/' + props.id
const status = ref('')
const ready = ref(false)
const saved = ref<Fields>()
const conflict = ref(false)
let timer: ReturnType<typeof setTimeout>
function failed(e: unknown) {
    conflict.value = e instanceof Error && e.message === '409'
    status.value = conflict.value
        ? 'El activo cambió. Descarta el borrador antiguo y revisa el registro.'
        : 'No se pudo sincronizar el borrador.'
}
onMounted(async () => {
    try {
        const data = await personal<{ fields?: Fields }>(path)
        if (data.fields) saved.value = Object.fromEntries(Object.entries(data.fields).map(([key, val]) => [key, val ?? '']))
        ready.value = true
    } catch (e) {
        failed(e)
    }
})
async function discard() {
    clearTimeout(timer)
    try {
        await personal(path, undefined, 'DELETE')
        conflict.value = false
        ready.value = true
        saved.value = undefined
        status.value = 'Borrador eliminado.'
    } catch (e) {
        failed(e)
    }
}
watch(
    () => [props.fields, ready.value],
    () => {
        clearTimeout(timer)
        if (!ready.value || conflict.value || saved.value) return
        const fields = Object.fromEntries(Object.keys(props.original).map((key) => [key, props.fields[key]]))
        if (Object.keys(fields).every((k) => fields[k] === props.original[k])) return
        timer = setTimeout(async () => {
            try {
                await personal(path, { version: props.version, fields })
                status.value = 'Borrador personal guardado.'
            } catch (e) {
                failed(e)
            }
        }, 550)
    },
    { deep: true }
)
onBeforeUnmount(() => clearTimeout(timer))
</script>
<template>
    <div class="flex flex-wrap items-center gap-3 text-sm">
        <span role="status">{{ saved ? 'Hay una edición sin publicar.' : status }}</span>
        <button
            v-if="saved"
            type="button"
            class="font-semibold text-brand"
            @click="emit('restore', saved); saved = undefined"
        >
            Restaurar borrador
        </button>
        <button
            v-if="saved || conflict || status.startsWith('Borrador personal')"
            type="button"
            class="font-semibold text-brand"
            @click="discard"
        >
            Descartar borrador
        </button>
    </div>
</template>
