import { expect, it } from 'vitest'
import { indicatorValue } from '../../resources/js/Pages/Workspace/Dashboard/indicatorValue'

it('ajusta al singular las unidades calculadas y conserva las unidades manuales', () => {
    const readings = { metric: 'document_readings', unit: 'lecturas' }
    expect(indicatorValue(readings, '1.0000')).toBe('1 lectura')
    expect(indicatorValue(readings, 0)).toBe('0 lecturas')
    expect(indicatorValue({ metric: 'incidents', unit: 'incidentes' }, 1)).toBe('1 incidente')
    expect(indicatorValue({ metric: null, unit: 'ms' }, '1')).toBe('1 ms')
    expect(indicatorValue({ metric: null, unit: '%' }, '1.25')).toBe('1,25 %')
})
