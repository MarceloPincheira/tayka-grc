import { describe, expect, it, test } from 'vitest'
import { controlLink, maturityLink, decimalValue, searchText } from '../../resources/js/Pages/Workspace/types'
import { cellBand, gapSummary, riskGroups } from '../../resources/js/Pages/Workspace/Dashboard/overview'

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

test('la banda de una celda guiada usa el riesgo ajustado más alto y deja las vacías sin clasificar', () => {
    const point = { method: 'process' as const, scale: 5, likelihood: 5, impact: 5, score: 5 }
    expect(cellBand('process', 5, 5, 5, [])).toBeUndefined()
    expect(cellBand('process', 5, 5, 5, [point, { ...point, score: 10 }])?.label).toBe('Crítico')
})

it('agrupa los valores del radar por control sin alterar su numeración', async () => {
    const { groupGapPoints } = await import('../../resources/js/Pages/Workspace/Dashboard/overview')
    const rows = [{ theme: 'A', label: 'A · Norte' }, { theme: 'B', label: 'B · Norte' }, { theme: 'A', label: 'A · Sur' }]
    expect(groupGapPoints(rows)).toEqual([
        { code: 'A', items: [{ index: 1, point: rows[0] }, { index: 3, point: rows[2] }] },
        { code: 'B', items: [{ index: 2, point: rows[1] }] },
    ])
})

it('mantiene separados los controles distintos que comparten código', async () => {
    const { groupGapPoints } = await import('../../resources/js/Pages/Workspace/Dashboard/overview')
    const points = [{ theme: '5.1', controlKey: 1 }, { theme: '5.1', controlKey: 2 }]
    expect(groupGapPoints(points)).toHaveLength(2)
})
