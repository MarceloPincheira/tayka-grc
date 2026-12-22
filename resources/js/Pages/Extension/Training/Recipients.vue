<script setup lang="ts">
import { computed } from 'vue'
import { UsersRound } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import type { Item } from '../shared/types'
import type { audience } from '../shared/training'

const props = defineProps<{ company: number; people: ReturnType<typeof audience>; positions: Item[]; areas: Item[] }>()
const chosen = defineModel<{ areas: number[]; positions: number[] }>({ required: true })
const filters = computed(() => chosen.value.areas.length + chosen.value.positions.length)
const groups = { areas: 'Áreas', positions: 'Cargos' } as const
</script>

<template>
    <section class="col-span-full grid min-w-0 gap-4 border-t border-line pt-5 sm:grid-cols-2">
        <div class="col-span-full flex flex-wrap items-center justify-between gap-2">
            <h2 class="ds-title flex items-center gap-2"><UsersRound aria-hidden="true" :size="19" /> Participantes</h2>
            <TButton v-if="filters" variant="ghost" size="sm" @click="chosen = { areas: [], positions: [] }">Limpiar filtros ({{ filters }})</TButton>
        </div>
        <p v-if="!company" class="ds-description col-span-full">Selecciona una empresa para ver quiénes pueden participar.</p>
        <template v-if="company">
            <p class="ds-description col-span-full">
                {{ filters ? 'Participan quienes coincidan con al menos un área o cargo marcado. Limpia los filtros para incluir a toda la empresa.' : 'Se incluirá a toda la empresa. Para convocar a un grupo, marca una o más áreas o cargos.' }}
            </p>
            <fieldset v-for="(label, key) in groups" :key="key" class="min-w-0 rounded-lg border border-line px-3 py-2">
                <legend class="px-1 text-sm font-medium">{{ label }}</legend>
                <div class="grid max-h-40 gap-1 overflow-y-auto">
                    <p v-if="!props[key].length" class="py-1 text-sm text-muted">Sin opciones disponibles</p>
                    <label v-for="item in props[key]" :key="item.id" class="flex min-h-9 cursor-pointer items-center gap-2 rounded-md px-1 text-sm hover:bg-soft">
                        <input v-model="chosen[key]" type="checkbox" :name="key + '[]'" :value="item.id" class="size-4 shrink-0 accent-brand" />
                        {{ item.name }}
                    </label>
                </div>
            </fieldset>
            <div class="col-span-full rounded-lg bg-soft p-4">
                <p aria-live="polite" class="font-semibold text-brand">
                    {{ people.length === 1 ? '1 persona convocada' : people.length + ' personas convocadas' }}
                </p>
                <p v-if="!people.length" class="ds-description mt-1">
                    Revisa los filtros o registra una asignación vigente en Organización antes de publicar.
                </p>
                <template v-else>
                    <ul class="my-2 max-h-44 divide-y divide-line overflow-auto text-sm">
                        <li v-for="person in people" :key="person.id" class="flex flex-wrap justify-between gap-x-2 py-2">
                            <span>{{ person.name }}</span>
                            <span class="text-muted">{{ person.positions.join(' · ') }}</span>
                        </li>
                    </ul>
                    <p class="text-sm text-muted">
                        Cada persona se inscribe una vez. Para recibir el aviso y responder en línea necesita una cuenta vinculada.
                    </p>
                </template>
            </div>
        </template>
    </section>
</template>
