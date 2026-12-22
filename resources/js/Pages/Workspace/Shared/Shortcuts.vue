<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { Link } from '@inertiajs/vue3'
import { Star } from 'lucide-vue-next'
import { personal, type Shortcut } from './space'
const rows = ref<Shortcut[]>([])
const error = ref(false)
onMounted(async () => {
    try {
        rows.value = (await personal()).records
    } catch {
        error.value = true
    }
})
async function toggle(row: Shortcut) {
    try {
        rows.value = (await personal('/registro', { ref: row.ref, favorite: !row.favorite })).records
    } catch {
        error.value = true
        rows.value = []
    }
}
</script>
<template>
    <details v-if="rows.length" class="ds-panel mb-4">
        <summary class="cursor-pointer font-semibold text-brand">Favoritos y recientes</summary>
        <div class="mt-3 grid gap-4 sm:grid-cols-2">
            <div v-for="group in [true, false]" :key="String(group)">
                <h2 class="font-semibold">{{ group ? 'Favoritos' : 'Recientes' }}</h2>
                <div
                    v-for="row in rows.filter((r) => r.favorite === group)"
                    :key="row.ref"
                    class="flex items-center gap-2 border-b border-line py-1"
                >
                    <button
                        class="p-2 text-brand"
                        :aria-label="(group ? 'Quitar de favoritos ' : 'Fijar ') + row.name"
                        @click="toggle(row)"
                    >
                        <Star :size="17" :fill="group ? 'currentColor' : 'none'" />
                    </button>
                    <Link
                        class="text-brand wrap-anywhere"
                        :href="row.url"
                        @click="personal('/registro', { ref: row.ref }).catch(() => (error = true))"
                    >
                        {{ row.label }} · {{ row.name }}
                    </Link>
                </div>
            </div>
        </div>
    </details>
    <p v-if="error" role="status" class="text-muted">No se pudieron recuperar tus accesos. Actualiza la página.</p>
</template>
