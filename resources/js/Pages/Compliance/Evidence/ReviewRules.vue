<script setup lang="ts">
import { computed, ref } from 'vue'
import { Pencil, Search } from 'lucide-vue-next'
import WorkDialog from '../Shared/WorkDialog.vue'
import TButton from '../../../Design/TButton.vue'
import TField from '../../../Design/TField.vue'
import TStatus from '../../../Design/TStatus.vue'
import PostForm from './PostForm.vue'
import { matches, type Evidence } from '../types'

const props = defineProps<Pick<Evidence,'companies'|'rules'|'roles'|'scopes'>>()
const search = ref('')
const editing = ref<number>()
const scope = ref<number>()
const saved = ref<number>()
const dirty = ref(false)
function open(id: number) {
    scope.value = undefined
    saved.value = undefined
    dirty.value = false
    editing.value = id
}
function done(id: number) {
    saved.value = id
    editing.value = undefined
}
const visible = computed(() => props.companies.filter(c=>matches(c.name,search.value)).map(company=>({
    ...company,
    scopes: props.scopes.filter(s=>s.company_id===company.id),
    rule: props.rules.find(r=>r.company_id===company.id),
})))
</script>

<template>
    <section class="ds-panel grid gap-5">
        <div>
            <h2>Segregación y prórrogas</h2>
            <p class="ds-description">Por defecto, otra persona revisa las evidencias y decide las prórrogas, también durante una suplencia.</p>
        </div>
        <TField v-if="companies.length>1" v-model="search" type="search" label="Buscar empresa">
            <template #icon><Search/></template>
        </TField>
        <p v-if="!visible.length" role="status" class="empty">{{search?'Sin coincidencias. Prueba otro nombre.':'No hay empresas disponibles para configurar reglas.'}}</p>
        <article v-for="c in visible" :key="c.id" class="flex flex-wrap items-center gap-3 border-t border-line pt-4">
            <h3 class="min-w-0 grow wrap-anywhere">{{c.name}}</h3>
            <span v-if="saved===c.id" role="status" class="text-sm text-success">Cambios guardados</span>
            <TStatus :tone="c.rule?.segregation===false?'warning':'neutral'">
                {{c.rule?.segregation===false?'Autoaprobación permitida':'Otro aprobador'}}
            </TStatus>
            <TButton size="sm" variant="secondary" :aria-label="'Editar reglas de '+c.name" aria-haspopup="dialog" @click="open(c.id)">
                <template #icon><Pencil/></template>Editar reglas
            </TButton>
            <WorkDialog v-if="editing===c.id" :title="'Editar reglas de '+c.name" :dirty @close="editing=undefined">
                <label v-if="c.scopes.length" class="mb-4">Regla que quieres editar
                    <select v-model="scope">
                        <option :value="undefined">Toda la empresa</option>
                        <option v-for="s in c.scopes" :key="s.id" :value="s.id">{{s.service}} · {{s.period_from}} al {{s.period_until}}</option>
                    </select>
                </label>
                <PostForm v-if="!scope" key="company" action="/evidencias/reglas" @input="dirty=true" @saved="done(c.id)" submit="Guardar reglas de empresa">
                    <input type="hidden" name="company_id" :value="c.id">
                    <label>Segregación<select name="segregation">
                        <option value="1">Exigir otro aprobador</option>
                        <option value="0" :selected="c.rule?.segregation===false">Permitir autoaprobación</option>
                    </select></label>
                    <label>Rol que decide prórrogas<select name="extension_role">
                        <option v-for="role in roles" :key="role" :selected="role===(c.rule?.extension_role??'oficial')">{{role}}</option>
                    </select></label>
                    <template #actions="{processing}"><TButton variant="ghost" :disabled="processing" @click="editing=undefined">Cancelar</TButton></template>
                </PostForm>
                <PostForm v-else :key="scope" action="/evidencias/reglas" @input="dirty=true" @saved="done(c.id)" submit="Guardar rol del alcance">
                    <input type="hidden" name="company_id" :value="c.id">
                    <input type="hidden" name="scope_id" :value="scope">
                    <input type="hidden" name="segregation" value="1">
                    <label>Rol que decide prórrogas<select name="extension_role">
                        <option value="">Usar regla de empresa</option>
                        <option v-for="role in roles" :key="role" :selected="role===c.scopes.find(s=>s.id===scope)?.extension_role">{{role}}</option>
                    </select></label>
                    <p class="text-sm text-muted">Este cambio solo afecta a las prórrogas del alcance elegido. La regla de segregación de la empresa se mantiene.</p>
                    <template #actions="{processing}"><TButton variant="ghost" :disabled="processing" @click="editing=undefined">Cancelar</TButton></template>
                </PostForm>
            </WorkDialog>
        </article>
    </section>
</template>
