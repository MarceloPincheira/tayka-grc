<script setup lang="ts">
import {computed,ref} from 'vue'
import {Plus} from 'lucide-vue-next'
import {framework,nameFor,resultNames,type Controls} from './types'
import TButton from '../../Design/TButton.vue'
import TProgress from '../../Design/TProgress.vue'
import WorkDialog from './WorkDialog.vue'
import IsoCatalog from './IsoCatalog.vue'
import PostForm from './PostForm.vue'
import TextInput from './TextInput.vue'
const props=defineProps<{data: Controls; benchmarks:boolean; iso:boolean}>()
const dialogs={catalog:'Añadir edición',equivalent:'Vincular controles',manual:'Registrar prueba',upload:'Importar pruebas'}
const dialog=ref<keyof typeof dialogs>()
const selection=ref('annex')
const emit=defineEmits<{scope:[]; decide:[id?:number]}>()
const manualEditions=computed(()=>props.data.editions.filter(item=>!item.iso))
const controls=computed(()=>[...new Map(props.data.editions.map(item=>[item.control_id,item])).values()])
const code=(id:number)=>controls.value.find(item=>item.control_id===id)?.code
</script>
<template>
    <IsoCatalog v-if="iso && data.manage" :editions="data.editions" @decide="emit('decide',$event)"/>
    <section v-else-if="benchmarks" class="ds-panel grid gap-5">
        <div class="flex flex-wrap items-center gap-3">
            <h2 class="mr-auto">CIS Benchmarks</h2>
            <TButton variant="secondary" @click="dialog='upload'">Importar Excel</TButton>
            <TButton @click="dialog='manual'"><template #icon><Plus/></template>Registrar prueba</TButton>
        </div>
        <div v-if="data.benchmarks.length" class="overflow-auto">
            <table>
                <thead><tr><th>Activo</th><th>Tecnología</th><th>Perfil y versión</th><th>Fecha</th><th>Fuente</th><th>Resultado</th></tr></thead>
                <tbody><tr v-for="test in data.benchmarks" :key="test.id">
                    <td>{{nameFor(data.assets,test.asset_id)}}</td><td>{{test.technology}}</td><td>{{test.profile}} · {{test.version}}</td>
                    <td>{{test.tested_on}}</td><td>{{test.source}}</td><td>{{resultNames[test.result]}}</td>
                </tr></tbody>
            </table>
        </div>
        <p v-else class="empty">Aún no hay pruebas. Selecciona un activo del inventario al registrar la primera.</p>
    </section>
    <template v-else>
        <section v-if="data.manage" class="ds-panel grid gap-5">
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="mr-auto">Ediciones manuales</h2>
                <TButton variant="secondary" @click="dialog='equivalent'">Vincular controles</TButton>
                <TButton @click="dialog='catalog'"><template #icon><Plus/></template>Añadir edición</TButton>
            </div>
            <p v-if="data.editions.length > manualEditions.length" class="ds-description">Las ediciones del <a href="/controles?catalog=iso">catálogo ISO</a> ya están disponibles al registrar la aplicabilidad.</p>
            <div v-if="manualEditions.length" class="overflow-auto">
                <table>
                    <thead><tr><th>Control</th><th>Marco</th><th>Edición</th><th>Orientación ISO 27002</th></tr></thead>
                    <tbody><tr v-for="edition in manualEditions" :key="edition.id">
                        <td><strong>{{edition.code}}</strong> · {{edition.name}}</td><td>{{framework[edition.framework]}}</td>
                        <td>{{edition.edition}}</td><td class="whitespace-pre-line">{{edition.guidance||'—'}}</td>
                    </tr></tbody>
                </table>
            </div>
            <p v-else class="empty">Puedes añadir otra edición de un requisito, un control del Anexo A o una salvaguarda CIS.</p>
            <div v-if="data.links.length" class="flex flex-wrap gap-3">
                <h3>Correspondencias</h3>
                <span v-for="link in data.links" :key="link.id" class="rounded-lg bg-soft px-3 py-1">{{code(link.control_id)}} ↔ {{code(link.equivalent_id)}}</span>
            </div>
        </section>
        <section class="ds-panel grid gap-5">
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="mr-auto">Alcances del SGSI por servicio</h2>
                <template v-if="data.manage">
                    <TButton variant="secondary" @click="emit('scope')">Crear alcance</TButton>
                    <TButton @click="emit('decide')">Registrar aplicabilidad</TButton>
                </template>
            </div>
            <p v-if="data.manage" class="text-muted">La declaración identifica las sociedades del alcance propuesto. Consulta el certificado vigente en Alcance del grupo. Aquí puedes registrar un servicio para el conjunto declarado o para una sociedad concreta.</p>
            <p v-if="!data.scopes.length" class="empty">Sin alcances registrados para tus empresas.</p>
            <details v-for="scope in data.scopes" :key="scope.id" class="border-t border-line pt-4">
                <summary>{{nameFor(data.companies,scope.company_id)}} · {{scope.service}} · {{scope.period_from}} al {{scope.period_until}}</summary>
                <p v-if="scope.declaration_id" class="text-sm text-muted">Alcance del grupo · Versión {{data.declarations.find(d=>d.id===scope.declaration_id)?.version}}</p>
                <dl class="grid gap-4 sm:grid-cols-3">
                    <div><dt class="ds-label">Procesos</dt><dd>{{scope.processes}}</dd></div>
                    <div><dt class="ds-label">Partes interesadas</dt><dd>{{scope.stakeholders}}</dd></div>
                    <div><dt class="ds-label">Necesidades</dt><dd>{{scope.needs}}</dd></div>
                </dl>
                <p v-if="scope.cis_group" class="mt-3">CIS Controls {{scope.cis_edition}} · IG{{scope.cis_group}}</p>
            </details>
        </section>
        <section v-if="data.cis.length" class="ds-panel grid gap-5">
            <h2>CIS Controls</h2>
            <article v-for="group in data.cis" :key="group.label" class="grid gap-2 border-t border-line pt-4">
                <h3>{{group.label}}</h3>
                <TProgress v-if="group.progress!==null" :value="group.progress" label="Avance de salvaguardas elegidas"/>
                <p>Incluidas · {{group.selected.join(', ')||'Ninguna'}}</p>
                <p class="text-muted">Excluidas · {{group.excluded.join(', ')||'Ninguna'}}</p>
            </article>
        </section>
    </template>
    <WorkDialog v-if="dialog" :title="dialogs[dialog]" @close="dialog=undefined">
        <PostForm v-if="dialog==='catalog'" action="/controles" submit="Guardar edición" @saved="dialog=undefined">
            <TextInput name="code" label="Código corporativo" hint="Reutiliza el código y nombre para otra edición del mismo control."/>
            <TextInput name="name" label="Nombre"/>
            <label>Marco<select v-model="selection" required name="framework"><option v-for="(label,id) in framework" :key="id" :value="id">{{label}}</option></select></label>
            <TextInput name="edition" label="Edición"/>
            <label v-if="selection==='annex'" class="col-span-full">Orientación ISO 27002<textarea name="guidance" maxlength="10000" rows="4"/></label>
        </PostForm>
        <PostForm v-else-if="dialog==='equivalent'" action="/controles/correspondencias" submit="Vincular" @saved="dialog=undefined">
            <label v-for="field in ['control_id','equivalent_id']" :key="field">{{field==='control_id'?'Control':'Control equivalente'}}
                <select :name="field" required><option v-for="opt in controls" :key="opt.control_id" :value="opt.control_id">{{opt.code}} · {{opt.name}}</option></select>
            </label>
            <p class="col-span-full text-muted">El respaldo solo se puede reutilizar en la misma empresa y servicio si cubre el período exigido.</p>
        </PostForm>
        <PostForm v-else-if="dialog==='manual'" action="/controles/benchmarks" submit="Registrar resultado" @saved="dialog=undefined">
            <label class="col-span-full">Activo<select required name="asset_id"><option v-for="opt in data.assets" :key="opt.id" :value="opt.id">{{nameFor(data.companies,opt.company_id)}} · {{opt.name}} (#{{opt.id}})</option></select></label>
            <TextInput name="technology" label="Tecnología"/>
            <TextInput name="profile" label="Perfil"/>
            <TextInput name="version" label="Versión"/>
            <TextInput name="source" label="Fuente"/>
            <label>Fecha de prueba<input type="date" name="tested_on" required :max="data.today"></label>
            <label>Resultado<select name="result" required><option v-for="(value,key) in resultNames" :key="key" :value="key">{{value}}</option></select></label>
        </PostForm>
        <PostForm v-else action="/controles/benchmarks/excel" submit="Importar pruebas" @saved="dialog=undefined">
            <label class="col-span-full">Libro de pruebas XLSX<input type="file" name="file" required accept=".xlsx"></label>
            <div class="col-span-full grid gap-2 text-muted">
                <p>Una sola hoja con hasta 1.000 filas y 2 MB. Copia estos encabezados en la primera fila en el mismo orden.</p>
                <code class="overflow-auto rounded-lg bg-soft p-3">asset_id&#9;technology&#9;profile&#9;version&#9;tested_on&#9;source&#9;result</code>
                <p>Indica una fecha de Excel o texto AAAA-MM-DD. Usa pass, fail, exception o untested como resultado. Pega solo valores. Una fórmula o una fila inválida impide importar el libro completo.</p>
            </div>
        </PostForm>
    </WorkDialog>
</template>
