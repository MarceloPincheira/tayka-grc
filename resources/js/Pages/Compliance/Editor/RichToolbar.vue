<script setup lang="ts">
import { computed } from 'vue'
import type { Editor } from '@tiptap/core'
import {
    AlignCenter, AlignJustify, AlignLeft, AlignRight, Bold, Italic, List, ListOrdered, Minus,
    Quote, Redo2, SeparatorHorizontal, Strikethrough, Underline, Undo2, RemoveFormatting,
} from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import { fields, paperFonts } from '../Templates/template'
import { continueWriting, spacing } from './richText'

const props = defineProps<{ editor: Editor; nested: boolean; inCell: boolean }>()
const marks = {
    bold: ['Negrita', Bold], italic: ['Cursiva', Italic], underline: ['Subrayado', Underline], strike: ['Tachado', Strikethrough],
} as const
const positions = {
    left: ['Alinear a la izquierda', AlignLeft], center: ['Centrar', AlignCenter],
    right: ['Alinear a la derecha', AlignRight], justify: ['Justificar', AlignJustify],
} as const
const text = computed(() => props.editor.getAttributes('textStyle'))
const block = computed(() => props.editor.getAttributes(props.editor.isActive('heading') ? 'heading' : 'paragraph'))

function setBlock(level: number) {
    const chain = props.editor.chain().focus()
    if (level === 0) chain.setParagraph().run()
    else chain.setHeading({ level: level as 1 | 2 | 3 }).run()
}

function setText(attrs: Record<string, string | number>) {
    props.editor.chain().focus().setMark('textStyle', attrs).run()
}

function setParagraph(attrs: Record<string, string | number>) {
    props.editor.chain().focus().updateAttributes('heading', attrs).updateAttributes('paragraph', attrs).run()
}

function insertField(input: HTMLSelectElement) {
    if (!input.value) return
    props.editor.chain().focus().insertContent({ type: 'text', text: '{{' + input.value + '}}' }).run()
    input.value = ''
}
</script>

<template>
    <TButton variant="ghost" size="sm" title="Deshacer" aria-label="Deshacer" :disabled="!editor.can().undo()"
        @click="editor.chain().focus().undo().run()"><template #icon><Undo2 /></template></TButton>
    <TButton variant="ghost" size="sm" title="Rehacer" aria-label="Rehacer" :disabled="!editor.can().redo()"
        @click="editor.chain().focus().redo().run()"><template #icon><Redo2 /></template></TButton>
    <select aria-label="Estilo de párrafo" title="Estilo de párrafo" :value="block.level ?? 0" :disabled="nested"
        @change="setBlock(Number(($event.target as HTMLSelectElement).value))">
        <option value="0">Párrafo</option>
        <option v-for="level in 3" :key="level" :value="level">Título {{ level }}</option>
    </select>
    <select aria-label="Fuente" title="Fuente" :value="text.fontFamily ?? ''"
        @change="setText({ fontFamily: ($event.target as HTMLSelectElement).value })">
        <option disabled value="">Fuente</option>
        <option v-for="font in paperFonts" :key="font" :value="font">{{ font }}</option>
    </select>
    <select aria-label="Tamaño de letra (pt)" title="Tamaño de letra (pt)" :value="text.fontSize ?? ''"
        @change="setText({ fontSize: Number(($event.target as HTMLSelectElement).value) })">
        <option disabled value="">Pt</option>
        <option v-for="size in 41" :key="size" :value="size + 7">{{ size + 7 }}</option>
    </select>
    <TButton v-for="([label, icon], name) in marks" :key="name" variant="ghost" size="sm" :title="label" :aria-label="label"
        :aria-pressed="editor.isActive(name)" @click="editor.chain().focus().toggleMark(name).run()">
        <template #icon><component :is="icon" /></template>
    </TButton>
    <input type="color" aria-label="Color de texto" title="Color de texto" :value="text.color ?? '#102f3c'"
        @change="setText({ color: ($event.target as HTMLInputElement).value })">
    <TButton variant="ghost" size="sm" title="Quitar formato de texto" aria-label="Quitar formato de texto"
        @click="editor.chain().focus().unsetAllMarks().run()"><template #icon><RemoveFormatting /></template></TButton>
    <TButton v-for="([label, icon], textAlign) in positions" :key="textAlign" variant="ghost" size="sm" :title="label" :aria-label="label"
        :aria-pressed="(block.textAlign ?? 'left') === textAlign" @click="setParagraph({ textAlign })">
        <template #icon><component :is="icon" /></template>
    </TButton>
    <select aria-label="Interlineado" title="Interlineado" :value="block.lineHeight ?? ''"
        @change="setParagraph({ lineHeight: Number(($event.target as HTMLSelectElement).value) })">
        <option disabled value="">Interlineado</option>
        <option v-for="height in spacing" :key="height" :value="height">{{ height.toLocaleString('es-CL') }}</option>
    </select>
    <TButton variant="ghost" size="sm" title="Lista con viñetas" aria-label="Lista con viñetas" :disabled="inCell"
        :aria-pressed="editor.isActive('bulletList')" @click="editor.chain().focus().toggleBulletList().run()">
        <template #icon><List /></template>
    </TButton>
    <TButton variant="ghost" size="sm" title="Lista numerada" aria-label="Lista numerada" :disabled="inCell"
        :aria-pressed="editor.isActive('orderedList')" @click="editor.chain().focus().toggleOrderedList().run()">
        <template #icon><ListOrdered /></template>
    </TButton>
    <TButton variant="ghost" size="sm" title="Cita" aria-label="Cita" :disabled="inCell || editor.isActive('listItem')"
        :aria-pressed="editor.isActive('blockquote')" @click="editor.chain().focus().toggleBlockquote().run()">
        <template #icon><Quote /></template>
    </TButton>
    <TButton variant="ghost" size="sm" title="Línea divisoria" aria-label="Línea divisoria" :disabled="nested"
        @click="editor.chain().focus().setHorizontalRule().run()"><template #icon><Minus /></template></TButton>
    <TButton variant="ghost" size="sm" title="Insertar salto de página" aria-label="Insertar salto de página" :disabled="nested"
        @click="editor.chain().focus().insertContent({ type: 'pageBreak' }).command(({ tr }) => continueWriting(tr)).run()">
        <template #icon><SeparatorHorizontal /></template>Salto
    </TButton>
    <select aria-label="Insertar campo" @change="insertField($event.target as HTMLSelectElement)">
        <option disabled value="" selected>Insertar campo</option>
        <option v-for="(label, name) in fields" :key="name" :value="name">{{ label }}</option>
    </select>
</template>
