import { expect, it } from 'vitest'
import { editableBody, correctionPayload } from '../../resources/js/Pages/Compliance/Documents/transcription'

it('lee la estructura guardada sin interpretar texto del original como un campo o una instrucción', () => {
    const text = '{{documento.codigo}} **expresión**'
    const editor_json = {
        type: 'doc',
        content: [{
            type: 'heading', attrs: { level: 2 },
            content: [{ type: 'text', text, marks: [{ type: 'bold' }] }],
        }],
    }
    const body = editableBody({ markdown: 'Texto alternativo', editor_json })
    expect(body).toEqual(editor_json)
    expect(body).not.toBe(editor_json)
})

it('envía la revisión base y la corrección enriquecida sin sobrescribir la fuente ni adjuntar Markdown', () => {
    const body = {
        type: 'doc',
        content: [{ type: 'paragraph', attrs: { textAlign: null }, content: [{ type: 'text', text: 'Corrección' }] }],
    }
    const payload = correctionPayload(4, body)
    expect(Object.keys(payload).sort()).toEqual(['base_revision', 'editor_json'])
    expect(payload.base_revision).toBe(4)
    expect(JSON.parse(payload.editor_json)).toEqual({
        type: 'doc',
        content: [{ type: 'paragraph', content: [{ type: 'text', text: 'Corrección' }] }],
    })
})

it('evita corregir con una conversión incompleta si el texto legado supera los límites', () => {
    expect(editableBody({ markdown: 'sección\n'.repeat(5001), editor_json: null })).toBeNull()
})
