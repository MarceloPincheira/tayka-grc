<script setup lang="ts">
import { computed, nextTick, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowLeft, Plus } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import PageTitle from '../Workspace/Shared/PageTitle.vue'
import CreateCampaign from './Training/CreateCampaign.vue'
import Overview from './Training/Overview.vue'
import CourseDetail from './Training/CourseDetail.vue'
import { campaignUrl, type Program } from './Training/program'

const props = defineProps<Program>()
const creating = ref(false)
const mine = computed(() => props.filters.scope === 'mine' || !props.hasPlan)

async function cancel() {
    creating.value = false
    await nextTick()
    document.getElementById('nuevo-registro')?.focus()
}
</script>

<template>
    <div class="min-w-0 wrap-anywhere">
        <template v-if="detail">
            <Link class="mb-3 inline-flex items-center gap-2 py-1 text-sm font-semibold text-brand hover:underline"
                :href="campaignUrl({ ...filters, year }, page)">
                <ArrowLeft aria-hidden="true" :size="16" /> Volver al listado
            </Link>
            <PageTitle :title="detail.name" :description="detail.company + ' · Responsable del curso · ' + detail.owner" />
            <CourseDetail :key="detail.id" :course="detail" :abilities="abilities" :personal="mine" :today="today" />
        </template>
        <template v-else-if="creating">
            <PageTitle title="Crear campaña" description="Antes de publicar podrás revisar la convocatoria y los requisitos para obtener el certificado." />
            <CreateCampaign :companies="companies" :areas="areas" :positions="positions" :roster="roster" @cancel="cancel" />
        </template>
        <template v-else>
            <PageTitle title="Capacitación" :description="mine
                ? 'Abre un curso para estudiar el material, consultar tu avance o descargar tu certificado.'
                : 'Consulta el avance de las campañas y abre una para revisar a sus participantes.'">
                <TButton v-if="companies.length && !mine" id="nuevo-registro" @click="creating = true">
                    <template #icon><Plus /></template>Crear campaña
                </TButton>
            </PageTitle>
            <Overview :book="props" :mine="mine" />
        </template>
    </div>
</template>
