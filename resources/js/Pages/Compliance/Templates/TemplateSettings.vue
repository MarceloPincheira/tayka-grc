<script setup lang="ts">
import { nextTick, ref } from 'vue'
import { ChevronDown, File, Image, LockKeyhole, PanelTopBottomDashed } from 'lucide-vue-next'
import { fields, insertToken, paperFonts, type Layout } from './template'
import { positionLogo, type LogoPatch } from './logoPlacement'

const layout = defineModel<Layout>({required:true})
function moveLogo(patch: LogoPatch) {
    Object.assign(layout.value, positionLogo(layout.value, patch))
}
defineProps<{ logo: string | null }>()
const groups = [
    { key:'page', name:'Página y tipografía', icon:File },
    { key:'head', name:'Encabezado y pie', icon:PanelTopBottomDashed },
    { key:'logo', name:'Logo de la organización', icon:Image },
    { key:'fixed', name:'Secciones protegidas', icon:LockKeyhole },
] as const
const active = ref<string>('')
const margins = {top:'Superior',bottom:'Inferior',left:'Izquierdo',right:'Derecho'}
const pagination = {'pagina.actual':'Página', 'pagina.total':'Total de páginas'}
const zones = { header:'Encabezado',footer:'Pie de página',before:'Antes del contenido',after:'Después del contenido' }
type Zone = keyof typeof zones
const zone = ref<Zone>('header')
const textboxes:Partial<Record<Zone, HTMLTextAreaElement>> = {}
function toggle(key:string) {
    active.value = active.value === key ? '' : key
    zone.value = key === 'head' ? 'header' : 'before'
}
async function insert(key:string) {
    const target = zone.value
    const box = textboxes[target]
    if (!box) return
    const start = box.selectionStart
    layout.value[target] = insertToken(layout.value[target], start, box.selectionEnd, key)
    await nextTick()
    box.focus()
    box.setSelectionRange(start+key.length+4, start+key.length+4)
}
</script>

<template>
    <div class="divide-y divide-line rounded-xl border border-line">
        <section v-for="group in groups" :key="group.key">
            <button type="button" class="flex w-full items-center gap-2 p-3 text-left font-semibold"
                :class="{'text-brand': active===group.key}" :aria-expanded="active===group.key" @click="toggle(group.key)">
                <component :is="group.icon" aria-hidden="true" :size="17"/>{{group.name}}
                <ChevronDown aria-hidden="true" class="ml-auto" :class="{'rotate-180':active===group.key}" :size="15"/>
            </button>
            <div v-if="active === group.key" class="grid gap-3 p-3 pt-1 text-sm">
                <template v-if="active==='page'">
                    <div class="grid grid-cols-[1fr_1.4fr] gap-2">
                        <label>Papel<select v-model="layout.paper"><option>A4</option><option value="Letter">Carta</option></select></label>
                        <label>Orientación<select v-model="layout.orientation"><option value="portrait">Vertical</option><option value="landscape">Horizontal</option></select></label>
                    </div>
                    <fieldset>
                        <legend class="mb-2 text-sm font-semibold">Márgenes en mm <span class="text-xs font-normal text-muted">· 15 a 35</span></legend>
                        <div class="grid grid-cols-2 gap-2"><label v-for="(text,key) in margins" :key="key" class="text-xs text-muted">{{ text }}
                            <input v-model.number="layout.margins[key]" type="number" min="15" max="35" required/>
                        </label></div>
                    </fieldset>
                    <div class="grid grid-cols-[1fr_5rem] gap-2">
                        <label>Fuente base<select v-model="layout.fontFamily"><option v-for="font in paperFonts" :key="font">{{font}}</option></select></label>
                        <label>Pt<input v-model.number="layout.fontSize" aria-label="Tamaño base en puntos" type="number" min="9" max="16" required/></label>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <label class="!flex items-center gap-2"><input type="color" v-model="layout.color" class="size-8 cursor-pointer rounded border border-line"/>Color de títulos</label>
                        <span class="text-xs tabular-nums text-muted">{{ layout.color.toUpperCase() }}</span>
                    </div>
                </template>
                <template v-else-if="active==='logo'">
                    <p v-if="!logo" class="text-sm text-muted">Aún no hay imagen. Sube el logo en Organización → Empresas. Puedes definir su posición ahora.</p>
                    <label>Ubicación<select :value="layout.logoPosition" @change="moveLogo({logoPosition: ($event.target as HTMLSelectElement).value as Layout['logoPosition']})">
                        <option value="none">Sin logo</option>
                        <option v-for="(name,key) in zones" :key="key" :value="key">{{name}}</option>
                    </select></label>
                    <template v-if="layout.logoPosition!=='none'">
                        <label>Alineación<select :value="layout.logoAlign" @change="moveLogo({logoAlign: ($event.target as HTMLSelectElement).value as Layout['logoAlign']})">
                            <option value="left">Izquierda</option><option value="center">Centro</option><option value="right">Derecha</option>
                        </select></label>
                        <label v-if="layout.logoPosition==='header' || layout.logoPosition==='footer'">Posición respecto al texto
                            <select :value="layout.logoPlacement ?? 'above'" @change="moveLogo({logoPlacement: ($event.target as HTMLSelectElement).value as Layout['logoPlacement']})">
                                <option value="above">Encima del texto</option>
                                <option value="beside">Junto al texto</option>
                                <option value="below">Debajo del texto</option>
                            </select>
                        </label>
                        <label>Ancho del logo (px)<input v-model.number="layout.logoWidth" required type="number" min="40" max="320"/></label>
                        <p class="text-xs text-muted">De 40 a 320 px. El encabezado y el pie limitan la altura al espacio disponible.</p>
                    </template>
                </template>
                <template v-else>
                    <p class="text-xs leading-5 text-muted">{{active==='head'?'Se repiten en cada página de Word y PDF. Para cambiar el formato, pulsa Editar encabezado o Editar pie de página en la hoja.':'Solo el OSI puede editar estos bloques. Se conservan al redactar cada documento.'}}</p>
                    <template v-for="(name,key) in zones" :key="key">
                        <label v-if="(active==='head')===(key==='header'||key==='footer')">{{name}}
                            <textarea v-model="layout[key]" :ref="element => { if (element) textboxes[key]=element as HTMLTextAreaElement }"
                                :rows="active==='head'?3:4" :maxlength="active==='head'?180:2000" @focus="zone=key"/>
                        </label>
                    </template>
                    <p class="ds-label">Insertar en {{ zones[zone].toLowerCase() }}</p>
                    <div class="flex flex-wrap gap-1.5">
                        <button v-for="(label,key) in active==='head'?{...fields,...pagination}:fields" :key="key"
                            type="button" class="rounded-md bg-soft px-2 py-1.5 text-xs font-semibold text-brand hover:bg-selected"
                            @click="insert(key)">{{label}}</button>
                    </div>
                </template>
            </div>
        </section>
    </div>
</template>
