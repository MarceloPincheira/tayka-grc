import { describe, expect, it } from 'vitest'
import { coverageLabel, coverageName } from '../../resources/js/Pages/Compliance/Controls/coverageView'

describe('cobertura consolidada', () => {
    it('nombra el grupo o la empresa sin depender del número de columnas', () => {
        expect(coverageName([{ name: 'Grupo de ejemplo' }], [{ name: 'Norte' }, { name: 'Sur' }])).toBe('Grupo de ejemplo')
        expect(coverageName([], [{ name: 'Empresa única' }])).toBe('Empresa única')
        expect(coverageName([], [{ name: 'Norte' }, { name: 'Sur' }])).toBe('Grupo')
    })
    it('distingue el cumplimiento y la verificación pendiente', () => {
        expect(coverageLabel(null, false)).toBe('No aplica')
        expect(coverageLabel(50, false)).toBe('En proceso')
        expect(coverageLabel(100, false)).toBe('Verificación pendiente')
        expect(coverageLabel(100, true)).toBe('Verificado')
    })
})
