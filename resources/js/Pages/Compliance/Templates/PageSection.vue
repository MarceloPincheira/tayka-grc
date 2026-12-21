<script setup lang="ts">
import { computed, nextTick, ref, useTemplateRef } from 'vue'
import { AlignCenter, AlignLeft, AlignRight, Bold, Check, Italic, MoveHorizontal, PencilLine, RotateCcw } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import { textContrast } from '../../../Design/contrast'
import { paperFonts, sheetText, type Layout } from './template'
import LogoBlock from './LogoBlock.vue'
import {
    formatSection, insertSectionField, maxSectionLength, restoreSection, sectionFields, sectionStyle,
    type PageSections, type SectionStyle, type SectionZone,
} from './pageSections'

const props = defineProps<{
    zone: SectionZone
    layout: Layout
    fields: Record<string, string>
    logo?: string | null
    readOnly?: boolean
    original?: Layout
}>()
const emit = defineEmits<{ change: [patch: PageSections] }>()
const logoActive = defineModel<boolean>('logoActive', { required: true })
const box = useTemplateRef('box')
const editing = ref(false)
const error = ref('')
const name = computed(() => props.zone === 'header' ? 'encabezado' : 'pie de página')
const text = computed(() => props.layout[props.zone])
const preview = computed(() => sheetText(text.value, props.fields))
const hasLogo = computed(() => props.logo && props.layout.logoPosition === props.zone)
const style = computed(() => sectionStyle(props.zone, props.layout))
const textStyle = computed(() => {
    const { fontFamily, fontSize, color, bold, italic, align } = style.value
    return {
        fontFamily, color, fontWeight: bold ? 700 : 400, fontStyle: italic ? 'italic' : 'normal', textAlign: align,
        fontSize: props.layout[`${props.zone}Style`] || editing.value ? fontSize + 'pt' : '0.85em',
    }
})
const legible = computed(() => {
    const contrast = textContrast(style.value.color, '#ffffff')
    return style.value.bold && style.value.fontSize >= 14 ? contrast.large : contrast.normal
})
const positions = computed(() => ({
    left: ['Alinear ' + name.value + ' a la izquierda', AlignLeft],
    center: ['Centrar ' + name.value, AlignCenter],
    right: ['Alinear ' + name.value + ' a la derecha', AlignRight],
} as const))

async function toggle() {
    editing.value = !editing.value
    if (hasLogo.value) logoActive.value = editing.value
    error.value = ''
    await nextTick()
    box.value?.focus()
    box.value?.setSelectionRange(text.value.length, text.value.length)
}

function write(value: string) {
    error.value = ''
    emit('change', props.zone === 'header' ? { header: value } : { footer: value })
}

function format(patch: Partial<SectionStyle>) {
    emit('change', formatSection(props.zone, props.layout, patch))
}

function restore() {
    if (!props.original) return
    error.value = ''
    emit('change', restoreSection(props.zone, props.original))
}

async function insert(select: HTMLSelectElement) {
    const input = box.value
    if (!input || !select.value) return
    const result = insertSectionField(text.value, input.selectionStart, input.selectionEnd, select.value)
    select.value = ''
    if (!result) {
        error.value = 'El campo no cabe. Acorta el texto o selecciona una parte para sustituirla.'
        return
    }
    write(result.text)
    await nextTick()
    input.focus()
    input.setSelectionRange(result.cursor, result.cursor)
}
</script>

<template>
    <div v-if="!readOnly || hasLogo || preview" class="grid min-w-0 grid-cols-1 gap-2"
        :class="zone === 'header' ? 'border-b pb-2' : 'mt-auto border-t pt-2'" :style="{ borderColor: layout.color }">
        <div v-if="!readOnly" class="section-tools flex flex-wrap items-center justify-end gap-1 font-sans">
            <span v-if="editing" class="mr-auto text-sm font-semibold text-[#102f3c]">
                {{ zone === 'header' ? 'Encabezado' : 'Pie de página' }}
            </span>
            <TButton v-if="hasLogo && !logoActive" size="sm" variant="secondary" @click="logoActive=true">
                <template #icon><MoveHorizontal/></template>Mover logo
            </TButton>
            <TButton v-if="editing && original" size="sm" variant="secondary" :aria-label="'Restaurar ' + name"
                title="Recuperar texto y formato de la plantilla" @click="restore">
                <template #icon><RotateCcw /></template>Restaurar
            </TButton>
            <TButton size="sm" :variant="editing ? 'primary' : 'secondary'" :aria-expanded="editing"
                :aria-label="editing ? 'Terminar de editar el ' + name : 'Editar ' + name" @click="toggle">
                <template #icon><Check v-if="editing" /><PencilLine v-else /></template>
                {{ editing ? 'Terminar' : 'Editar ' + name }}
            </TButton>
        </div>
        <div v-if="!readOnly && editing" class="section-tools grid min-w-0 grid-cols-1 rounded-lg border border-line bg-soft font-sans text-sm text-ink"
            role="group" :aria-label="'Formato del ' + name">
            <div class="flex min-w-0 flex-wrap items-center gap-1 p-2">
                <select :aria-label="'Fuente del ' + name" :value="style.fontFamily"
                    @change="format({ fontFamily: ($event.target as HTMLSelectElement).value as Layout['fontFamily'] })">
                    <option v-for="font in paperFonts" :key="font" :value="font">{{ font }}</option>
                </select>
                <select :aria-label="'Tamaño del ' + name + ' (pt)'" :value="style.fontSize"
                    @change="format({ fontSize: Number(($event.target as HTMLSelectElement).value) })">
                    <option v-for="n in 7" :key="n" :value="n + 7">{{ n + 7 }} pt</option>
                </select>
                <input type="color" :aria-label="'Color del ' + name" :title="'Color del ' + name" :value="style.color"
                    @input="format({ color: ($event.target as HTMLInputElement).value })">
                <TButton size="sm" variant="ghost" :aria-label="'Negrita del ' + name" title="Negrita" :aria-pressed="style.bold"
                    @click="format({ bold: !style.bold })"><template #icon><Bold /></template></TButton>
                <TButton size="sm" variant="ghost" :aria-label="'Cursiva del ' + name" title="Cursiva" :aria-pressed="style.italic"
                    @click="format({ italic: !style.italic })"><template #icon><Italic /></template></TButton>
                <TButton v-for="([label, icon], align) in positions" :key="align" size="sm" variant="ghost"
                    :aria-label="label" :title="label" :aria-pressed="style.align === align" @click="format({ align })">
                    <template #icon><component :is="icon" /></template>
                </TButton>
                <select :aria-label="'Insertar campo en el ' + name" @change="insert($event.target as HTMLSelectElement)">
                    <option value="" disabled selected>Insertar campo</option>
                    <option v-for="(label, key) in sectionFields" :key="key" :value="key">{{ label }}</option>
                </select>
            </div>
            <textarea ref="box" class="min-w-0 resize-y" rows="3" :maxlength="maxSectionLength" :aria-label="'Texto del ' + name"
                :value="text" :style="textStyle" @input="write(($event.target as HTMLTextAreaElement).value)" />
            <div class="flex items-start justify-between gap-2 p-2 text-xs text-muted">
                <span>El formato se aplica a todo el {{ name }}.</span>
                <span class="shrink-0 tabular-nums">{{ text.length }} / {{ maxSectionLength }}</span>
            </div>
            <p v-if="error" role="alert" class="px-2 pb-2 text-xs text-danger">{{ error }}</p>
            <p v-if="!legible" role="status" class="px-2 pb-2 text-xs text-warning">El texto tiene poco contraste sobre papel blanco.</p>
        </div>
        <LogoBlock v-model:active="logoActive" :layout :zone :original :logo :read-only @change="emit('change', $event)">
            <div v-if="preview && (readOnly || !editing || hasLogo || preview !== text)"
                class="min-w-0 wrap-anywhere whitespace-pre-line" :style="textStyle">{{ preview }}</div>
        </LogoBlock>
    </div>
</template>

<style scoped>
@reference "../../../../css/app.css";
.section-tools :deep(.ds-action) { @apply px-2; }
.section-tools :deep(.ds-action[aria-pressed="true"]) { @apply bg-selected text-ink; }
.section-tools :is(input, select) { @apply h-8 min-h-8 w-auto max-w-full rounded-md border border-slate-300 bg-white px-2 py-0 text-sm text-ink; }
.section-tools input[type=color] { @apply w-9 cursor-pointer p-1; }
.section-tools textarea { @apply h-auto min-h-18 w-full rounded-none border-x-0 border-y border-line bg-[#fff] p-2 leading-normal focus-visible:-outline-offset-2 focus-visible:outline-[#08796b]; }
</style>
