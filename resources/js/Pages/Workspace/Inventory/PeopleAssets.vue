<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link } from '@inertiajs/vue3'
import { ArrowRight, Search } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import TField from '../../../Design/TField.vue'
import { filterPeople, type PersonAsset } from './people'
import type { Company } from '../types'

const props = defineProps<{ people: PersonAsset[], companies: Company[], sgsiGroup?: string | null }>()
const company = ref('')
const query = ref('')
const names = computed(() => new Map(props.companies.map(item => [item.id, item.name])))
const rows = computed(() => filterPeople(props.people, company.value, query.value))
const count = computed(() => new Set(rows.value.map(item => item.person_id)).size)
</script>

<template>
    <section class="ds-panel grid min-w-0 gap-4 wrap-anywhere">
        <header>
            <h2 class="ds-title">Activos de personas
                <span role="status" class="text-sm font-medium text-muted">· {{ count }} {{ count === 1 ? 'persona' : 'personas' }}</span>
            </h2>
            <p class="ds-description">Cada persona aparece una vez por empresa donde ejerce un cargo vigente. Para actualizar la nómina, edita su ficha en Organización.</p>
        </header>
        <div v-if="people.length" class="grid items-end gap-3" :class="sgsiGroup ? 'sm:grid-cols-[1fr_auto]' : 'sm:grid-cols-[1fr_1fr_auto]'">
            <TField v-model="query" type="search" label="Buscar persona o cargo" autocomplete="off">
                <template #icon><Search /></template>
            </TField>
            <label v-if="!sgsiGroup" class="grid min-w-0 gap-1.5 text-sm font-medium">Empresa de ejercicio
                <select v-model="company" class="ds-input w-full min-w-0 font-normal">
                    <option value="">Todas las empresas</option>
                    <option v-for="item in companies" :key="item.id" :value="String(item.id)">{{ item.name }}</option>
                </select>
            </label>
            <TButton v-if="company || query" variant="ghost" @click="query = company = ''">Limpiar filtros</TButton>
        </div>
        <p v-if="!people.length" class="rounded-lg bg-soft p-4 text-muted">Abre «Gestionar nómina» y asigna un cargo a una persona para verla aquí cuando empiece su asignación.</p>
        <p v-else-if="!rows.length" class="text-muted">Sin coincidencias. Cambia la búsqueda o limpia los filtros.</p>
        <div v-else>
            <div aria-hidden="true" class="hidden grid-cols-[1fr_1fr_1fr] gap-4 rounded-lg bg-soft p-3 text-xs font-semibold text-muted md:grid">
                <span>Persona</span><span>Empresa</span><span>Cargos vigentes</span>
            </div>
            <ul class="divide-y divide-line">
                <li v-for="item in rows" :key="item.person_id + '-' + item.company_id"
                    class="grid gap-1 px-3 py-4 md:grid-cols-3 md:gap-4">
                    <Link :href="'/organizacion?tab=personas&persona=' + item.person_id" :aria-label="'Ver ficha de ' + item.name"
                        class="flex items-start gap-2 font-semibold text-brand hover:underline">
                        {{ item.name }} <ArrowRight :size="16" aria-hidden="true" class="mt-0.5 shrink-0" />
                    </Link>
                    <span>{{ names.get(item.company_id) }}</span>
                    <span class="text-muted">{{ item.positions.join(' · ') }}</span>
                </li>
            </ul>
        </div>
    </section>
</template>
