import { describe, expect, it } from 'vitest'
import { sharedPeriod } from '../../resources/js/Pages/Compliance/types'

describe('Período común de una solicitud de evidencias', () => {
    const first = { period_from: '2026-01-01', period_until: '2026-07-01' }
    const second = { period_from: '2026-04-01', period_until: '2026-12-31' }

    it('exige al menos un alcance y acota el período por ambos extremos', () => {
        expect(sharedPeriod([])).toBeUndefined()
        expect(sharedPeriod([second, first])).toEqual({ start: '2026-04-01', end: '2026-07-01', overlaps: true })
    })
    it('admite un único día común y detecta alcances incompatibles', () => {
        expect(sharedPeriod([first, { ...second, period_from: '2026-07-01' }])?.overlaps).toBe(true)
        expect(sharedPeriod([first, { ...second, period_from: '2026-07-02' }])?.overlaps).toBe(false)
    })
})
