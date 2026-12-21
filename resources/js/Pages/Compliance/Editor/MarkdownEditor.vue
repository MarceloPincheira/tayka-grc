<script setup lang="ts">
import { computed, nextTick, onUnmounted, ref, useId, useTemplateRef, watch, watchEffect } from 'vue'
import { EditorContent, useEditor } from '@tiptap/vue-3'
import { isInTable, selectedRect } from '@tiptap/pm/tables'
import { Bold, Code2, FileDiff, FileUp, Heading2, Italic, List, ListOrdered, Pencil, Redo2, Table2, Undo2 } from 'lucide-vue-next'
import TButton from '../../../Design/TButton.vue'
import MarkdownPreview from './MarkdownPreview.vue'
import { markdownChanges, markdownError, markdownLimit, readMarkdown } from './markdown'
import { pastePlainText, visualDocument, visualExtensions } from './markdownVisual'

const props = defineProps<{ baseline?: string }>()
const body = defineModel<string>({ required: true })
const id = useId()
const source = useTemplateRef('source')
const picker = useTemplateRef('picker')
const code = ref(false)
const comparing = ref(false)
const reading = ref(false)
const importError = ref('')
const pending = ref<{ name: string; text: string }>()
const tableOpen = ref(false)
const columns = ref(3)
const rows = ref(2)
const tooComplex = ref(false)
const bytes = computed(() => new TextEncoder().encode(body.value).byteLength)
const issue = computed(() => body.value && markdownError(body.value, bytes.value))
const differences = computed(() => props.baseline === undefined || bytes.value > markdownLimit
    ? null : markdownChanges(props.baseline, body.value))

watchEffect(() => source.value?.setCustomValidity(issue.value))

// Conserva el Markdown exacto hasta que el usuario modifica el documento visual.
let displayed: string | undefined
let initial: { source: string; serialized: string } | undefined
const editor = useEditor({
    extensions: visualExtensions,
    injectCSS: false,
    enablePasteRules: false,
    editorProps: {
        attributes: {
            role: 'textbox', 'aria-multiline': 'true', 'aria-required': 'true',
            'aria-label': 'Contenido del documento', spellcheck: 'false', autocomplete: 'off',
        },
        handleDOMEvents: {
            paste: pastePlainText,
            drop: (_view, event) => { event.preventDefault(); return true },
        },
    },
    onUpdate({ editor }) {
        const value = editor.getMarkdown()
        displayed = value === initial?.serialized ? initial.source : value
        body.value = displayed
    },
})

watch([editor, body, code], ([instance, text, editingSource]) => {
    if (!instance || editingSource || displayed === text) return
    const document = bytes.value <= markdownLimit && visualDocument(instance.schema, text)
    tooComplex.value = !document
    if (!document) {
        code.value = true
        return
    }
    instance.commands.setContent(document, { emitUpdate: false })
    displayed = text
    initial = { source: text, serialized: instance.getMarkdown() }
})

const cell = computed(() => editor.value && isInTable(editor.value.state) ? selectedRect(editor.value.state) : null)

function keepSelection(event: MouseEvent) {
    if (event.button !== 0 || !(event.target instanceof Element) || !event.target.closest('button:enabled')) return
    event.preventDefault()
    editor.value?.view.focus()
}

function addTable() {
    editor.value?.chain().focus().insertTable({ rows: rows.value + 1, cols: columns.value, withHeaderRow: true }).run()
    tableOpen.value = false
}

function replace(text: string) {
    pending.value = undefined
    body.value = text
    nextTick(() => {
        if (code.value) source.value?.focus()
        else editor.value?.commands.focus('start')
    })
}

let closed = false
onUnmounted(() => { closed = true })

async function importFile() {
    const input = picker.value
    const file = input?.files?.[0]
    if (!input || !file || reading.value) return
    input.value = ''
    reading.value = true
    importError.value = ''
    try {
        const text = await readMarkdown(file)
        if (closed) return
        if (body.value) pending.value = { name: file.name, text }
        else replace(text)
    } catch (error) {
        importError.value = error instanceof Error ? error.message : 'No se pudo importar el archivo.'
    } finally {
        reading.value = false
    }
}
</script>

<template>
    <div class="col-span-full grid grid-cols-1 gap-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="font-medium">Contenido del documento</span>
            <div class="flex flex-wrap items-center gap-1">
                <TButton v-if="baseline !== undefined" size="sm" variant="ghost" :aria-pressed="comparing" @click="comparing = !comparing">
                    <template #icon><FileDiff /></template>{{ comparing ? 'Ocultar cambios' : 'Ver cambios' }}
                </TButton>
                <TButton variant="ghost" size="sm" @click="code = !code; tableOpen = false">
                    <template #icon><Pencil v-if="code" /><Code2 v-else /></template>
                    {{ code ? 'Edición visual' : 'Ver Markdown' }}
                </TButton>
                <input ref="picker" type="file" hidden accept=".md,.markdown" aria-label="Archivo Markdown" @change="importFile">
                <TButton variant="secondary" size="sm" :loading="reading" :disabled="!!pending"
                    title="Archivos .md o .markdown en UTF-8, hasta 256 KiB" @click="picker?.click()">
                    <template #icon><FileUp /></template>Importar Markdown
                </TButton>
            </div>
        </div>
        <p v-if="importError" role="alert" class="text-danger">{{ importError }}</p>
        <div v-if="pending" role="group" aria-label="Confirmar importación" class="flex flex-wrap items-center gap-3 rounded-lg bg-warning-soft p-3">
            <p role="status" class="mr-auto">Importar «{{ pending.name }}» reemplazará el texto actual.</p>
            <TButton variant="secondary" size="sm" @click="pending = undefined">Cancelar importación</TButton>
            <TButton variant="danger" size="sm" @click="replace(pending.text)">Reemplazar contenido</TButton>
        </div>


        <p v-if="tooComplex && code" role="status" class="text-muted">Por el tamaño o la complejidad del contenido, edita el texto original.</p>
        <div class="grid grid-cols-1 gap-4" :class="{ 'md:grid-cols-2': code || comparing }">
            <div v-show="!code" class="rounded-lg border border-slate-300 focus-within:border-brand focus-within:ring-2 focus-within:ring-brand/20">
                <div v-if="editor" class="flex flex-wrap items-center gap-1 rounded-t-lg border-b border-line bg-soft p-1.5"
                    role="group" aria-label="Formato de texto" @mousedown="keepSelection">
                    <TButton variant="ghost" size="sm" aria-label="Deshacer" title="Deshacer" :disabled="!editor.can().undo()" @click="editor.chain().focus().undo().run()">
                        <template #icon><Undo2 /></template>
                    </TButton>
                    <TButton variant="ghost" size="sm" aria-label="Rehacer" title="Rehacer" :disabled="!editor.can().redo()" @click="editor.chain().focus().redo().run()">
                        <template #icon><Redo2 /></template>
                    </TButton>
                    <TButton variant="ghost" size="sm" :aria-pressed="editor.isActive('heading')" :disabled="!!cell" @click="editor.chain().focus().toggleHeading({ level: 2 }).run()">
                        <template #icon><Heading2 /></template>Encabezado
                    </TButton>
                    <TButton variant="ghost" size="sm" :aria-pressed="editor.isActive('bold')" @click="editor.chain().focus().toggleBold().run()">
                        <template #icon><Bold /></template>Negrita
                    </TButton>
                    <TButton variant="ghost" size="sm" :aria-pressed="editor.isActive('italic')" @click="editor.chain().focus().toggleItalic().run()">
                        <template #icon><Italic /></template>Cursiva
                    </TButton>
                    <TButton variant="ghost" size="sm" :aria-pressed="editor.isActive('bulletList')" :disabled="!!cell" @click="editor.chain().focus().toggleBulletList().run()">
                        <template #icon><List /></template>Lista
                    </TButton>
                    <TButton variant="ghost" size="sm" :aria-pressed="editor.isActive('orderedList')" :disabled="!!cell" @click="editor.chain().focus().toggleOrderedList().run()">
                        <template #icon><ListOrdered /></template>Numeración
                    </TButton>
                    <TButton variant="ghost" size="sm" :aria-expanded="tableOpen || !!cell" :disabled="!!cell" @click="tableOpen = !tableOpen">
                        <template #icon><Table2 /></template>Tabla
                    </TButton>
                    <div v-if="cell" role="group" aria-label="Editar tabla" class="flex w-full flex-wrap gap-1 border-t border-line pt-1">
                        <TButton variant="secondary" size="sm" @click="editor.chain().focus().addRowAfter().run()">Añadir fila</TButton>
                        <TButton variant="secondary" size="sm" :disabled="cell.map.width >= 12" @click="editor.chain().focus().addColumnAfter().run()">Añadir columna</TButton>
                        <TButton variant="ghost" size="sm" :disabled="cell.top === 0" @click="editor.chain().focus().deleteRow().run()">Quitar fila</TButton>
                        <TButton variant="ghost" size="sm" :disabled="cell.map.width <= 1" @click="editor.chain().focus().deleteColumn().run()">Quitar columna</TButton>
                        <TButton variant="ghost" size="sm" @click="editor.chain().focus().deleteTable().run()">Quitar tabla</TButton>
                    </div>
                    <div v-else-if="tableOpen" role="group" aria-label="Crear tabla" class="flex w-full flex-wrap items-end gap-3 border-t border-line p-2">
                        <label>Columnas
                            <select v-model="columns"><option v-for="n in 12" :key="n" :value="n">{{ n }}</option></select>
                        </label>
                        <label>Filas de datos
                            <select v-model="rows"><option v-for="n in 30" :key="n" :value="n">{{ n }}</option></select>
                        </label>
                        <TButton variant="secondary" @click="addTable">Insertar tabla</TButton>
                        <p class="max-w-sm self-center text-xs leading-5 text-muted">También puedes pegar varias filas y columnas desde una hoja de cálculo. La primera fila será el encabezado.</p>
                    </div>
                </div>
                <EditorContent :editor class="document-editor" />
                <input v-if="!code" type="hidden" name="markdown" :value="body">
            </div>
            <div v-if="code">
                <label :for="id" class="mb-1.5">Contenido Markdown</label>
                <textarea ref="source" :id v-model="body" name="markdown" required autocomplete="off" spellcheck="false"
                    :aria-invalid="!!issue" :aria-describedby="id + (issue ? '-error' : '-size')"
                    class="block h-[clamp(16rem,38dvh,32rem)] resize-y font-mono leading-6" />
            </div>
            <div v-if="code || comparing">
                <span :id="id + '-panel'" class="mb-1.5 block font-medium">{{ comparing ? 'Cambios respecto a la versión base' : 'Vista previa' }}</span>
                <div role="region" tabindex="0" :aria-labelledby="id + '-panel'"
                    class="h-[clamp(16rem,38dvh,32rem)] overflow-auto rounded-lg border border-line bg-white p-4">
                    <template v-if="comparing">
                        <template v-if="!differences">
                            <p class="mb-3 text-muted">Hay demasiados cambios para resaltarlos. Compara tu texto con esta versión base.</p>
                            <pre class="whitespace-pre-wrap wrap-anywhere font-mono text-sm">{{ baseline }}</pre>
                        </template>
                        <p v-else-if="!differences.length" class="text-muted">Sin cambios respecto a la versión base.</p>
                        <template v-else>
                            <p class="mb-3 flex flex-wrap gap-3 text-xs font-semibold">
                                <span class="text-success">+ Línea añadida</span>
                                <span class="text-danger">− Línea eliminada</span>
                            </p>
                            <div v-for="(row, index) in differences" :key="index"
                                class="flex gap-2 px-1 py-0.5 font-mono text-sm"
                                :class="{
                                    'bg-success-soft text-success': row.kind === 'added',
                                    'bg-danger-soft text-danger': row.kind === 'removed',
                                    'bg-soft text-muted': row.kind === 'gap',
                                }">
                                <span class="w-12 shrink-0 text-right">{{ row.number || '…' }}</span>
                                <span class="w-3 shrink-0">{{ row.kind === 'added' ? '+' : row.kind === 'removed' ? '−' : '' }}</span>
                                <span class="whitespace-pre-wrap wrap-anywhere">{{ row.text }}</span>
                            </div>
                        </template>
                    </template>
                    <p v-else-if="!body.trim()" class="text-muted">Aquí verás el documento con formato mientras escribes.</p>
                    <p v-else-if="issue" class="text-muted">Corrige el contenido para ver el documento.</p>
                    <MarkdownPreview v-else :source="body" />
                </div>
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted">
            <span v-if="issue" :id="id + '-error'" role="alert" class="text-danger">{{ issue }}</span>
            <span v-else>Los cambios aún no se han guardado.</span>
            <span :id="id + '-size'" class="tabular-nums">{{ bytes.toLocaleString('es-CL') }} de {{ markdownLimit.toLocaleString('es-CL') }} bytes</span>
        </div>
    </div>
</template>

<style scoped>
@reference "../../../../css/app.css";
[aria-pressed="true"] { @apply bg-teal-100 text-ink; }
.document-editor :deep(.ProseMirror) {
    @apply h-[clamp(16rem,38dvh,32rem)] overflow-auto rounded-b-lg px-5 py-4 text-sm leading-6 wrap-anywhere whitespace-pre-wrap outline-hidden sm:px-8;
}
.document-editor :deep(.ProseMirror > * + *) { @apply mt-3; }
.document-editor :deep(.ProseMirror > p:only-child:has(> br:only-child)::before) {
    content: 'Empieza a escribir o pega el contenido del documento…';
    @apply pointer-events-none float-left h-0 text-muted;
}
.document-editor :deep(h1) { @apply text-2xl font-bold leading-8; }
.document-editor :deep(h2) { @apply text-lg font-bold leading-7; }
.document-editor :deep(:is(h3,h4,h5,h6)) { @apply text-base font-bold; }
.document-editor :deep(ul) { @apply list-disc pl-6; }
.document-editor :deep(ol) { @apply list-decimal pl-6; }
.document-editor :deep(blockquote) { @apply border-l-4 border-brand bg-soft px-4 py-2; }
.document-editor :deep(code) { @apply rounded bg-soft px-1; }
.document-editor :deep(.tableWrapper) { @apply overflow-x-auto; }
.document-editor :deep(table) { @apply w-full table-fixed border-collapse; }
.document-editor :deep(:is(th,td)) { @apply border border-slate-300 px-3 py-2 text-sm text-ink; }
.document-editor :deep(.selectedCell) { @apply bg-teal-100; }
</style>
