import { expect, it } from 'vitest'
import { progressPercent } from '../../resources/js/Design/progress'

it('mantiene las fracciones de avance y reserva el 100 % para un trabajo completo', () => {
    expect(progressPercent(199 * 100 / 200)).toEqual({ value: 99.5, label: '99,5 %' })
    expect(progressPercent(100 / 3)).toEqual({ value: 33.33, label: '33,33 %' })
    expect(progressPercent(99.999).value).toBeLessThan(100)
    expect(progressPercent(100)).toEqual({ value: 100, label: '100 %' })
    expect(progressPercent(-1)).toEqual({ value: 0, label: '0 %' })
})
