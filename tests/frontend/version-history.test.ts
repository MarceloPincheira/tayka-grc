import { expect, it } from 'vitest'
import { versionChanges, versionDate } from '../../resources/js/Pages/Compliance/Documents/libraryContent'

const initial = {
    number: 1, valid_from: '2026-01-01', valid_until: '2026-12-31', organization_wide: false,
    mime: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
}

it('resume solo diferencias verificables respecto de la edición inmediatamente anterior', () => {
    const next = { ...initial, number: 2, mime: 'text/markdown', valid_until: '2027-12-31', organization_wide: true }
    expect(versionChanges(next, initial)).toEqual(['Word → Markdown', 'Cambio de vigencia', 'Acceso para toda la organización'])
    expect(versionChanges({ ...next, number: 3, organization_wide: false }, next)).toEqual(['Acceso para cuentas autorizadas'])
    expect(versionChanges({ ...initial, number: 2 }, initial)).toEqual([])
    expect(versionChanges({ ...next, number: 3 }, initial)).toEqual([])
    expect(versionChanges(next)).toEqual([])
})
it('fecha cada versión con el día registrado y admite datos históricos incompletos', () => {
    expect(versionDate('2026-03-04T00:05:00Z')).toBe('04/03/2026')
    expect(versionDate('2026-03-04 12:31:56+00')).toBe('04/03/2026')
    expect(versionDate(null)).toBe('Sin fecha')
})
