<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3'
import PositionField from '../../../Design/PositionField.vue'
import {computed,ref} from 'vue'
import {ChevronRight} from 'lucide-vue-next'
import {legalStatus,type LegalCell,type Legal} from '../types'
import type {Name} from '../types'
import TStatus from '../../../Design/TStatus.vue'
import TButton from '../../../Design/TButton.vue'
import TSortHeader from '../../../Design/TSortHeader.vue'
import { useTableSort } from '../../../Design/tableSort'
import WorkDialog from '../Shared/WorkDialog.vue'
import PostForm from '../Evidence/PostForm.vue'
import TextInput from '../Shared/TextInput.vue'

const props=defineProps<{cells:LegalCell[]; preferred?:number; filtered:boolean; obligations:Legal[]; manage:boolean; positions:Name[]; staffed:Record<number,number[]>}>()
defineEmits<{open:[id:number]}>()
const dialog=ref(false)
const editing=ref<Legal>()
const page = usePage()
const requested = new URL(page.url, location.origin).searchParams.get('item')
const detail = ref(props.obligations.find(item => String(item.id) === requested))
function closeDetail() {
    detail.value = undefined
    const url = new URL(page.url, location.origin)
    if (url.searchParams.has('item')) {
        url.searchParams.delete('item')
        router.replace({ url: url.pathname + url.search, preserveState: true, preserveScroll: true })
    }
}
const editable=computed(()=>props.cells.filter(cell=>cell.writable))
const byDecision=computed(()=>new Map(props.cells.map(c=>[c.id,c])))
const order = useTableSort(() => props.obligations, {
    regulation: item => [item.regulation, item.article],
    duty: item => [item.duty, item.owner],
    validity: item => [item.valid_from, item.valid_until],
    status: item => [legalStatus[item.status], item.version_id],
    action: item => [item.regulation, item.article],
})
const tone=(item:Legal)=>item.status==='compliant'?'success':item.status==='non_compliant'?'danger':'warning'
const date=(value:string)=>value.split('-').reverse().join('/')
const selected=ref<number>()
const duty=ref('')
const from=ref('')
const until=ref('')
const evidence=ref<number|'keep'|'clear'|''>('clear')
const cell=computed(()=>props.cells.find(c=>c.id===Number(selected.value)))
const label=(id:number)=>{
    const c=byDecision.value.get(id)
    return c ? [c.country,c.company,c.service,c.code].join(' · '):''
}
function open(item?:Legal){
    editing.value=item
    selected.value=item?.decision_id??editable.value.find(c=>c.id===props.preferred)?.id??editable.value[0]?.id
    duty.value=item?.duty??''
    from.value=item?.valid_from??cell.value?.period_from??''
    until.value=item?.valid_until??cell.value?.period_until??''
    evidence.value=item?'keep':'clear'
    dialog.value=true
}
defineExpose({create:()=>open()})
function changeScope(){
    evidence.value=editing.value?'':'clear'
    if(!editing.value){
        from.value=cell.value?.period_from??''
        until.value=cell.value?.period_until??''
    }
}
</script>
<template>
    <section class="grid gap-4">
        <div v-if="obligations.length" class="matrix-scroll" tabindex="0" role="region" aria-label="Obligaciones por control">
            <table class="record-table sm:min-w-[55rem]">
                <thead><tr>
                    <TSortHeader :order column="regulation" label="Norma y artículo" />
                    <TSortHeader :order column="duty" label="Obligación y responsable" />
                    <TSortHeader :order column="validity" label="Vigencia" />
                    <TSortHeader :order column="status" label="Estado y evidencia" />
                    <TSortHeader v-if="manage" :order column="action" label="Acción" />
                </tr></thead>
                <tbody><tr v-for="item in order.rows.value" :key="item.id">
                    <td class="sm:w-[30%]">
                        <button class="flex w-full items-center gap-2 text-left font-bold text-brand hover:underline"
                            aria-haspopup="dialog" :aria-label="'Ver obligación de '+item.regulation+' · '+item.article" @click="detail=item">
                            <span class="line-clamp-2 wrap-anywhere">{{item.regulation}}</span><ChevronRight :size="16" class="shrink-0" aria-hidden="true"/>
                        </button>
                        <p class="mt-1 line-clamp-1 text-xs text-muted">{{item.article}}</p>
                        <button v-if="byDecision.get(item.decision_id)?.openable" class="mt-1 line-clamp-1 text-left text-xs font-semibold text-brand hover:underline"
                            aria-haspopup="dialog" :aria-label="label(item.decision_id)" @click="$emit('open',item.decision_id)">
                            {{byDecision.get(item.decision_id)?.code}} · {{byDecision.get(item.decision_id)?.company}}
                        </button>
                        <span v-else class="text-xs">{{ label(item.decision_id) }}</span>
                    </td>
                    <td data-label="Obligación y responsable" class="sm:w-[36%]">
                        <p class="line-clamp-2">{{item.duty}}</p>
                        <p class="mt-1 line-clamp-1 text-xs font-medium text-muted">{{item.owner}}</p>
                    </td>
                    <td data-label="Vigencia">
                        <time :datetime="item.valid_from">{{date(item.valid_from)}}</time>
                        <span class="block whitespace-nowrap text-muted">al <time :datetime="item.valid_until">{{date(item.valid_until)}}</time></span>
                    </td>
                    <td data-label="Estado y evidencia">
                        <TStatus :tone="tone(item)" class="whitespace-nowrap">{{legalStatus[item.status]}}</TStatus>
                        <p class="mt-1.5 text-xs whitespace-nowrap text-muted">
                            <a v-if="item.version_id" :href="'/evidencias/versiones/'+item.version_id">Evidencia #{{item.version_id}}</a>
                            <span v-else>Sin evidencia visible</span>
                        </p>
                    </td>
                    <td v-if="manage"><TButton v-if="byDecision.get(item.decision_id)?.writable" size="sm" variant="secondary" :aria-label="'Editar obligación de '+item.regulation+' · '+item.article" @click="open(item)">Editar</TButton></td>
                </tr></tbody>
            </table>
        </div>
        <p v-else class="empty">{{filtered?'Sin coincidencias. Cambia la búsqueda o limpia los filtros.':cells.length?'No hay obligaciones para estos controles.':'Registra la aplicabilidad o ajusta los filtros para seleccionar un control.'}}</p>
    </section>
    <WorkDialog v-if="detail" panel title="Detalle de la obligación" @close="closeDetail">
        <div class="grid gap-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0 flex-1"><h3>{{detail.regulation}}</h3><p class="text-muted">{{detail.article}}</p></div>
                <TStatus :tone="tone(detail)">{{legalStatus[detail.status]}}</TStatus>
            </div>
            <dl class="grid gap-4 rounded-lg bg-soft p-4 sm:grid-cols-2">
                <div><dt class="ds-label">Responsable</dt><dd>{{detail.owner}}</dd></div>
                <div><dt class="ds-label">Vigencia</dt><dd>{{date(detail.valid_from)}} al {{date(detail.valid_until)}}</dd></div>
                <div class="col-span-full"><dt class="ds-label">País, empresa, alcance y control</dt>
                    <dd><button v-if="byDecision.get(detail.decision_id)?.openable" aria-haspopup="dialog" class="text-left font-semibold text-brand hover:underline"
                        @click="$emit('open',detail.decision_id); closeDetail()">{{label(detail.decision_id)}}</button><span v-else>{{label(detail.decision_id)}}</span></dd>
                </div>
            </dl>
            <section><h3>Obligación</h3><p class="mt-2 leading-6 whitespace-pre-wrap">{{detail.duty}}</p></section>
            <a v-if="detail.version_id" :href="'/evidencias/versiones/'+detail.version_id">Evidencia #{{detail.version_id}}</a>
            <p v-else class="text-muted">Sin evidencia visible</p>
            <TButton v-if="byDecision.get(detail.decision_id)?.writable" class="justify-self-start" @click="open(detail); closeDetail()">Editar obligación</TButton>
        </div>
    </WorkDialog>
    <WorkDialog v-if="dialog" :title="editing?'Editar obligación':'Agregar obligación'" @close="dialog=false">
        <PostForm :action="'/controles/obligaciones'+(editing?'/'+editing.id:'')" submit="Guardar obligación" :disabled="!positions.length" @saved="dialog=false">
            <label class="col-span-full">País, empresa, alcance y control<select v-model="selected" name="decision_id" required @change="changeScope">
                <option v-for="c in editable" :key="c.id" :value="c.id">{{label(c.id)}}</option>
            </select></label>
            <TextInput label="Norma" name="regulation" :value="editing?.regulation"/>
            <TextInput label="Artículo" name="article" :value="editing?.article"/>
            <label class="col-span-full">Obligación<textarea v-model="duty" name="duty" required maxlength="4000"/></label>
            <PositionField :positions :staffed :company-id="cell?.company_id" :value="editing ? editing.owner_position_id : cell?.owner_position_id"/>
            <label>Estado<select name="status" required><option v-for="(name,key) in legalStatus" :key="key" :value="key" :selected="key===editing?.status">{{name}}</option></select></label>
            <label>Vigente desde<input v-model="from" type="date" name="valid_from" required :max="cell?.period_until"></label>
            <label>Vigente hasta<input v-model="until" type="date" name="valid_until" required :min="cell && cell.period_from>from?cell.period_from:from"></label>
            <label class="col-span-full">Evidencia<select v-model="evidence" :name="typeof evidence==='number'?'version_id':undefined" required>
                <option value="" disabled>Elige el respaldo de este alcance</option>
                <option v-if="editing && selected===editing.decision_id" value="keep">{{editing.version_id?'Conservar evidencia #'+editing.version_id:'Conservar el vínculo actual si existe'}}</option>
                <option value="clear">{{editing?'Dejar sin evidencia':'Sin evidencia'}}</option>
                <option v-for="v in cell?.documents" :key="v.id" :value="v.id">{{v.title}} · v{{v.number}}</option>
            </select></label>
            <input v-if="editing && evidence==='clear'" type="hidden" name="clear_version" value="1">
        </PostForm>
    </WorkDialog>
</template>
