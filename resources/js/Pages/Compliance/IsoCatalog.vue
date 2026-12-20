<script setup lang="ts">
import { computed, nextTick, ref, watch } from 'vue'
import { ChevronRight, Search } from 'lucide-vue-next'
import TButton from '../../Design/TButton.vue'
import TField from '../../Design/TField.vue'
import IsoReference from './IsoReference.vue'
import WorkDialog from './WorkDialog.vue'
import { isoEntries, type Edition, type IsoGroup } from './types'

const props = defineProps<{ editions:Edition[]; hasScopes:boolean }>()
const emit = defineEmits<{ decide:[number] }>()
const groups = { all:'Todos', requirement:'Requisitos del SGSI', annex:'Controles del Anexo A' }
const group = ref<IsoGroup>('all')
const search = ref('')
const section = ref('')
const selected = ref<Edition>()
const applyEdition = ref(false)
const page = ref(1)
const pageSize = 12
const results = ref<HTMLElement>()
const entries = computed(() => isoEntries(props.editions, 'all', '', ''))
const versions = computed(() => [...new Set(entries.value.map(e => e.edition))])
const chapters = computed(() => [...new Set(entries.value.filter(e => group.value==='all' || e.framework===group.value)
    .map(e => e.section).filter((name):name is string => !!name))])
const filtered = computed(() => isoEntries(entries.value, group.value, section.value, search.value))
const totalPages = computed(() => Math.ceil(filtered.value.length / pageSize))
const shown = computed(() => filtered.value.slice((page.value-1)*pageSize, page.value*pageSize))
const count = (key:IsoGroup) => entries.value.filter(e => key==='all' || e.framework===key).length
watch([group, search, section], () => { page.value = 1 })
function clear() {
    group.value = 'all'
    search.value = section.value = ''
}
async function go(target:number) {
    page.value = target
    await nextTick()
    results.value?.focus()
}
function closeReference() {
    if (applyEdition.value && selected.value) emit('decide', selected.value.id)
    applyEdition.value = false
    selected.value = undefined
}
</script>

<template>
    <section class="ds-panel grid gap-5">
        <div>
            <h2>Catálogo ISO</h2>
            <p v-if="versions.length" class="mt-1 font-semibold text-brand">{{ versions.join(' · ') }}</p>
            <p class="ds-description mt-1">Los capítulos 4 a 10 siguen la estructura del Anexo SL. El Anexo A reúne las familias 5 a 8 con orientación de NCh-ISO/IEC 27002:2022.</p>
        </div>
        <p v-if="!entries.length" class="empty">El catálogo ISO aún no está instalado. Solicita la carga de las ediciones al administrador.</p>
        <template v-else>
            <div class="flex flex-wrap gap-2" role="group" aria-label="Tipo de referencia">
                <TButton v-for="(title,key) in groups" :key="key" :aria-pressed="group===key"
                    :variant="group===key?'primary':'secondary'" @click="group=key; section=''">
                    {{ title }} · {{ count(key) }}
                </TButton>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_auto] lg:items-end">
                <TField v-model="search" label="Buscar por código o nombre" placeholder="Ej. 4.1 o A.5.1">
                    <template #icon><Search aria-hidden="true"/></template>
                </TField>
                <label>{{ group==='all'?'Capítulo o familia':group==='requirement'?'Capítulo':'Familia' }}
                    <select v-model="section">
                        <option value="">Todos los apartados</option>
                        <option v-for="chapter in chapters" :key="chapter" :value="chapter">{{ chapter }}</option>
                    </select>
                </label>
                <TButton variant="ghost" @click="clear">Limpiar filtros</TButton>
            </div>
            <div>
                <p ref="results" role="status" tabindex="-1" class="mb-2 text-muted">
                    {{ filtered.length ? filtered.length===1 ? '1 referencia' : filtered.length+' referencias' : 'Sin coincidencias' }}
                    <span v-if="totalPages>1"> · Página {{ page }} de {{ totalPages }}</span>
                </p>
                <p v-if="!shown.length" class="empty">Prueba con otro código o nombre, o limpia los filtros para recuperar el catálogo.</p>
                <ul class="divide-y divide-line">
                    <li v-for="entry in shown" :key="entry.id">
                        <button type="button" aria-haspopup="dialog" class="grid w-full grid-cols-[1fr_auto] items-center gap-2 rounded-lg px-2 py-3 text-left hover:bg-soft focus-visible:outline-2 focus-visible:outline-brand sm:grid-cols-[5rem_1fr_auto]"
                            @click="selected=entry">
                            <span class="font-bold text-brand tabular-nums">{{ entry.code }}</span>
                            <span class="col-start-1 grid min-w-0 gap-1 sm:col-auto">
                                <span class="font-semibold">{{ entry.name }}</span>
                                <span class="text-sm text-muted">
                                    {{ entry.framework==='requirement'?'Requisito · Capítulo':'Anexo A · Familia' }} {{ entry.section }}
                                    <template v-if="versions.length>1"> · {{ entry.edition }}</template>
                                </span>
                            </span>
                            <ChevronRight aria-hidden="true" class="col-start-2 row-span-2 row-start-1 text-brand sm:col-auto sm:row-auto" :size="18"/>
                        </button>
                    </li>
                </ul>
            </div>
            <div v-if="totalPages>1" class="flex flex-wrap items-center justify-between gap-2">
                <TButton variant="secondary" :disabled="page===1" @click="go(page-1)">Anterior</TButton>
                <span class="text-muted tabular-nums">{{ page }} / {{ totalPages }}</span>
                <TButton variant="secondary" :disabled="page===totalPages" @click="go(page+1)">Siguiente</TButton>
            </div>
        </template>
    </section>
    <WorkDialog v-if="selected" :title="selected.code+' · '+selected.name" @close="closeReference">
        <IsoReference :edition-id="selected.id"/>
        <form method="dialog" class="mt-5 flex flex-wrap items-center gap-3 border-t border-line pt-4">
            <TButton v-if="hasScopes" type="submit" @click="applyEdition=true">Registrar aplicabilidad</TButton>
            <p v-else class="text-muted">Para registrar la aplicabilidad necesitas una empresa y un alcance del SGSI. Puedes crear el alcance en Marcos y alcances.</p>
            <TButton type="submit" variant="secondary">Cerrar ficha</TButton>
        </form>
    </WorkDialog>
</template>
