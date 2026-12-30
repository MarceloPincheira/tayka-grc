import { it, expect } from 'vitest'
import { fragmentUrl, sourceFromLink, canReceive, fragmentFields, parseColumns, setupCommand, validFragment, validSourceId } from '../../resources/js/Pages/Assistance/helpers'

it('ofrece solo conexiones completadas que pueden recibir texto', () => {
    const active = { connected: true, content: true, restricted_content: false }
    expect(canReceive(active)).toBe(true)
    expect(canReceive({ ...active, connected: false })).toBe(false)
    expect(canReceive({ ...active, content: false })).toBe(false)
})

it('comprueba el permiso efectivo de contenido restringido al cambiar de fuente manual', () => {
    const partial = { connected: true, content: true, classes: ['restricted', 'internal'], restricted_content: false }
    for (const type of ['source', 'training', 'decision', 'corte', 'answer'] as const) {
        expect(canReceive(partial, type)).toBe(false)
        expect(canReceive({ ...partial, restricted_content: true }, type)).toBe(true)
    }
    for (const type of ['document', 'evidence', 'revision'] as const) {
        expect(canReceive(partial, type)).toBe(true)
    }
})

it('orienta al registro correcto de cada fuente', () => {
    expect(fragmentFields.source.help).toMatch(/archivo.*Incorporar SGSI/)
    expect(fragmentFields.revision.help).toContain('Fuente inicial')
    expect(fragmentFields.decision.help).toContain('decision_id')
    expect(fragmentFields.corte.help).toContain('Elegir corte')
    expect(fragmentFields.answer.help).toContain('#pregunta-')
    for (const key of ['document', 'evidence', 'revision'] as const) {
        expect(fragmentFields[key].label).toContain('ID de la versión')
        expect(fragmentFields[key].help).toContain('/versiones/')
    }
})

it('requiere un identificador numérico positivo antes de revisar el texto', () => {
    expect(validSourceId(19)).toBe(true)
    for (const value of ['', 0, -1, 1.2, NaN, Infinity, 2 ** 53]) expect(validSourceId(value)).toBe(false)
})

it('impide confirmar un fragmento vacío, inventado o demasiado largo', () => {
    expect(validFragment('abc', 'ab')).toBe(true)
    for (const text of ['', ' ', 'bcx', 'a'.repeat(4001)]) expect(validFragment('abc', '' + text)).toBe(false)
})
it('mantiene la columna de origen y exige un único destino por columna y por campo', () => {
    expect(parseColumns('A=name, C=owner_position_id')).toEqual({ A: 'name', C: 'owner_position_id' })
    for (const mapping of ['A=name,B=name', 'A=name,A=kind', '1=name', '']) expect(parseColumns(mapping)).toBeNull()
})

it('prepara el comando para cada conector sin mezclar el alta de escritorio y de CLI', () => {
    expect(setupCommand('chatgpt', 'http://localhost:8080')).toBe('node chatgpt.mjs http://localhost:8080')
    expect(setupCommand('codex', 'https://grc.example.org/')).toBe('node codex.mjs https://grc.example.org')
    expect(setupCommand('code', 'https://grc.example.org')).toBe('node install.mjs https://grc.example.org')
    expect(setupCommand('desktop', 'https://grc.example.org')).toBeNull()
})
it('evita mostrar comandos para destinos con credenciales, rutas o caracteres de shell', () => {
    for (const value of ['https://usuario@equipo.test', 'https://equipo.test;id', 'http://grc.test',
        'https://equipo.test/mcp', 'https://grc.test?a=2', 'https://$(id)', 'https://equipo.test\nid', '']) {
        expect(setupCommand('codex', value)).toBeNull()
    }
})

it('prepara la referencia sin enviar el archivo ni preseleccionar conexión', () => {
    const url = fragmentUrl('source', 21)
    expect(url).toBe('/asistencia-local?type=source&id=21#compartir')
    expect(sourceFromLink(url)).toBe(21)
    expect(fragmentUrl('training', 7)).toBe('/asistencia-local?type=training&id=7#compartir')
    expect(fragmentUrl('document', 7)).toBe('/asistencia-local')
})

it('no confunde un enlace ambiguo, una autorización o una revisión con un archivo por preparar', () => {
    for (const query of ['id=7', 'type=training&id=7', 'type=source&id=7&type=source', 'type=source&id=1e1',
        'type=source&id=0', 'type=source&id=7&id=8', 'type=source&id=7&code=x', 'type=source&id=7&connection=4']) {
        expect(sourceFromLink('/asistencia-local?' + query)).toBeUndefined()
    }
})

it('limita la elección de destino del archivo a conexiones aptas para contenido restringido', () => {
    const active = { connected: true, content: true, restricted_content: true }
    expect(canReceive(active, 'source')).toBe(true)
    expect(canReceive({ ...active, connected: false }, 'source')).toBe(false)
    expect(canReceive({ ...active, content: false }, 'source')).toBe(false)
    expect(canReceive({ ...active, restricted_content: false }, 'source')).toBe(false)
})
