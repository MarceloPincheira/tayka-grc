import { describe, expect, it } from 'vitest'
import { controlLink, decimalValue, searchText } from '../../resources/js/Pages/Workspace/types'

describe('Indicadores', () => {
    it('acepta coma decimal sin redondear ni interpretar separadores de miles', () => {
        expect(decimalValue(' -0,0025 ')).toBe('-0.0025')
        expect(decimalValue('0')).toBe('0')
        expect(decimalValue('99.12')).toBe('99.12')
        expect(decimalValue('1.000,10')).toBe('1.000.10')
        expect(decimalValue('')).toBe('')
    })
})

describe('Detalle de cobertura', () => {
    it('conserva fecha de corte, país, empresa y alcance del panel, sin parámetros ajenos al control', () => {
        expect(controlLink(19, { company: 12, scope: '51', country: 'Perú', until: '2026-04-30', from: '2026-01-01', critical: 80 }))
            .toBe('/controles?control_id=19&country=Per%C3%BA&company_id=12&scope_id=51&date=2026-04-30')
    })

    it('omite filtros vacíos y trata la puntuación como texto', () => {
        expect(controlLink(7, { company: null, scope: '', country: 'A&B' })).toBe('/controles?control_id=7&country=A%26B')
    })
})

describe('Búsqueda en inventario y comunicaciones', () => {
    it('ignora acentos, espacios exteriores y diferencias de mayúsculas', () => {
        expect(searchText('   APLICACIÓN #14 · Área TI ')).toBe('aplicacion #14 · area ti')
        expect(searchText('   ')).toBe('')
    })
})
