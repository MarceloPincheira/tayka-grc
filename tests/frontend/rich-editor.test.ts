import { describe, expect, it } from 'vitest'
import { getSchema } from '@tiptap/core'
import { EditorState, NodeSelection, type Transaction } from '@tiptap/pm/state'
import { CellSelection, mergeCells, splitCell, TableMap } from '@tiptap/pm/tables'
import { tableFromCells } from '../../resources/js/Pages/Compliance/Editor/markdownVisual'
import { compactDocument, continueWriting, previewDocument, richExtensions } from '../../resources/js/Pages/Compliance/Editor/richText'
import { imageFileError, imageSource, imageWidth, insertImage, moveImage, selectedImage } from '../../resources/js/Pages/Compliance/Editor/richImage'

describe('Editor de plantillas', () => {
    const schema = getSchema(richExtensions)
    const paragraph = schema.node('paragraph', null, schema.text('Procedimiento'))
    const src = 'data:image/png;base64,iVBORw0KGgo='
    const image = schema.node('image', { src, width: 150, align: 'right', alt: 'Mapa de procesos' })

    it.each(['tableHeader', 'tableCell'])('conserva párrafos, listas y combinaciones de una transcripción en %s', type => {
        const item = schema.node('listItem', null, schema.node('paragraph', null, schema.text('Verificar', [schema.mark('bold')])))
        const children = [paragraph, schema.node('bulletList', null, item), schema.node('orderedList', { start: 3 }, item)]
        const cell = schema.node(type, { colspan: 2 }, children)
        const table = schema.node('table', null, schema.node('tableRow', null, cell))
        const doc = schema.node('doc', null, [table])
        const saved = compactDocument(doc.toJSON())
        const reopened = schema.nodeFromJSON(saved)
        reopened.check()
        expect(reopened.eq(doc)).toBe(true)
        expect(TableMap.get(reopened.child(0)).width).toBe(2)
        expect(() => schema.node(type, null, table)).toThrow()
        expect(() => schema.node(type, null, schema.node('heading', { level: 2 }))).toThrow()
    })

    it('guarda los atributos de impresión sin introducir HTML ni atributos nulos', () => {
        const textStyle = schema.mark('textStyle', { fontSize: 15, color: '#095a48', fontFamily: 'Times New Roman' })
        const doc = schema.node('doc', null, [
            schema.node('heading', { level: 2, lineHeight: 1.5, textAlign: 'center' },
                schema.text('Controles', [textStyle, schema.mark('bold'), schema.mark('underline')])),
            schema.node('pageBreak'), image, paragraph,
        ])
        const data = compactDocument(doc.toJSON())
        expect(data.content?.[0].attrs).toMatchObject({ level: 2, lineHeight: 1.5, textAlign: 'center' })
        expect(data.content?.[0].content?.[0].marks).toContainEqual({ type: 'textStyle', attrs: textStyle.attrs })
        expect(data.content?.[1].type).toBe('pageBreak')
        expect(data.content?.[2].attrs).toEqual({ src, width: 150, align: 'right', alt: 'Mapa de procesos' })
        expect(JSON.stringify(data)).not.toContain('null')
        expect(schema.nodeFromJSON(data).eq(doc)).toBe(true)
    })

    it('sustituye campos en la vista de lectura, sin editar la plantilla ni interpretar HTML', () => {
        const cell = tableFromCells(schema, [['{{documento.titulo}}', 'Grupo {{grupo.nombre}}']])
        const data = schema.node('doc', null, [cell, image]).toJSON()
        const preview = previewDocument(data, { 'documento.titulo': '', 'grupo.nombre': '<strong>Ejemplo</strong>' })
        expect(schema.nodeFromJSON(preview).textContent).toBe('Grupo <strong>Ejemplo</strong>')
        expect(schema.nodeFromJSON(data).textContent).toBe('{{documento.titulo}}Grupo {{grupo.nombre}}')
        expect(preview.content?.[1]).toEqual(data.content[1])
    })

    it('combina y vuelve a separar celdas sin perder texto ni el estilo de los bordes', () => {
        const rows = tableFromCells(schema, [['Clave', 'Nombre'], ['A', 'Acceso']])
        const table = schema.node('table', { border: 'horizontal' }, rows.content)
        const doc = schema.node('doc', null, table)
        const offsets = TableMap.get(table).map
        let state = EditorState.create({ doc, selection: CellSelection.create(doc, offsets[2] + 1, offsets[3] + 1) })
        const apply = (tr: Transaction) => { state = state.apply(tr) }
        expect(mergeCells(state, apply)).toBe(true)
        const data = compactDocument(state.doc.toJSON())
        const merged = data.content?.[0].content?.[1].content?.[0]
        expect(merged?.attrs).toEqual({ colspan: 2, rowspan: 1 })
        expect(merged?.content).toHaveLength(2)
        expect(splitCell(state, apply)).toBe(true)
        expect(state.doc.child(0).attrs.border).toBe('horizontal')
        expect(state.doc.child(0).child(1).childCount).toBe(2)
        expect(state.doc.textContent).toBe(doc.textContent)
    })

    it('permite escribir tras una tabla o salto final y conserva el cursor si se edita una celda', () => {
        const table = tableFromCells(schema, [['Clave', 'Objetivo']])
        const state = EditorState.create({ doc: schema.node('doc', null, table) })
        const tr = state.tr
        continueWriting(tr)
        expect(tr.doc.lastChild?.type.name).toBe('paragraph')
        expect(tr.selection.from).toBe(state.selection.from)
        const page = EditorState.create({ doc: schema.node('doc', null, [paragraph, schema.node('pageBreak')]) }).tr
        continueWriting(page)
        page.insertText('Página 2')
        expect(page.doc.child(1).type.name).toBe('pageBreak')
        expect(page.doc.lastChild?.textContent).toBe('Página 2')
    })

    it('reordena imágenes con el teclado y evita sacarlas del documento', () => {
        const doc = schema.node('doc', null, [image, paragraph])
        let state = EditorState.create({ doc, selection: NodeSelection.create(doc, 0) })
        expect(moveImage(state, -1)).toBeNull()
        state = state.apply(moveImage(state, 1)!)
        expect(state.doc.lastChild?.eq(image)).toBe(true)
        expect(state.selection.from).toBe(paragraph.nodeSize)
        expect(moveImage(state, 1)).toBeNull()
        state = state.apply(moveImage(state, -1)!)
        expect(state.doc.eq(doc)).toBe(true)
    })

    it('refleja la alineación de la selección inmediatamente después de cada transacción', () => {
        const doc = schema.node('doc', null, [image, paragraph])
        const state = EditorState.create({ doc, selection: NodeSelection.create(doc, 0) })
        expect(selectedImage(state)?.align).toBe('right')
        const tr = state.tr.setNodeAttribute(0, 'align', 'center')
        expect(selectedImage(state.apply(tr))?.align).toBe('center')
        expect(selectedImage(state.apply(state.tr.deleteSelection()))).toBeNull()
    })

    it('selecciona la imagen incluso al insertarla tras texto con formato y permite seguir escribiendo', () => {
        const contents = schema.node('paragraph', null, schema.text('Plano', [schema.mark('bold')]))
        const initial = EditorState.create({ doc: schema.node('doc', null, contents) })
        const state = initial.apply(insertImage(initial, image.toJSON(), contents.nodeSize - 1))
        expect(state.doc.child(0).eq(contents)).toBe(true)
        expect(state.doc.child(1).eq(image)).toBe(true)
        expect(state.doc.lastChild?.type.name).toBe('paragraph')
        expect(state.selection).toBeInstanceOf(NodeSelection)
        expect(state.selection.from).toBe(contents.nodeSize)
        const table = tableFromCells(schema, [['Origen', 'Destino']])
        const inside = EditorState.create({ doc: schema.node('doc', null, table) })
        expect(() => insertImage(inside, image.toJSON())).toThrow('fuera de tablas')
    })

    it('limita el tamaño y evita recursos enlazados o imágenes activas', () => {
        expect(imageSource(src)).toBe(src)
        for (const invalid of ['https://remoto.invalid/foto.png', 'data:image/svg+xml;base64,AAAA', 'blob:archivo', 'data:image/png;base64,a!"']) {
            expect(imageSource(invalid)).toBeNull()
        }
        expect(imageWidth(10)).toBe(40)
        expect(imageWidth(641)).toBe(640)
        expect(imageWidth(129.5)).toBe(130)
        expect(imageFileError(new File(['x'], 'esquema.png', { type: 'image/png' }))).toBeUndefined()
        expect(imageFileError(new File(['x'], 'imagen.svg', { type: 'image/svg+xml' }))).toBeTruthy()
        expect(imageFileError(new File([new Uint8Array(1024 * 1024 + 1)], 'grande.png', { type: 'image/png' }))).toBeTruthy()
    })
})
