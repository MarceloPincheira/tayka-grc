import { diffArrays } from 'diff'

export const markdownLimit = 256 * 1024

export function markdownError(source: string, bytes: number) {
    if (bytes > markdownLimit) return 'Reduce el contenido a 256 KiB como máximo.'
    if (!/[^\s\p{Cf}]/u.test(source)) return 'Escribe el contenido del documento.'
    if (/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f-\x9f\u202a-\u202e\u2066-\u2069]/u.test(source)) {
        return 'Quita los caracteres de control del texto.'
    }
    return ''
}

export async function readMarkdown(file: File) {
    if (!/\.(md|markdown)$/i.test(file.name)) throw new Error('Elige un archivo .md o .markdown.')
    if (file.size > markdownLimit) throw new Error('El archivo debe ocupar como máximo 256 KiB.')

    let source: string
    try {
        const bytes = await file.arrayBuffer()
        source = new TextDecoder('utf-8', { fatal: true }).decode(bytes).replace(/\r\n?/g, '\n')
    } catch {
        throw new Error('No se pudo leer el archivo. Guárdalo como texto UTF-8 y vuelve a intentarlo.')
    }
    const error = markdownError(source, file.size)
    if (error) throw new Error(error)
    return source
}

export function pastedTable(text: string) {
    if (!text.includes('\t') || new TextEncoder().encode(text).byteLength > markdownLimit) return null
    const lines = text.replace(/\r\n?/g, '\n').replace(/\n$/, '').split('\n')
    // Mantener el pegado normal si la selección no es rectangular o incluye celdas multilínea.
    if (lines.length < 2 || lines.length > 1000 || /(^|[\n\t])"/.test(text)) return null
    const cells = lines.map(line => line.split('\t'))
    const count = cells[0].length
    if (count < 2 || count > 12 || cells.some(row => row.length !== count)) return null
    return cells
}

type Difference = { number: number; kind: 'same' | 'added' | 'removed' | 'gap'; text: string }

export function markdownChanges(baseline: string, source: string): Difference[] | null {
    if (baseline === source) return []
    const chunks = diffArrays(baseline.split('\n'), source.split('\n'), { maxEditLength: 400, timeout: 50 })
    if (!chunks) return null

    const rows: Difference[] = []
    let oldLine = 1
    let newLine = 1
    for (const chunk of chunks) {
        const kind = chunk.added ? 'added' : chunk.removed ? 'removed' : 'same'
        for (const [index, text] of chunk.value.entries()) {
            if (kind === 'same' && chunk.count > 6 && index >= 2 && index < chunk.count - 2) {
                if (index === 2) rows.push({ kind: 'gap', number: 0, text: `${chunk.count - 4} líneas sin cambios` })
            } else {
                rows.push({ kind, number: chunk.removed ? oldLine : newLine, text })
            }
            if (!chunk.added) oldLine++
            if (!chunk.removed) newLine++
        }
    }
    return rows
}
