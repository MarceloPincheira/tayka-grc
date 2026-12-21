import { describe, expect, it } from 'vitest'
import { getSchema } from '@tiptap/core'
import { MarkdownManager } from '@tiptap/markdown'
import { history, undo, redo } from '@tiptap/pm/history'
import { EditorState, TextSelection, type Transaction } from '@tiptap/pm/state'
import { addColumnAfter } from '@tiptap/pm/tables'
import type { EditorView } from '@tiptap/pm/view'
import { pastePlainText, tableFromCells, visualExtensions } from '../../resources/js/Pages/Compliance/Editor/markdownVisual'
import { renderToString } from 'vue/server-renderer'
import {
    markdownChanges, markdownError, markdownLimit, pastedTable, readMarkdown,
} from '../../resources/js/Pages/Compliance/Editor/markdown'
import { markdownPreview } from '../../resources/js/Pages/Compliance/Editor/markdownPreview'

describe('Vista previa de documentos', () => {
    it('presenta títulos, listas, tablas, énfasis y código como elementos semánticos', async () => {
        const source = [
            '## Alcance', '', '3. **Revisar** el acceso.', '4. *Registrar* la fecha.', '',
            '| Tarea | Plazo |', '| --- | --- |', '| Avisar | Hoy |', '', '`<saldo>`',
        ].join('\n')
        const html = await renderToString(markdownPreview(source))
        expect(html).toMatch(/<h2[^>]*>Alcance<\/h2>/)
        expect(html).toMatch(/<ol[^>]*start="3"/)
        expect(html).toMatch(/<strong[^>]*>Revisar<\/strong>/)
        expect(html).toMatch(/<em[^>]*>Registrar<\/em>/)
        expect(html).toMatch(/<th [^>]*scope="col"[^>]*>Tarea<\/th>/)
        expect(html).toMatch(/<td [^>]*>Hoy<\/td>/)
        expect(html).toMatch(/<code [^>]*>&lt;saldo&gt;<\/code>/)
    })

    it('conserva texto de enlaces, imágenes y HTML sin crear destinos ni recursos', async () => {
        const source = [
            '<img src="https://remoto.invalid/logo.png">', '<script>ejemplo</script>',
            '![Plano](https://remoto.invalid/imagen.svg)', '[Sitio](https://remoto.invalid)',
            '[Referencia](javascript:void(0))', '<https://remoto.invalid>', '<contacto@example.invalid>',
        ].join('\n\n')
        const html = await renderToString(markdownPreview(source))
        expect(html).toContain('&lt;img')
        expect(html).toContain('&lt;script&gt;ejemplo&lt;/script&gt;')
        expect(html).toContain('![Plano](https://remoto.invalid/imagen.svg)')
        expect(html).toContain('Referencia')
        expect(html).not.toMatch(/<(img|a|script|svg|iframe|link)\b/i)
    })

    it('muestra la fuente completa de estructuras muy profundas o extensas', async () => {
        for (const source of ['> '.repeat(30) + 'Final', '- Línea\n'.repeat(5001) + 'Final']) {
            const html = await renderToString(markdownPreview(source))
            expect(html).toContain('texto original')
            expect(html).toContain('Final</pre>')
        }
    })
})

describe('Importación de Markdown', () => {
    it('conserva espacios, tildes y saltos del editor al importar archivos UTF-8', async () => {
        const file = new File(['\uFEFF  ## Acción  \r\n\tTexto\r\n'], 'accion.MARKDOWN')
        expect(await readMarkdown(file)).toBe('  ## Acción  \n\tTexto\n')
    })

    it('mide bytes, incluido el límite exacto con caracteres multibyte', async () => {
        const text = 'á'.repeat(markdownLimit / 2)
        expect(await readMarkdown(new File([text], 'alcance.md'))).toBe(text)
        await expect(readMarkdown(new File([text + 'a'], 'alcance.md'))).rejects.toThrow('256 KiB')
        expect(markdownError(text + 'a', markdownLimit + 1)).toContain('256 KiB')
    })

    it.each([
        ['archivo.md.txt', 'Texto', '.md o .markdown'],
        ['archivo.md', new Uint8Array([0xc3, 0x28]), 'UTF-8'],
        ['archivo.md', ' \t\n', 'Escribe'],
        ['archivo.md', 'Inicio\0Fin', 'caracteres de control'],
        ['archivo.md', 'Inicio\u202eFin', 'caracteres de control'],
        ['archivo.md', '\u200b', 'Escribe'],
    ] as const)('rechaza archivos inválidos (%s, %s)', async (name, content, message) => {
        await expect(readMarkdown(new File([content], name))).rejects.toThrow(message)
    })
})

describe('Edición visual de documentos', () => {
    const schema = getSchema(visualExtensions)
    const markdown = new MarkdownManager({ extensions: visualExtensions })

    function serializeTable(cells: string[][]) {
        const table = tableFromCells(schema, cells)
        table.check()
        return markdown.serialize(schema.node('doc', null, table).toJSON())
    }

    it('guarda el encabezado, la negrita y la cursiva como Markdown de texto', async () => {
        const doc = schema.node('doc', null, [
            schema.node('heading', { level: 2 }, schema.text('Revisión')),
            schema.node('paragraph', null, [
                schema.text('Registrar', [schema.mark('bold')]), schema.text(' la '), schema.text('decisión', [schema.mark('italic')]),
            ]),
        ])
        const text = markdown.serialize(doc.toJSON())
        expect(text).toContain('## Revisión')
        expect(text).toContain('**Registrar**')
        const html = await renderToString(markdownPreview(text))
        expect(html).toMatch(/<em[^>]*>decisión<\/em>/)
    })

    it('muestra diagramas como código inerte sin cargar su contenido', async () => {
        const source = ['```mermaid', 'graph TD', 'A --> B', '<img src="https://remoto.invalid/diagrama.svg">', '```'].join('\n')
        const html = await renderToString(markdownPreview(source))
        expect(html).toMatch(/<pre[^>]*><code[^>]*>graph TD\nA --&gt; B/)
        expect(html).toContain('&lt;img')
        expect(html).not.toContain('<img')
    })

    it('conserva el lenguaje y el cuerpo del bloque sin añadir líneas al editar otra sección', async () => {
        const fence = '```'
        const source = [fence + 'mermaid', 'flowchart LR', '  A --> B', fence].join('\n')
        const html = await renderToString(markdownPreview(source))
        const code = html.match(/<code class="language-([\w-]+)">([^<]+)<\/code>/)
        expect(code?.[1]).toBe('mermaid')
        expect(code?.[2]).toBe('flowchart LR\n  A --&gt; B')
        const node = schema.node('codeBlock', { language: code![1] }, schema.text(code![2].replace('&gt;', '>')))
        expect(markdown.serialize(schema.node('doc', null, node).toJSON())).toBe(source)
    })

    it('no adopta atributos ni clases arbitrarias de la etiqueta de código', async () => {
        const source = ['```mermaid" autofocus class="hidden', 'A', '```'].join('\n')
        const html = await renderToString(markdownPreview(source))
        expect(html).not.toMatch(/autofocus|hidden/)
    })

    it('conserva filas, encabezados y celdas vacías en el documento guardado', async () => {
        const text = serializeTable([['Tarea', 'Área'], ['', ''], ['Revisar', '']])
        const html = await renderToString(markdownPreview(text))
        expect(html.match(/<th /g)).toHaveLength(2)
        expect(html.match(/<td /g)).toHaveLength(4)
        expect(html).toContain('Área</th>')
    })

    it('convierte datos tabulados con tildes, barras y formato literal en una tabla editable', async () => {
        const cells = pastedTable('Acción\tNotas\r\nA | B\t**revisar**\r\n')!
        expect(cells).toEqual([['Acción', 'Notas'], ['A | B', '**revisar**']])
        const html = await renderToString(markdownPreview(serializeTable(cells)))
        expect(html).toContain('A | B</td>')
        expect(html).toContain('**revisar**</td>')
        expect(html).not.toContain('<strong')
    })

    it('al deshacer una columna conserva la tabla recién pegada y admite rehacer el cambio', () => {
        let state = EditorState.create({ schema, plugins: [history({ newGroupDelay: 60000 })] })
        const dispatch = (tr: Transaction) => { state = state.apply(tr) }
        const view = { get state() { return state }, dispatch } as EditorView
        const paste = { preventDefault() {}, clipboardData: { getData: () => 'Área\tCargo\nSoporte\tJefatura' } } as ClipboardEvent
        pastePlainText(view, paste)
        dispatch(state.tr.setSelection(TextSelection.atStart(state.doc)))
        const pasted = state.doc
        expect(addColumnAfter(state, dispatch)).toBe(true)
        expect(state.doc.firstChild?.firstChild?.childCount).toBe(3)
        expect(undo(state, dispatch)).toBe(true)
        expect(state.doc.eq(pasted)).toBe(true)
        expect(redo(state, dispatch)).toBe(true)
        expect(state.doc.firstChild?.firstChild?.childCount).toBe(3)
    })

    it('conserva las barras inversas junto a un separador y escapa HTML en celdas', async () => {
        const html = await renderToString(markdownPreview(serializeTable([
            ['Título', 'Notas'], ['Ruta \\| valor', '<img src="https://remoto.invalid/uno.svg">'],
        ])))
        expect(html).toContain('Ruta \\| valor</td>')
        expect(html).toContain('&lt;img')
        expect(html).not.toContain('<img')
    })

    it('no convierte en tabla un pegado que excede la capacidad del editor', () => {
        const twelve = Array(12).fill('A').join('\t')
        expect(pastedTable(twelve + '\n' + twelve)?.[0]).toHaveLength(12)
        expect(pastedTable(twelve + '\tB\n' + twelve + '\tB')).toBeNull()
        expect(pastedTable('A\tB\n'.repeat(1001))).toBeNull()
        expect(pastedTable('á'.repeat(markdownLimit / 2) + '\tB\n1\t2')).toBeNull()
    })

    it('respeta el pegado de texto normal, bloques con sangría y tablas irregulares', () => {
        expect(pastedTable('Una\tlínea')).toBeNull()
        expect(pastedTable('Primera\n\tSegunda')).toBeNull()
        expect(pastedTable('A\tB\n1\t2\t3')).toBeNull()
    })
})

describe('Comparación con la versión base', () => {
    it('distingue una sustitución de una inserción conservando números y contexto', () => {
        expect(markdownChanges('A\nB\nC', 'A\nD\nC\nE')).toEqual([
            { number: 1, kind: 'same', text: 'A' },
            { number: 2, kind: 'removed', text: 'B' },
            { number: 2, kind: 'added', text: 'D' },
            { number: 3, kind: 'same', text: 'C' },
            { number: 4, kind: 'added', text: 'E' },
        ])
    })

    it('diferencia una versión idéntica de una comparación demasiado costosa', () => {
        expect(markdownChanges('Texto', 'Texto')).toEqual([])
        expect(markdownChanges('A\n'.repeat(500), 'B\n'.repeat(500))).toBeNull()
        const base = 'Línea sin modificar\n'.repeat(1000)
        expect(markdownChanges(base, base + 'Fin')).toContainEqual({ kind: 'gap', number: 0, text: '996 líneas sin cambios' })
    })
})
