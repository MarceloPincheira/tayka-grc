<script setup lang="ts">
import PositionField from '../../Design/PositionField.vue'
import {computed,ref} from 'vue'
import {Plus} from 'lucide-vue-next'
import {legalStatus,type Cell,type Legal} from './types'
import type {Name} from './types'
import TStatus from '../../Design/TStatus.vue'
import TButton from '../../Design/TButton.vue'
import WorkDialog from './WorkDialog.vue'
import PostForm from './PostForm.vue'
import TextInput from './TextInput.vue'

const props=defineProps<{cells:Cell[]; obligations:Legal[]; manage:boolean; positions:Name[]; staffed:Record<number,number[]>}>()
defineEmits<{open:[id:number]}>()
const dialog=ref(false)
const editing=ref<Legal>()
const selected=ref<number>()
const duty=ref('')
const from=ref('')
const until=ref('')
const evidence=ref<number|'keep'|'clear'|''>('clear')
const cell=computed(()=>props.cells.find(c=>c.id===Number(selected.value)))
const label=(id:number)=>{
    const c=props.cells.find(c=>c.id===id)
    return c ? [c.country,c.company,c.service,c.code].join(' · '):''
}
function open(item?:Legal){
    editing.value=item
    selected.value=item?.decision_id??props.cells[0]?.id
    duty.value=item?.duty??''
    from.value=item?.valid_from??cell.value?.period_from??''
    until.value=item?.valid_until??cell.value?.period_until??''
    evidence.value=item?'keep':'clear'
    dialog.value=true
}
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
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2>Matriz legal y regulatoria</h2>
                <p class="ds-description" role="status">{{obligations.length===1?'1 obligación':obligations.length+' obligaciones'}}</p>
            </div>
            <TButton v-if="manage && cells.length" @click="open()"><template #icon><Plus/></template>Agregar obligación</TButton>
        </div>
        <div v-if="obligations.length" class="matrix-scroll" tabindex="0" role="region" aria-label="Obligaciones por control">
            <table class="record-table fixed-reference">
                <thead><tr><th>Norma y artículo</th><th>País, empresa, alcance y control</th><th>Obligación y responsable</th><th>Vigencia</th><th>Estado</th><th>Evidencia</th><th v-if="manage">Acción</th></tr></thead>
                <tbody><tr v-for="item in obligations" :key="item.id">
                    <td class="sm:min-w-40"><strong>{{item.regulation}}</strong><br>{{item.article}}</td>
                    <td data-label="País, empresa, alcance y control" class="sm:min-w-40"><button aria-haspopup="dialog" class="text-left font-semibold text-brand" @click="$emit('open',item.decision_id)">{{label(item.decision_id)}}</button></td>
                    <td data-label="Obligación y responsable" class="sm:min-w-56">{{item.duty}}<p class="mt-1 text-muted">{{item.owner}}</p></td>
                    <td data-label="Vigencia">{{item.valid_from}} al {{item.valid_until}}</td>
                    <td data-label="Estado"><TStatus :tone="item.status==='compliant'?'success':item.status==='non_compliant'?'danger':'warning'">{{legalStatus[item.status]}}</TStatus></td>
                    <td data-label="Evidencia"><a v-if="item.version_id" :href="'/evidencias/versiones/'+item.version_id">Evidencia #{{item.version_id}}</a><span v-else>—</span></td>
                    <td v-if="manage"><TButton size="sm" variant="secondary" :aria-label="'Editar obligación de '+item.regulation+' · '+item.article" @click="open(item)">Editar</TButton></td>
                </tr></tbody>
            </table>
        </div>
        <p v-else class="empty">{{cells.length?'No hay obligaciones para estos controles.':'Registra la aplicabilidad o ajusta los filtros para seleccionar un control.'}}</p>
    </section>
    <WorkDialog v-if="dialog" :title="editing?'Editar obligación':'Agregar obligación'" @close="dialog=false">
        <PostForm :action="'/controles/obligaciones'+(editing?'/'+editing.id:'')" submit="Guardar obligación" :disabled="!positions.length" @saved="dialog=false">
            <label class="col-span-full">País, empresa, alcance y control<select v-model="selected" name="decision_id" required @change="changeScope">
                <option v-for="c in cells" :key="c.id" :value="c.id">{{label(c.id)}}</option>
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
