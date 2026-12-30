import { riskBaseBand } from '../../resources/js/Design/guidedRisk'
import { describe, expect, it, test } from 'vitest'
import { controlLink, maturityLink, decimalValue, searchText } from '../../resources/js/Pages/Workspace/types'
import { gapSummary, riskGroups, scopeAtDate } from '../../resources/js/Pages/Workspace/Dashboard/overview'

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
    it('conserva el alcance hasta su último día y lo descarta fuera de las fechas autorizadas', () => {
        const scope = { from: '2026-04-03', until: '2026-04-30' }
        expect(scopeAtDate(scope, '2026-04-02')).toBe(false)
        expect(scopeAtDate(scope, '2026-04-03')).toBe(true)
        expect(scopeAtDate(scope, '2026-04-30')).toBe(true)
        expect(scopeAtDate(scope, '2026-05-01')).toBe(false)
    })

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

test('separa métodos, escalas, ubicaciones y riesgos pendientes', () => {
    const simple = { method: 'simple' as const, scale: 5, likelihood: 2, impact: 3, score: 6 }
    const groups = riskGroups([
        simple, simple, { ...simple, likelihood: 3, impact: 2 },
        { ...simple, method: 'process', score: 3 },
        { ...simple, method: 'asset', scale: 4, score: 24 },
        { ...simple, scale: 100, likelihood: 31, impact: 99, score: 3069 },
        { ...simple, score: null, likelihood: null, impact: null, scale: null },
    ])
    expect(groups).toHaveLength(4)
    expect(groups[0].count).toBe(3)
    expect(groups[0].cells.get('2-3')).toHaveLength(2)
    expect(groups.find(group => group.scale === 100)?.rows).toContain(31)
    expect(groups.find(group => group.scale === 100)?.columns).toContain(99)
    expect(groups.reduce((sum, group) => sum + group.count, 0)).toBe(6)
})

test('el resumen GAP incluye el cero y separa los pendientes de los controles no aplicables', () => {
    const cell = { company: 'Empresa de prueba', service: 'Servicio', applicable: true, current: 0, projected: null, target: 2 }
    const result = gapSummary([{ code: 'A', name: 'Prueba', cells: [
        cell, { ...cell, current: 4, projected: 5, target: 5 },
        { ...cell, current: null, target: null }, { ...cell, applicable: false },
    ] }])
    expect(result.applicable).toBe(3)
    expect(result.points).toHaveLength(2)
    expect(result.total).toMatchObject({ current: 2, projected: 5, target: 3.5, gap: 1.5, projections: 1 })
})

test('conserva los filtros compatibles al abrir madurez y separa el umbral del panel', () => {
    expect(maturityLink({ country: 'Perú', company: 8, scope: 10, until: '2026-01-01', critical: 20 }))
        .toBe('/controles?tab=madurez&country=Per%C3%BA&company_id=8&scope_id=10&date=2026-01-01')
})

test('la banda de la cuadrícula depende del producto de los ejes y la metodología', () => {
    expect(riskBaseBand('asset', 4, 1, 4)?.label).toBe('Bajo')
    expect(riskBaseBand('asset', 4, 2, 3)?.label).toBe('Medio')
    expect(riskBaseBand('asset', 4, 3, 3)?.label).toBe('Alto')
    expect(riskBaseBand('asset', 4, 4, 4)?.label).toBe('Crítico')
    expect(riskBaseBand('process', 5, 1, 2)?.label).toBe('Bajo')
    expect(riskBaseBand('process', 5, 1, 3)?.label).toBe('Moderado')
    expect(riskBaseBand('process', 5, 3, 3)?.label).toBe('Alto')
    expect(riskBaseBand('process', 5, 2, 5)?.label).toBe('Crítico')
    expect(riskBaseBand('process', 5, 5, 3)?.label).toBe('Extremo')
    expect(riskBaseBand('simple', 5, 4, 4)?.label).toBe('Alto')
    expect(riskBaseBand('simple', 6, 4, 4)).toBeUndefined()
})
