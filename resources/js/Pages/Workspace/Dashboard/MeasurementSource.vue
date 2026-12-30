<script setup lang="ts">
import { onMounted, onUnmounted, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import WorkDialog from '../../Compliance/Shared/WorkDialog.vue'
import TButton from '../../../Design/TButton.vue'
import { calendarDate, type Indicator } from '../types'
import { indicatorValue } from './indicatorValue'

type SourcePage = {
    rows: { id: number; title: string; date: string; href: string | null }[]
    total: number; page: number; pages: number
}
const props = defineProps<{ item: Indicator; row: Indicator['history'][number]; company: string }>()
defineEmits<{ close: [] }>()
const data = ref<SourcePage>()
const error = ref('')
const controller = new AbortController()

async function load(page = 1) {
    error.value = ''
    data.value = undefined
    try {
        const path = '/indicadores/' + props.item.id + '/mediciones/' + props.row.id + '/origen?page=' + page
        const response = await fetch(path, {
            signal: controller.signal, headers: { Accept: 'application/json' }, cache: 'no-store',
        })
        if (response.status === 403) {
            error.value = 'Ya no tienes permiso para consultar el origen de esta medición.'
            return
        }
        if (!response.ok || response.redirected) throw new Error()
        data.value = await response.json()
    } catch {
        if (!controller.signal.aborted) error.value = 'No se pudo consultar la fuente. Vuelve a intentarlo.'
    }
}
onMounted(() => load())
onUnmounted(() => controller.abort())
</script>

<template>
    <WorkDialog panel title="Origen de la medición" @close="$emit('close')">
        <h3 class="font-semibold wrap-anywhere">{{ item.name }} · {{ company }}</h3>
        <p class="ds-description">{{ calendarDate(row.period_from) }} al {{ calendarDate(row.period) }}</p>
        <div class="my-4 rounded-xl bg-soft p-4 tabular-nums">
            <p>Medición guardada · {{ indicatorValue(item, row.value) }}</p>
            <p v-if="data">Fuente actual · {{ indicatorValue(item, data.total) }}</p>
            <p v-if="data && data.total !== Number(row.value)" class="mt-2 text-sm text-warning">
                La cantidad de registros cambió desde la medición. Se conserva el valor original.
            </p>
        </div>
        <div v-if="error" role="alert">
            <p class="text-danger">{{ error }}</p>
            <TButton class="mt-2" variant="secondary" @click="load()">Reintentar</TButton>
        </div>
        <p v-else-if="!data" role="status">Consultando la fuente…</p>
        <p v-else-if="!data.total" role="status">Sin registros en este período.</p>
        <template v-else>
            <p v-if="row.metric === 'document_readings' && data.rows.some(record => record.href)" class="ds-description">
                Abre la versión del documento y busca el número de lectura en «Confirmaciones y constancias externas».
            </p>
            <ul class="divide-y divide-line">
                <li v-for="record in data.rows" :key="record.id" class="py-3 wrap-anywhere">
                    <p class="text-sm text-muted">{{ calendarDate(record.date) }} · {{ row.metric === 'incidents' ? 'Incidente' : 'Lectura' }} #{{ record.id }}</p>
                    <Link v-if="record.href" :href="record.href" class="font-semibold text-brand hover:underline">{{ record.title }}</Link>
                    <span v-else>{{ record.title }}</span>
                </li>
            </ul>
            <nav v-if="data.pages > 1 || data.page > 1" aria-label="Páginas del origen" class="flex flex-wrap items-center justify-between gap-2 border-t border-line pt-3">
                <TButton variant="secondary" size="sm" :disabled="data.page <= 1" @click="load(data.page - 1)">Anterior</TButton>
                <span role="status" class="text-sm">Página {{ data.page }} de {{ data.pages }}</span>
                <TButton variant="secondary" size="sm" :disabled="data.page >= data.pages" @click="load(data.page + 1)">Siguiente</TButton>
            </nav>
        </template>
    </WorkDialog>
</template>
