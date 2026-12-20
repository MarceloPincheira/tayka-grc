<script setup lang="ts">
import { computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'

const props = defineProps<{
    positions: {id:number; name:string}[]
    staffed: Record<number,number[]>
    companyId?: number|string|null
    positionId?: number|string|null
}>()
const page = usePage<{ auth?: { roles:string[] } }>()
const officer = computed(() => page.props.auth?.roles.includes('oficial'))
const vacant = computed(() => !!props.companyId && !!props.positionId
    && !props.staffed[Number(props.companyId)]?.includes(Number(props.positionId)))
</script>

<template>
    <div v-if="!positions.length || vacant" role="status" class="grid gap-1 rounded-lg bg-soft p-3 text-sm font-normal text-muted">
        <template v-if="!positions.length">
            <p>El catálogo de cargos está vacío.</p>
            <Link v-if="officer" href="/organizacion?tab=asignaciones&catalog=positions" class="font-semibold text-brand underline">Crear cargo en Organización</Link>
            <p v-else>Solicita al oficial de seguridad que registre el cargo en Organización.</p>
        </template>
        <template v-else>
            <p>Sin titular vigente en esta empresa. Puedes guardar el cargo, pero queda pendiente asignar un titular.</p>
            <Link v-if="officer" href="/organizacion?tab=asignaciones" class="font-semibold text-brand underline">Gestionar asignaciones</Link>
        </template>
    </div>
</template>
