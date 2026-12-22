import { it, expect } from 'vitest'
import { canReceive, fragmentFields, parseColumns, setupCommand, validFragment, validSourceId } from '../../resources/js/Pages/Assistance/helpers'

it('ofrece solo conexiones completadas que pueden recibir texto', () => {
    expect(canReceive({ connected: true, content: true })).toBe(true)
    expect(canReceive({ connected: false, content: true })).toBe(false)
    expect(canReceive({ connected: true, content: false })).toBe(false)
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
