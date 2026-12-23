<script setup lang="ts">
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { BookOpen, Files, FileSignature, LayoutTemplate } from 'lucide-vue-next'
import '../compliance.css'

const props = defineProps<{ active: string; documents?: boolean; templates?: boolean; saving?: boolean }>()
const emit = defineEmits<{ select: [id: string] }>()
const page = usePage<{ auth: { nav: string[] } }>()
const views = computed(() => {
    const nav = page.props.auth.nav
    if (!nav.includes('/evidencias')) return []
    const templates = props.templates || nav.includes('/evidencias?view=plantillas')
    const documents = props.documents || templates || nav.includes('/evidencias?view=documentos')
    return [
        { id: 'lecturas', label: 'Mis lecturas', icon: BookOpen },
        ...(documents ? [{ id: 'documentos', label: 'Documentos', icon: Files }] : []),
        ...(nav.includes('/revision-documental') ? [{ id: 'revision', label: 'Revisión documental', icon: FileSignature }] : []),
        ...(templates ? [{ id: 'plantillas', label: 'Plantillas', icon: LayoutTemplate }] : []),
    ]
})
</script>
<template>
    <div v-if="views.length > 1" class="compliance">
        <nav aria-label="Vistas de biblioteca" class="max-sm:grid max-sm:grid-cols-2">
            <button v-for="view in views" :key="view.id" type="button" :disabled="saving"
                :aria-current="active === view.id ? 'page' : undefined"
                @click="active !== view.id && emit('select', view.id)">
                <component :is="view.icon" :size="16" class="hidden shrink-0 sm:block" aria-hidden="true"/>
                {{ view.label }}
            </button>
        </nav>
    </div>
</template>
