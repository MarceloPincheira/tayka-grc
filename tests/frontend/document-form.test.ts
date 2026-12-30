import { expect, it } from 'vitest'
import { documentPeriod } from '../../resources/js/Pages/Compliance/Documents/libraryContent'
import { confirmationSummary } from '../../resources/js/Pages/Compliance/Documents/readingAudience'

it('distingue una vigencia abierta de una fecha inicial aún sin completar', () => {
    expect(documentPeriod('2027-04-01', null)).toBe('01/04/2027 · Sin vencimiento')
    expect(documentPeriod('2027-04-01', '')).toBe('01/04/2027 · Sin vencimiento')
    expect(documentPeriod('2027-04-01', '2027-04-30')).toBe('01/04/2027 al 30/04/2027')
    expect(documentPeriod('', '')).toBe('Por definir')
})

it('sin filtros pide confirmación a todas las personas con acceso', () => {
    expect(confirmationSummary({})).toBe('Todas las personas con acceso deben confirmar la lectura.')
})

it('describe la intersección de los filtros y conserva la condición de acceso', () => {
    const summary = confirmationSummary({ company: 'Taller Azul', area: 'Diseño', position: 'Coordinación' })
    expect(summary).toContain('tengan acceso y cumplan todos los filtros seleccionados')
    expect(summary).toContain('Empresa «Taller Azul»')
    expect(summary).toContain('Área «Diseño»')
    expect(summary).toContain('Cargo «Coordinación»')
})

it('al quitar filtros solo menciona los que siguen seleccionados', () => {
    const summary = confirmationSummary({ position: 'Coordinación' })
    expect(summary).toContain('Cargo «Coordinación»')
    expect(summary).not.toMatch(/Empresa|Área/)
})
