import { render } from 'vue'
import { Markdown } from '@tiptap/markdown'
import StarterKit from '@tiptap/starter-kit'
import { Table, TableCell, TableHeader, TableRow } from '@tiptap/extension-table'
import { closeHistory } from '@tiptap/pm/history'
import { DOMParser, Fragment, Slice, type Schema } from '@tiptap/pm/model'
import { handlePaste, isInTable, selectedRect } from '@tiptap/pm/tables'
import type { EditorView } from '@tiptap/pm/view'
import { pastedTable } from './markdown'
import { formattedDocument } from './markdownPreview'

// Las celdas Markdown son de una línea. Evita rellenar todas las filas al ancho de la celda mayor.
const CompactTable = Table.extend({
    renderMarkdown(node, helpers) {
        const rows = (node.content ?? []).map(row => (row.content ?? []).map(cell => {
            const value = helpers.renderChildren(cell.content ?? [])
            return value.replace(/\r?\n/g, ' ').replace(/\\.|\|/g, part => part === '|' ? '\\|' : part)
        }))
        if (!rows.length) return ''
        rows.splice(1, 0, rows[0].map(() => '---'))
        return rows.map(row => '| ' + row.join(' | ') + ' |').join('\n')
    },
})

export const visualExtensions = [
    StarterKit.configure({ link: false, underline: false, trailingNode: false }),
    Markdown,
    CompactTable.configure({ renderWrapper: true, cellMinWidth: 112 }),
    TableRow,
    TableCell.extend({ content: 'paragraph' }),
    TableHeader.extend({ content: 'paragraph' }).configure({ HTMLAttributes: { scope: 'col' } }),
]

// La misma vista permitida alimenta la lectura y el editor. Nunca se analiza HTML del usuario.
export function visualDocument(schema: Schema, source: string) {
    const nodes = formattedDocument(source)
    if (!nodes) return null
    const container = document.createElement('div')
    render(nodes, container)
    const doc = DOMParser.fromSchema(schema).parse(container)
    render(null, container)
    return doc
}

export function tableFromCells(schema: Schema, cells: string[][], header = true) {
    const rows = cells.map((row, index) => schema.node('tableRow', null, row.map(text => {
        const type = index === 0 && header ? 'tableHeader' : 'tableCell'
        return schema.node(type, null, schema.node('paragraph', null, text ? schema.text(text) : undefined))
    })))
    return schema.node('table', null, rows)
}

export function pastePlainText(view: EditorView, event: ClipboardEvent) {
    event.preventDefault()
    const text = event.clipboardData?.getData('text/plain') ?? ''
    if (!text) return true
    const cells = pastedTable(text)
    const rect = isInTable(view.state) ? selectedRect(view.state) : null
    if (cells && (!rect || rect.left + cells[0].length <= 12)) {
        const table = tableFromCells(view.state.schema, cells, !rect || rect.top === 0)
        if (rect) handlePaste(view, event, new Slice(Fragment.from(table), 0, 0))
        else view.dispatch(view.state.tr.replaceSelectionWith(table).scrollIntoView())
        view.dispatch(closeHistory(view.state.tr))
    } else {
        view.pasteText(rect ? text.replace(/\r?\n/g, ' ') : text, event)
    }
    return true
}
