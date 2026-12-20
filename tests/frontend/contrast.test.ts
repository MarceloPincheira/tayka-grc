import { readFileSync } from 'node:fs'
import { describe, expect, it } from 'vitest'
import { textContrast } from '../../resources/js/Design/contrast'

describe('Contraste de texto WCAG AA', () => {
    it.each([
        ['#ffffff', '#FFFFFF', 1, false, false],
        ['#000000', '#ffffff', 21, true, true],
        ['#ff0000', '#ffffff', 3.99848, false, true],
        ['#00ff00', '#ffffff', 1.37219, false, false],
        ['#0000FF', '#ffffff', 8.59247, true, true],
        ['#168484', '#ffffff', 4.49890, false, true],
        ['#959595', '#ffffff', 2.99535, false, false],
    ])('compara %s y %s en ambos sentidos sin redondear los umbrales', (text, background, ratio, normal, large) => {
        const contrast = textContrast(text, background)
        expect(contrast.ratio).toBeCloseTo(ratio, 4)
        expect(contrast).toMatchObject({ normal, large })
        expect(textContrast(background, text)).toEqual(contrast)
    })

    it.each(['', '#fff', '#ffffff80', '123456', '#ffGGff'])('rechaza el valor inválido «%s»', value => {
        expect(() => textContrast(value, '#ffffff')).toThrow('#RRGGBB')
    })
})

describe('Paleta de Tayka GRC', () => {
    const css = readFileSync(new URL('../../resources/css/app.css', import.meta.url), 'utf8')
    const colors = Object.fromEntries(
        Array.from(css.matchAll(/--color-([\w-]+):\s*(#[0-9a-f]{6})\s*;/gi), ([, name, hex]) => [name, hex]),
    )

    it.each([
        ['ink', 'white'],
        ['ink', 'soft'],
        ['ink', 'mint'],
        ['ink', 'sun'],
        ['ink', 'coral'],
        ['muted', 'white'],
        ['muted', 'soft'],
        ['brand', 'white'],
        ['brand', 'soft'],
        ['white', 'brand-hover'],
        ['white', 'brand-active'],
        ['success', 'success-soft'],
        ['warning', 'warning-soft'],
        ['danger', 'danger-soft'],
        ['info', 'info-soft'],
    ])('permite leer texto normal de %s sobre %s', (text, background) => {
        expect(textContrast(colors[text], colors[background]).normal).toBe(true)
    })
})
