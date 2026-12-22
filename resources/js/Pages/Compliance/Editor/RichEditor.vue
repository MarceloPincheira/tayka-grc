<script setup lang="ts">
import { computed, ref, shallowRef, toRaw, useTemplateRef, watch } from 'vue'
import { EditorContent, useEditor } from '@tiptap/vue-3'
import type { JSONContent } from '@tiptap/core'
import { isInTable, selectedRect } from '@tiptap/pm/tables'
import { ArrowDown, ArrowUp, ImagePlus, Table2, Trash2 } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import RichToolbar from './RichToolbar.vue'
import { borders, compactDocument, continueWriting, previewDocument, richExtensions } from './richText'
import { imageWidth, insertImage, localImage, maxImageWidth, minImageWidth, moveImage, selectedImage } from './richImage'
import { pastePlainText } from './markdownVisual'

const props = withDefaults(defineProps<{ label?: string; readOnly?: boolean; fields?: Record<string, string>; literal?: boolean }>(), {
    label: 'Contenido del documento',
})
const model = defineModel<JSONContent>({ required: true })
const contents = computed(() => !props.literal && props.readOnly && props.fields ? previewDocument(model.value, props.fields) : model.value)
const attributes = computed(() => ({
    role: props.readOnly ? 'document' : 'textbox', 'aria-label': props.label,
    ...(!props.readOnly ? { 'aria-multiline': 'true' } : {}),
}))
const imageInput = useTemplateRef('imageInput')
const image = shallowRef<ReturnType<typeof selectedImage>>(null)
const widthDraft = ref<number | string>('')
watch(() => image.value?.width, width => { widthDraft.value = width ?? '' })
const message = ref('')
const loading = defineModel<boolean>('processingImage', { default:false })
const editor = useEditor({
    content: contents.value,
    extensions: richExtensions,
    editable: !props.readOnly,
    injectCSS: false,
    enablePasteRules: false,
    editorProps: {
        attributes: attributes.value,
        handleDOMEvents: {
            paste(view, event) {
                if (!view.editable) return false
                const file = event.clipboardData?.files[0]
                if (!file) return pastePlainText(view, event)
                event.preventDefault()
                void addImage(file)
                return true
            },
            drop(view, event) {
                if (!view.editable) return false
                // Solo se permite el arrastre interno del editor o un archivo local.
                const pos = view.posAtCoords({ left: event.clientX, top: event.clientY })?.pos
                if (view.dragging && pos !== undefined && view.state.doc.resolve(pos).depth <= 1) return false
                event.preventDefault()
                const file = event.dataTransfer?.files[0]
                if (file && pos !== undefined) void addImage(file, pos)
                return true
            },
        },
    },
    // La imagen y su botón de alineación deben cambiar en el mismo fotograma.
    onTransaction({ editor }) {
        image.value = selectedImage(editor.state)
    },
    onUpdate({ editor }) {
        if (editor.isEditable) model.value = compactDocument(editor.getJSON())
    },
})

watch(contents, value => {
    const instance = editor.value
    if (!instance || instance.state.doc.eq(instance.schema.nodeFromJSON(toRaw(value)))) return
    instance.commands.setContent(value, { emitUpdate: false })
})
watch(attributes, attributes => {
    const instance = editor.value
    if (instance) instance.setOptions({ editable: !props.readOnly, editorProps: { ...instance.options.editorProps, attributes } })
})

const cell = computed(() => editor.value && isInTable(editor.value.state) ? selectedRect(editor.value.state) : null)
const nested = computed(() => (editor.value?.state.selection.$from.depth ?? 0) > 1)
const imagePositions = { left: 'Alinear imagen a la izquierda', center: 'Centrar imagen', right: 'Alinear imagen a la derecha' }

async function chooseFile() {
    const input = imageInput.value
    const file = input?.files?.[0]
    if (!input || !file) return
    input.value = ''
    await addImage(file)
}

async function addImage(file: File, position?: number) {
    const instance = editor.value
    if (!instance?.isEditable || loading.value) return
    message.value = ''
    loading.value = true
    try {
        const data = await localImage(file)
        if (instance.isDestroyed || !instance.isEditable) return
        instance.view.dispatch(insertImage(instance.state, data, position))
        instance.view.focus()
    } catch (error) {
        message.value = error instanceof Error ? error.message : 'No se pudo insertar la imagen.'
    } finally {
        loading.value = false
    }
}

function setImage(attrs: Record<string, string | number>) {
    const instance = editor.value
    if (!instance?.isEditable || !image.value) return
    const pos = instance.state.selection.from
    instance.chain().updateAttributes('image', attrs).setNodeSelection(pos).run()
}

function resize(input: HTMLInputElement, editing = false) {
    if (editing && (!input.value || !input.validity.valid)) return
    const width = imageWidth(input.valueAsNumber || image.value?.width)
    widthDraft.value = width
    if (width !== image.value?.width) setImage({ width })
}

function shift(direction: -1 | 1) {
    const instance = editor.value
    if (!instance?.isEditable) return
    const tr = moveImage(instance.state, direction)
    if (tr) instance.view.dispatch(tr)
}

function keepSelection(event: MouseEvent) {
    if (event.button === 0 && event.target instanceof Element && event.target.closest('button:enabled')) {
        event.preventDefault()
        editor.value?.view.focus()
    }
}

</script>

<template>
    <div class="rich-editor min-w-0" :class="{ 'rounded-lg border border-line focus-within:border-brand': !readOnly }">
        <div v-if="editor && !readOnly" class="rich-tools flex flex-wrap items-center gap-1 rounded-t-lg border-b border-line bg-soft p-2 font-sans text-sm text-ink"
             role="group" aria-label="Formato del documento" @mousedown="keepSelection">
            <RichToolbar :editor :nested :in-cell="!!cell" :literal />
            <input ref="imageInput" type="file" hidden accept="image/png,image/jpeg" aria-label="Archivo de imagen" @change="chooseFile">
            <TButton size="sm" variant="ghost" aria-label="Insertar imagen" title="Insertar imagen PNG o JPEG · Hasta 1 MiB y 2048 px por lado"
                :loading :disabled="nested" @click="imageInput?.click()"><template #icon><ImagePlus /></template>Imagen</TButton>
            <TButton size="sm" variant="ghost" aria-label="Insertar tabla" title="Insertar tabla" :disabled="nested"
                @click="editor.chain().focus().insertTable({ rows: 3, cols: 3, withHeaderRow: true }).command(({ tr }) => continueWriting(tr)).run()">
                <template #icon><Table2 /></template>Tabla
            </TButton>
            <div v-if="image" class="flex w-full min-w-0 flex-wrap items-end gap-2 border-t border-line pt-2" role="group" aria-label="Editar imagen">
                <label class="w-20">Ancho <span class="sr-only">de imagen (px)</span>
                    <input v-model.number="widthDraft" type="number" :min="minImageWidth" :max="maxImageWidth" aria-label="Ancho de imagen (px)"
                        @input="resize($event.target as HTMLInputElement, true)" @change="resize($event.target as HTMLInputElement)"
                        @keydown.enter.prevent="resize($event.target as HTMLInputElement)">
                </label>
                <label class="min-w-0 grow basis-40 grid-cols-1">Texto alternativo
                    <input type="text" class="ds-input" :value="image.alt" maxlength="255" @input="setImage({ alt: ($event.target as HTMLInputElement).value })">
                </label>
                <TButton v-for="(label, align) in imagePositions" :key="align" size="sm" variant="ghost"
                    :aria-label="label" :title="label" :aria-pressed="image.align === align" @click="setImage({ align })">
                    {{ align === 'left' ? 'Izquierda' : align === 'center' ? 'Centro' : 'Derecha' }}
                </TButton>
                <TButton size="sm" variant="ghost" title="Mover imagen arriba" aria-label="Mover imagen arriba"
                    :disabled="!editor.state.selection.$from.nodeBefore" @click="shift(-1)"><template #icon><ArrowUp /></template></TButton>
                <TButton size="sm" variant="ghost" title="Mover imagen abajo" aria-label="Mover imagen abajo"
                    :disabled="!editor.state.selection.$to.nodeAfter" @click="shift(1)"><template #icon><ArrowDown /></template></TButton>
                <TButton size="sm" variant="ghost" title="Quitar imagen" aria-label="Quitar imagen"
                    @click="editor.chain().focus().deleteSelection().run()"><template #icon><Trash2 /></template></TButton>
            </div>
            <div v-if="cell" class="flex w-full flex-wrap items-center gap-1 border-t border-line pt-2" role="group" aria-label="Editar tabla">
                <select aria-label="Bordes de tabla" :value="editor.getAttributes('table').border"
                    @change="editor.chain().focus().updateAttributes('table', { border: ($event.target as HTMLSelectElement).value }).run()">
                    <option v-for="(label, value) in borders" :key="value" :value>{{ label }}</option>
                </select>
                <TButton variant="ghost" size="sm" :disabled="!editor.can().mergeCells()" @click="editor.chain().focus().mergeCells().run()">Combinar celdas</TButton>
                <TButton variant="ghost" size="sm" :disabled="!editor.can().splitCell()" @click="editor.chain().focus().splitCell().run()">Dividir celda</TButton>
                <TButton variant="ghost" size="sm" :disabled="cell.map.width * (cell.map.height + 1) > 1000"
                    @click="editor.chain().focus().addRowAfter().run()">Añadir fila</TButton>
                <TButton variant="ghost" size="sm" :disabled="cell.map.width >= 12 || (cell.map.width + 1) * cell.map.height > 1000"
                    @click="editor.chain().focus().addColumnAfter().run()">Añadir columna</TButton>
                <TButton variant="ghost" size="sm" @click="editor.chain().focus().deleteRow().run()">Quitar fila</TButton>
                <TButton variant="ghost" size="sm" @click="editor.chain().focus().deleteColumn().run()">Quitar columna</TButton>
                <TButton variant="ghost" size="sm" @click="editor.chain().focus().deleteTable().run()">Quitar tabla</TButton>
            </div>
            <p v-if="loading" class="w-full p-2 text-muted" role="status">Preparando imagen…</p>
            <p v-if="message" class="w-full p-2 text-danger" role="alert">{{ message }}</p>
        </div>
        <EditorContent :editor class="rich-body min-w-0" :class="{ editable: !readOnly }"/>
    </div>
</template>

<style scoped>
@reference "../../../../css/app.css";
.rich-tools :deep(.ds-action) { @apply px-2; }
.rich-tools :deep(.ds-action[aria-pressed="true"]) { @apply bg-selected text-ink; }
.rich-tools :deep(:is(input,select)) { @apply h-8 min-h-8 w-auto max-w-full rounded-md border border-slate-300 bg-white px-2 py-0 text-sm text-ink; }
.rich-tools :deep(input[type=color]) { @apply w-9 cursor-pointer p-1; }
.rich-tools :deep(input[type=number]) { @apply w-20; }
.rich-tools :deep(input[type=text]) { @apply w-full min-w-0; }
.rich-tools :deep(label) { @apply grid gap-1 text-xs font-medium text-muted; }
.rich-body :deep(.ProseMirror) { @apply leading-normal wrap-anywhere whitespace-pre-wrap outline-hidden; }
.editable :deep(.ProseMirror) { @apply min-h-52 max-h-[60dvh] overflow-auto rounded-b-lg bg-[#fff] p-4 text-[#102f3c] sm:px-6; }
.rich-body :deep(.ProseMirror > * + *) { @apply mt-3; }
.rich-body :deep(:is(h1,h2,h3)) { font-family: inherit; color: var(--doc-accent,#08796b); line-height: 1.25; font-weight: 700; }
.rich-body :deep(h1) { font-size: 1.6em; }
.rich-body :deep(h2) { font-size: 1.35em; }
.rich-body :deep(h3) { font-size: 1.15em; }
.rich-body :deep(ul) { @apply list-disc pl-6; }
.rich-body :deep(ol) { @apply list-decimal pl-6; }
.rich-body :deep(blockquote) { @apply border-l-4 border-[#b1cfcb] px-4; }
.rich-body :deep(.tableWrapper) { @apply overflow-x-auto; }
.rich-body :deep(.tableWrapper:focus-visible) { @apply outline-2 -outline-offset-2 outline-[#08796b]; }
.rich-body :deep(table) { @apply w-full table-fixed border-collapse; }
.rich-body :deep(:is(th,td)) { @apply border border-[#97aabc] px-2 py-1; font-size: inherit; color: inherit; }
.rich-body :deep(:is(th,td) > * + *) { @apply mt-1.5; }
.rich-body :deep(th) { @apply bg-[#edf5f5]; }
.rich-body :deep([data-border=none] :is(th,td)) { @apply border-none; }
.rich-body :deep([data-border=horizontal] :is(th,td)) { @apply border-x-0; }
.rich-body :deep(.selectedCell) { @apply bg-[#c5f2ed]; }
.rich-body :deep([data-page-break]) { @apply my-5 border-y border-dashed border-[#97aabc] py-1 text-center font-sans text-xs text-[#526775]; }
.rich-body :deep([data-resize-wrapper]) { @apply max-w-full; }
.editable :deep([data-resize-wrapper]) { @apply cursor-grab; }
.editable :deep(.ProseMirror-selectednode [data-resize-wrapper]), .editable :deep([data-page-break].ProseMirror-selectednode) { @apply outline-2 outline-[#08796b]; }
.rich-body :deep([data-resize-handle]) { @apply hidden size-3 cursor-nwse-resize rounded-sm border border-white bg-[#08796b]; }
.editable :deep([data-resize-handle=bottom-left]) { @apply cursor-nesw-resize; }
.editable :deep(:is(.ProseMirror-selectednode,[data-resize-state=true]) [data-resize-handle]) { @apply block; }
</style>
