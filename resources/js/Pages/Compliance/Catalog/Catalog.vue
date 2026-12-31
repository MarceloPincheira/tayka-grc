<script setup lang="ts">
import {computed,ref} from 'vue'
import {Plus} from 'lucide-vue-next'
import {framework,matches,nameFor,resultNames,type Controls} from '../types'
import TField from '../../../Design/TField.vue'
import TButton from '../../../Design/TButton.vue'
import TProgress from '../../../Design/TProgress.vue'
import TSortHeader from '../../../Design/TSortHeader.vue'
import { useTableSort } from '../../../Design/tableSort'
import WorkDialog from '../Shared/WorkDialog.vue'
import IsoCatalog from './IsoCatalog.vue'
import PostForm from '../Evidence/PostForm.vue'
import TextInput from '../Shared/TextInput.vue'
const props=defineProps<{data: Controls; benchmarkOpen:boolean; iso:boolean}>()
const dialogs={import:'Importar catálogo ISO',catalog:'Añadir edición',equivalent:'Vincular controles',manual:'Registrar prueba',upload:'Importar pruebas'}
const dialog=ref<keyof typeof dialogs>()
const selection=ref('annex')
const emit=defineEmits<{scope:[]; decide:[id?:number]}>()
const search=ref('')
const benchmarkSearch=ref('')
const assetName=(id:number)=>{
    const asset=props.data.assets.find(a=>a.id===id)
    return asset ? nameFor(props.data.companies,asset.company_id)+' · '+asset.name : '#'+id
}
const visibleBenchmarks=computed(()=>props.data.benchmarks.filter(t=>matches([assetName(t.asset_id),t.technology,t.profile,t.version,t.source,resultNames[t.result]].join(' '),benchmarkSearch.value)))
const recordable=computed(()=>props.data.assets.filter(asset=>asset.recordable))
const manualEditions=computed(()=>props.data.editions.filter(item=>!item.iso))
const visibleEditions=computed(()=>manualEditions.value.filter(e=>matches([e.code,e.name,framework[e.framework],e.edition].join(' '),search.value)))
const editionOrder = useTableSort(() => visibleEditions.value, {
    control: item => [item.code, item.name],
    framework: item => framework[item.framework],
    edition: item => item.edition,
    guidance: item => item.guidance,
})
const benchmarkOrder = useTableSort(() => visibleBenchmarks.value, {
    asset: item => assetName(item.asset_id),
    technology: item => item.technology,
    profile: item => [item.profile, item.version],
    date: item => item.tested_on,
    source: item => item.source,
    result: item => resultNames[item.result],
})
const controls=computed(()=>[...new Map(props.data.editions.map(item=>[item.control_id,item])).values()])
const cisControls=computed(()=>controls.value.filter(item=>item.framework==='cis'))
const isoControls=computed(()=>controls.value.filter(item=>item.framework!=='cis'))
const canLink=computed(()=>cisControls.value.length>0 && isoControls.value.length>0)
const code=(id:number)=>controls.value.find(item=>item.control_id===id)?.code
</script>
<template>
    <IsoCatalog v-if="iso && data.frameworkAccess.view" :can-decide="data.manage" :editions="data.editions" @decide="emit('decide',$event)"/>
    <template v-else>
        <section v-if="data.frameworkAccess.view" class="ds-panel grid gap-5">
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="mr-auto">Ediciones manuales</h2>
                <TButton v-if="data.frameworkAccess.import" variant="secondary" @click="dialog='import'">Importar catálogo ISO</TButton>
                <TButton v-if="data.frameworkAccess.map" variant="secondary" :disabled="!canLink" @click="dialog='equivalent'">Vincular controles</TButton>
                <TButton v-if="data.frameworkAccess.catalog" @click="dialog='catalog'"><template #icon><Plus/></template>Añadir edición</TButton>
            </div>
            <p v-if="data.editions.length > manualEditions.length" class="ds-description">Las ediciones del <a href="/controles?catalog=iso">catálogo ISO</a> están disponibles para consulta.</p>
            <p v-if="data.frameworkAccess.map && !canLink" class="text-muted">Para registrar una correspondencia necesitas una salvaguarda CIS y un control o requisito ISO.</p>
            <TField v-if="manualEditions.length" v-model="search" type="search" label="Buscar ediciones" placeholder="Código, nombre, marco o edición"/>
            <div v-if="visibleEditions.length" class="matrix-scroll" tabindex="0" role="region" aria-label="Ediciones de controles">
                <table class="record-table sm:min-w-[46rem]">
                    <thead><tr>
                        <TSortHeader :order="editionOrder" column="control" label="Control" />
                        <TSortHeader :order="editionOrder" column="framework" label="Marco" />
                        <TSortHeader :order="editionOrder" column="edition" label="Edición" />
                        <TSortHeader :order="editionOrder" column="guidance" label="Orientación ISO 27002" />
                    </tr></thead>
                    <tbody><tr v-for="edition in editionOrder.rows.value" :key="edition.id">
                        <td><strong>{{edition.code}}</strong> · {{edition.name}}</td><td data-label="Marco">{{framework[edition.framework]}}</td>
                        <td data-label="Edición">{{edition.edition}}</td><td data-label="Orientación ISO 27002" class="whitespace-pre-line">{{edition.guidance||'—'}}</td>
                    </tr></tbody>
                </table>
            </div>
            <p v-else-if="search" class="empty" role="status">Sin coincidencias. Cambia la búsqueda.</p>
            <p v-else class="empty">No hay ediciones manuales registradas.</p>
            <div v-if="data.links.length" class="flex flex-wrap gap-3">
                <h3>Correspondencias</h3>
                <span v-for="link in data.links" :key="link.id" class="rounded-lg bg-soft px-3 py-1">{{code(link.control_id)}} ↔ {{code(link.equivalent_id)}}</span>
            </div>
        </section>
        <section class="ds-panel grid gap-5">
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="mr-auto">Alcances del SGSI por servicio</h2>
                <TButton v-if="data.frameworkAccess.scope" variant="secondary" @click="emit('scope')">Crear alcance</TButton>
                <TButton v-if="data.manage" @click="emit('decide')">Registrar aplicabilidad</TButton>
            </div>
            <p v-if="data.frameworkAccess.scope && data.corporateName" class="text-muted">La declaración identifica las sociedades del alcance propuesto. Consulta el certificado vigente en Alcance del grupo. Aquí puedes registrar un servicio para el conjunto declarado o para una sociedad concreta.</p>
            <p v-if="!data.scopes.length" class="empty">Sin alcances registrados para tus empresas.</p>
            <details v-for="scope in data.scopes" name="scope-info" :key="scope.id" class="border-t border-line pt-4">
                <summary>{{nameFor(data.companies,scope.company_id)}} · {{scope.service}} · {{scope.period_from}} al {{scope.period_until}}</summary>
                <p v-if="scope.declaration_id" class="text-sm text-muted">Declaración de alcance · Versión {{data.declarations.find(d=>d.id===scope.declaration_id)?.version}}</p>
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
        <details v-if="data.benchmarkAccess.view" :open="benchmarkOpen" class="ds-panel">
            <summary class="cursor-pointer font-semibold text-brand">CIS Benchmarks</summary>
            <section aria-label="Pruebas CIS Benchmarks" class="mt-4 grid gap-5">
                <div class="flex flex-wrap items-center gap-3">
                    <TButton v-if="data.benchmarkAccess.import" variant="secondary" :disabled="!recordable.length" @click="dialog='upload'">Importar Excel</TButton>
                    <TButton v-if="data.benchmarkAccess.record" :disabled="!recordable.length" @click="dialog='manual'"><template #icon><Plus/></template>Registrar prueba</TButton>
                </div>
                <p v-if="!data.assets.length" class="text-muted">No hay activos visibles en las empresas autorizadas.</p>
                <TField v-if="data.benchmarks.length" v-model="benchmarkSearch" type="search" label="Buscar pruebas" placeholder="Empresa, activo, tecnología, perfil, versión, fuente o resultado"/>
                <div v-if="visibleBenchmarks.length" class="matrix-scroll" tabindex="0" role="region" aria-label="Pruebas registradas">
                    <table class="record-table sm:min-w-[46rem]">
                        <thead><tr>
                            <TSortHeader :order="benchmarkOrder" column="asset" label="Activo" />
                            <TSortHeader :order="benchmarkOrder" column="technology" label="Tecnología" />
                            <TSortHeader :order="benchmarkOrder" column="profile" label="Perfil y versión" />
                            <TSortHeader :order="benchmarkOrder" column="date" label="Fecha" />
                            <TSortHeader :order="benchmarkOrder" column="source" label="Fuente" />
                            <TSortHeader :order="benchmarkOrder" column="result" label="Resultado" />
                        </tr></thead>
                        <tbody><tr v-for="test in benchmarkOrder.rows.value" :key="test.id">
                            <td>{{assetName(test.asset_id)}}</td><td data-label="Tecnología">{{test.technology}}</td><td data-label="Perfil y versión">{{test.profile}} · {{test.version}}</td>
                            <td data-label="Fecha"><time :datetime="test.tested_on">{{test.tested_on}}</time></td><td data-label="Fuente">{{test.source}}</td><td data-label="Resultado" class="whitespace-nowrap">{{resultNames[test.result]}}</td>
                        </tr></tbody>
                    </table>
                </div>
                <p v-else-if="benchmarkSearch" class="empty" role="status">Sin coincidencias. Cambia la búsqueda.</p>
                <p v-else-if="data.assets.length" class="empty">Aún no hay pruebas para tus activos.</p>
            </section>
        </details>
    </template>
    <WorkDialog v-if="dialog" :title="dialogs[dialog]" @close="dialog=undefined">
        <PostForm v-if="dialog==='import' && data.frameworkAccess.import" action="/controles/importacion" submit="Importar catálogo" @saved="dialog=undefined">
            <label class="col-span-full">Catálogo ISO en JSON (máximo 8 MiB)<input type="file" name="file" required accept=".json,application/json"></label>
        </PostForm>
        <PostForm v-else-if="dialog==='catalog' && data.frameworkAccess.catalog" action="/controles" submit="Guardar edición" @saved="dialog=undefined">
            <TextInput name="code" label="Código corporativo" hint="Reutiliza el código y nombre para otra edición del mismo control."/>
            <TextInput name="name" label="Nombre"/>
            <label>Marco<select v-model="selection" required name="framework"><option v-for="(label,id) in framework" :key="id" :value="id">{{label}}</option></select></label>
            <TextInput name="edition" label="Edición"/>
            <label v-if="selection==='annex'" class="col-span-full">Orientación ISO 27002<textarea name="guidance" maxlength="10000" rows="4"/></label>
        </PostForm>
        <PostForm v-else-if="dialog==='equivalent' && data.frameworkAccess.map" action="/controles/correspondencias" submit="Vincular" @saved="dialog=undefined">
            <label>Control o requisito ISO<select name="control_id" required>
                <option value="" selected disabled>Selecciona una referencia ISO</option>
                <option v-for="opt in isoControls" :key="opt.control_id" :value="opt.control_id">{{opt.code}} · {{opt.name}}</option>
            </select></label>
            <label>Salvaguarda CIS<select name="equivalent_id" required>
                <option value="" selected disabled>Selecciona una salvaguarda</option>
                <option v-for="opt in cisControls" :key="opt.control_id" :value="opt.control_id">{{opt.code}} · {{opt.name}}</option>
            </select></label>
            <p class="col-span-full text-muted">El respaldo solo se puede reutilizar en la misma empresa y servicio si cubre el período exigido.</p>
        </PostForm>
        <PostForm v-else-if="dialog==='manual' && data.benchmarkAccess.record" action="/controles/benchmarks" submit="Registrar resultado" @saved="benchmarkSearch='';dialog=undefined">
            <label class="col-span-full">Activo<select required name="asset_id"><option value="" selected disabled>Selecciona un activo</option><option v-for="opt in recordable" :key="opt.id" :value="opt.id">{{nameFor(data.companies,opt.company_id)}} · {{opt.name}} (#{{opt.id}})</option></select></label>
            <TextInput name="technology" label="Tecnología"/>
            <TextInput name="profile" label="Perfil"/>
            <TextInput name="version" label="Versión"/>
            <TextInput name="source" label="Fuente"/>
            <label>Fecha de prueba<input type="date" name="tested_on" required :max="data.today"></label>
            <label>Resultado<select name="result" required><option value="" selected disabled>Selecciona un resultado</option><option v-for="(value,key) in resultNames" :key="key" :value="key">{{value}}</option></select></label>
        </PostForm>
        <PostForm v-else-if="dialog==='upload' && data.benchmarkAccess.import" action="/controles/benchmarks/excel" submit="Importar pruebas" @saved="dialog=undefined">
            <label class="col-span-full">Libro de pruebas XLSX<input type="file" name="file" required accept=".xlsx"></label>
            <div class="col-span-full grid gap-2 text-muted">
                <p>Una sola hoja con hasta 1.000 filas y 2 MB. Copia estos encabezados en la primera fila en el mismo orden.</p>
                <code class="overflow-auto rounded-lg bg-soft p-3">asset_id&#9;technology&#9;profile&#9;version&#9;tested_on&#9;source&#9;result</code>
                <p>Indica una fecha de Excel o texto AAAA-MM-DD. Usa pass, fail, exception o untested como resultado. Pega solo valores. Una fórmula o una fila inválida impide importar el libro completo.</p>
            </div>
        </PostForm>
    </WorkDialog>
</template>
