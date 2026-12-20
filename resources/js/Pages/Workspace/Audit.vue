<script setup lang="ts">
import { useForm, Link } from '@inertiajs/vue3'
import TButton from '../../Design/TButton.vue'
import TField from '../../Design/TField.vue'
import TStatus from '../../Design/TStatus.vue'
import PageTitle from './PageTitle.vue'
import Pager from './Pager.vue'
import { dateTime, type Pagination } from './types'
type Entry = { id: number; actor: string; user_id: number; event:string; object_type:string; object_id:string; result:string; created_at:string; changes:string }
const props=defineProps<{ rows:Pagination<Entry>; filters:Record<string,string> }>()
const form=useForm({event:props.filters.event??'',actor:props.filters.actor??'',object:props.filters.object??''})
</script>
<template>
    <PageTitle title="Bitácora" description="Historial de operaciones y consultas sensibles." />
    <section class="ds-panel">
        <form @submit.prevent="form.get('/bitacora')" class="mb-6 grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-5">
            <TField label="Evento" v-model="form.event" />
            <TField label="ID de usuario" v-model="form.actor" inputmode="numeric" />
            <TField label="ID del objeto" v-model="form.object"/>
            <TButton type="submit">Filtrar</TButton><Link href="/bitacora" class="py-3 text-center font-semibold text-brand">Limpiar filtros</Link>
        </form>
        <p v-if="!rows.data.length" class="py-6 text-muted">Sin registros para los filtros elegidos.</p>
        <details v-for="row in rows.data" :key="row.id" class="border-t border-line">
            <summary class="grid items-center gap-2 py-4 hover:bg-soft sm:grid-cols-2 xl:grid-cols-[1fr_1fr_1.2fr_1fr_auto]">
                <time class="text-xs text-muted">{{ dateTime(row.created_at) }}</time>
                <span class="truncate">{{ row.actor ?? 'Sistema' }} {{ row.user_id ? '· '+row.user_id:'' }}</span>
                <strong class="wrap-anywhere">{{ row.event }}</strong>
                <span class="wrap-anywhere text-muted">{{ row.object_type }} · {{ row.object_id }}</span>
                <TStatus class="justify-self-start" :tone="row.result==='ok'?'success':'warning'">{{ row.result==='ok'?'Registrado':'Revisar' }}</TStatus>
            </summary>
            <pre class="mb-3 overflow-auto rounded-lg bg-soft p-4 text-xs whitespace-pre-wrap wrap-anywhere">{{ JSON.stringify(JSON.parse(row.changes),null,2) }}</pre>
        </details>
        <Pager :page="rows"/>
    </section>
</template>
