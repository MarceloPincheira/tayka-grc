import { describe, expect, it } from 'vitest'
import { blankTemplate, pageOverrides } from '../../resources/js/Pages/Compliance/Templates/template'
import { logoAlignment, positionLogo, restoreLogo } from '../../resources/js/Pages/Compliance/Templates/logoPlacement'

describe('Posición del logo corporativo', () => {
    it('interpreta el arrastre en tercios de la zona incluso si termina fuera de la página', () => {
        expect([-0.1, 0, 0.32, 1 / 3, 0.5, 2 / 3, 1, 1.1].map(logoAlignment))
            .toEqual(['left', 'left', 'left', 'center', 'center', 'right', 'right', 'right'])
    })

    it('alinea junto al texto solo en un extremo y al centrar vuelve a colocarlo encima', () => {
        const { layout } = blankTemplate()
        layout.logoAlign = 'center'
        const beside = positionLogo(layout, { logoPlacement: 'beside' })
        expect(beside).toEqual({ logoPlacement: 'beside', logoAlign: 'left' })
        const combined = { ...layout, ...beside }
        expect(positionLogo(combined, { logoAlign: 'right' })).toEqual({ logoAlign: 'right' })
        expect(positionLogo(combined, { logoAlign: 'center' })).toEqual({ logoAlign: 'center', logoPlacement: 'above' })
        expect(positionLogo(layout, { logoPlacement: 'below' })).toEqual({ logoPlacement: 'below' })
        expect(layout.logoAlign).toBe('center')
        expect(layout.logoPlacement).toBeUndefined()
    })

    it('mantiene la disposición entre encabezado y pie y la normaliza al cambiar de zona', () => {
        const { layout } = blankTemplate()
        layout.logoPlacement = 'below'
        expect(positionLogo(layout, { logoPosition: 'footer' })).toEqual({ logoPosition: 'footer' })
        for (const logoPosition of ['before', 'after', 'none'] as const) {
            expect(positionLogo(layout, { logoPosition })).toEqual({ logoPosition, logoPlacement: 'above' })
            expect(positionLogo({ ...layout, logoPosition }, { logoPlacement: 'beside' })).toEqual({ logoPlacement: 'above' })
        }
    })

    it('normaliza el ancho a píxeles enteros sin modificar las demás propiedades', () => {
        const { layout } = blankTemplate()
        expect(positionLogo(layout, { logoWidth: 12 })).toEqual({ logoWidth: 40 })
        expect(positionLogo(layout, { logoWidth: 83.8 })).toEqual({ logoWidth: 84 })
        expect(positionLogo(layout, { logoWidth: 450 })).toEqual({ logoWidth: 320 })
        expect(positionLogo(layout, { logoWidth: NaN })).toEqual({})
    })

    it('restaura las cuatro propiedades sin perder el texto independiente de la copia', () => {
        const { layout } = blankTemplate()
        const changes = { header: '', footer: 'Pie de la copia', logoPosition: 'footer', logoWidth: 210, logoAlign: 'right', logoPlacement: 'beside' } as const
        const restored = restoreLogo(layout)
        expect(restored).toStrictEqual({ logoPosition: 'header', logoAlign: 'left', logoWidth: 120, logoPlacement: 'above' })
        expect(pageOverrides(layout, { ...changes, ...restored })).toEqual({ header: '', footer: 'Pie de la copia' })
        expect(restoreLogo({ ...layout, logoPlacement: 'below' }).logoPlacement).toBe('below')
    })
})
