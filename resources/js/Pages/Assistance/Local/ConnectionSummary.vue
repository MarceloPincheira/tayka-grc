<script setup lang="ts">
import TStatus from '../../../Design/TStatus.vue'
import { dateTime } from '../../Workspace/types'
import { client, type LocalConnection } from '../helpers'

defineProps<{ connection: LocalConnection; heading: 'h3' | 'h4' }>()
</script>

<template>
    <component :is="heading" class="flex flex-wrap items-center gap-2">
        <strong>{{ client[connection.client] }} #{{ connection.id }}</strong>
        <TStatus v-if="connection.connected" tone="success">Activa</TStatus>
        <TStatus v-else tone="warning">Esperando al conector</TStatus>
    </component>
    <p class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-muted">
        <span class="wrap-anywhere">{{ connection.destination }}</span>
        <span>
            {{ connection.connected ? 'Vence el' : 'Completa la conexión antes del' }}
            <time :datetime="connection.expires_at">{{ dateTime(connection.expires_at) }}</time>
        </span>
    </p>
</template>
