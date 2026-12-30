<script setup lang="ts">
import { computed, ref, useId } from 'vue'
import TField from '../../../Design/TField.vue'
import { matches, nameFor, type DocumentVersion, type Evidence } from '../types'
import { confirmationSummary } from './readingAudience'

const props = defineProps<{
    data: Pick<Evidence, 'companies' | 'areas' | 'positions' | 'users'>
    prior?: DocumentVersion
    procedure: boolean
}>()
const audience = ref(props.prior?.organization_wide ? '1' : '0')
const confirmation = ref(props.prior?.confirmation === false ? '0' : '1')
const readingDays = ref<number | ''>(props.prior?.reading_days ?? 10)
const readerSearch = ref('')
const company = ref<number | ''>(props.prior?.target_company_id ?? '')
const area = ref<number | ''>(props.prior?.area_id ?? '')
const position = ref<number | ''>(props.prior?.position_id ?? '')
const daysHint = useId()
const summary = computed(() => confirmationSummary({
    company: company.value ? nameFor(props.data.companies, company.value) : undefined,
    area: area.value ? nameFor(props.data.areas, area.value) : undefined,
    position: position.value ? nameFor(props.data.positions, position.value) : undefined,
}))
</script>

<template>
    <section class="col-span-full grid gap-4 border-t border-line pt-4">
        <div>
            <h3>4. {{ procedure ? 'Acceso de lectura' : 'Distribución y lectura' }}</h3>
            <p v-if="procedure" class="ds-description">
                Las personas con permiso de lectura podrán consultar el procedimiento cuando esté vigente.
            </p>
            <p v-else class="ds-description">
                Elige quién podrá leer esta versión y si debe confirmar la lectura. Todos los lectores recibirán un aviso al aprobarla.
            </p>
        </div>
        <template v-if="!procedure">
            <div class="grid gap-4 sm:grid-cols-2">
                <label>Acceso al publicar
                    <select v-model="audience" name="organization_wide">
                        <option value="0">Solo cuentas con permiso de lectura</option>
                        <option value="1">Toda la organización</option>
                    </select>
                </label>
                <label>Confirmación de lectura
                    <select v-model="confirmation" name="confirmation">
                        <option value="1">Requerir confirmación</option>
                        <option value="0">Solo avisar</option>
                    </select>
                </label>
            </div>
            <p v-if="audience === '1'" class="rounded-lg bg-soft p-3 text-sm">
                Podrá leer esta versión el personal de todas las empresas con una cuenta habilitada y un contrato o asignación vigente.
            </p>
        </template>
        <details v-if="!prior && data.users.length">
            <summary>Conceder acceso de lectura individual</summary>
            <TField v-if="data.users.length > 5" v-model="readerSearch" type="search" label="Buscar lectores" @keydown.enter.prevent/>
            <fieldset class="mt-2 max-h-48 overflow-y-auto rounded-lg border border-slate-300 bg-white p-3">
                <legend class="sr-only">Personas con acceso al documento</legend>
                <p v-if="readerSearch && !data.users.some(u => matches(u.name, readerSearch))" class="text-muted" role="status">
                    Sin coincidencias. La selección se conserva.
                </p>
                <label v-for="user in data.users" v-show="matches(user.name, readerSearch)" :key="user.id">
                    <input type="checkbox" name="reader_ids[]" :value="user.id">{{ user.name }}
                </label>
            </fieldset>
        </details>
        <template v-if="!procedure && confirmation === '1'">
            <div class="grid items-center gap-2 sm:grid-cols-[minmax(14rem,1fr)_2fr] sm:gap-5">
                <label>Días para confirmar la lectura
                    <input v-model="readingDays" type="number" name="reading_days" required min="1" max="3650" :aria-describedby="daysHint">
                </label>
                <p :id="daysHint" class="text-sm leading-relaxed text-muted">
                    El plazo se cuenta en días corridos. Empieza cuando la versión está publicada y vigente
                    y la persona tiene acceso y cumple los filtros seleccionados.
                </p>
            </div>
            <fieldset class="rounded-xl border border-line p-4">
                <legend class="px-1 font-semibold">¿Quién debe confirmar la lectura?</legend>
                <p class="text-sm text-muted">
                    Deja los tres filtros en «Todas» o «Todos» para incluir a cada lector. Estos filtros no conceden acceso.
                </p>
                <div class="my-3 grid gap-3 md:grid-cols-3">
                    <label>Empresa
                        <select v-model="company" name="target_company_id">
                            <option value="">Todas</option>
                            <option v-for="item in data.companies" :key="item.id" :value="item.id">{{ item.name }}</option>
                        </select>
                    </label>
                    <label>Área
                        <select v-model="area" name="area_id">
                            <option value="">Todas</option>
                            <option v-for="item in data.areas" :key="item.id" :value="item.id">{{ item.name }}</option>
                        </select>
                    </label>
                    <label>Cargo
                        <select v-model="position" name="position_id">
                            <option value="">Todos</option>
                            <option v-for="item in data.positions" :key="item.id" :value="item.id">{{ item.name }}</option>
                        </select>
                    </label>
                </div>
                <p role="status" class="rounded-lg bg-soft p-3 text-sm font-medium">{{ summary }}</p>
            </fieldset>
        </template>
        <template v-else-if="!procedure">
            <input type="hidden" name="reading_days" :value="prior?.reading_days ?? 10">
            <p class="text-sm text-muted">Los lectores recibirán el aviso sin tener que confirmar la lectura.</p>
        </template>
    </section>
</template>
