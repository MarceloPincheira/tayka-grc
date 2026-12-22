import { Extension, Mark, Node, type JSONContent } from '@tiptap/core'
import StarterKit from '@tiptap/starter-kit'
import { Table, TableCell, TableHeader, TableRow, TableView } from '@tiptap/extension-table'
import { TextSelection, type Transaction } from '@tiptap/pm/state'
import { paperFonts, sheetText } from '../Templates/template'
import { RichImage } from './richImage'

export const spacing = [1, 1.15, 1.5, 2]
export const alignments = ['left', 'center', 'right', 'justify']
export const borders = { all: 'Todos los bordes', horizontal: 'Solo horizontales', none: 'Sin bordes' }

// Un salto o una tabla al final no dejan un punto de inserción para escribir después.
export function continueWriting(tr: Transaction) {
    const last = tr.doc.lastChild?.type.name
    if (last === 'table' || last === 'pageBreak') {
        tr.insert(tr.doc.content.size, tr.doc.type.schema.node('paragraph'))
        if (last === 'pageBreak') tr.setSelection(TextSelection.atEnd(tr.doc))
    }
    return true
}

export function previewDocument(doc: JSONContent, fields: Record<string, string>): JSONContent {
    if (doc.type === 'text' && doc.text) return { ...doc, text: sheetText(doc.text, fields) }
    if (!doc.content) return doc
    const content = doc.content.map(child => previewDocument(child, fields)).filter(child => child.text !== '')
    return { ...doc, content }
}

// ProseMirror incluye atributos opcionales con valor nulo (colwidth, align, tipo de lista…).
export function compactDocument(doc: JSONContent): JSONContent {
    const clean = { ...doc }
    if (doc.attrs) {
        const attrs = Object.fromEntries(Object.entries(doc.attrs).filter(([, value]) => value != null))
        if (Object.keys(attrs).length) clean.attrs = attrs
        else delete clean.attrs
    }
    if (doc.marks) clean.marks = doc.marks.map(mark => ({ ...compactDocument(mark), type: mark.type }))
    if (doc.content) clean.content = doc.content.map(compactDocument)
    return clean
}

const TextStyle = Mark.create({
    name: 'textStyle',
    addAttributes: () => ({
        fontFamily: { default: null }, fontSize: { default: null }, color: { default: null },
    }),
    renderHTML({ mark }) {
        const { fontFamily, fontSize, color } = mark.attrs
        const style = []
        if (paperFonts.includes(fontFamily)) style.push('font-family:' + fontFamily)
        if (Number.isInteger(fontSize) && fontSize >= 8 && fontSize <= 48) style.push('font-size:' + fontSize + 'pt')
        if (/^#[0-9a-f]{6}$/i.test(color)) style.push('color:' + color)
        return ['span', { style: style.join(';') }, 0]
    },
})

const ParagraphStyle = Extension.create({
    name: 'paragraphStyle',
    addGlobalAttributes: () => [{
        types: ['paragraph', 'heading'],
        attributes: {
            textAlign: {
                default: null,
                renderHTML: ({ textAlign }) => alignments.includes(textAlign) ? { style: 'text-align:' + textAlign } : {},
            },
            lineHeight: {
                default: null,
                renderHTML: ({ lineHeight }) => spacing.includes(lineHeight) ? { style: 'line-height:' + lineHeight } : {},
            },
        },
    }],
})

const PageBreak = Node.create({
    name: 'pageBreak',
    group: 'block',
    atom: true,
    renderHTML: () => ['div', { 'data-page-break': '', role: 'separator', 'aria-label': 'Salto de página' }, 'Salto de página'],
})

class ScrollableTable extends TableView {
    constructor(...args: ConstructorParameters<typeof TableView>) {
        super(...args)
        this.dom.tabIndex = 0
        this.dom.setAttribute('role', 'region')
        this.dom.setAttribute('aria-label', 'Tabla del documento')
    }
}

const StyledTable = Table.extend({
    addAttributes: () => ({
        border: {
            default: 'all',
            renderHTML: ({ border }) => ({ 'data-border': border }),
        },
    }),
})

const cellContent = '(paragraph | bulletList | orderedList)+'

export const richExtensions = [
    StarterKit.configure({
        code: false, codeBlock: false, link: false, heading: { levels: [1, 2, 3] },
        trailingNode: false,
    }),
    ParagraphStyle, TextStyle, PageBreak, RichImage,
    StyledTable.configure({ renderWrapper: true, cellMinWidth: 72, View: ScrollableTable }),
    TableRow,
    TableCell.extend({ content: cellContent }),
    TableHeader.extend({ content: cellContent }).configure({ HTMLAttributes: { scope: 'col' } }),
]
