import type { Layout } from './template'

export type LogoPatch = Partial<Pick<Layout, 'logoAlign' | 'logoPosition' | 'logoWidth' | 'logoPlacement'>>

export function logoAlignment(fraction: number): Layout['logoAlign'] {
    if (fraction < 1 / 3) return 'left'
    if (fraction >= 2 / 3) return 'right'
    return 'center'
}

export function positionLogo(layout: Layout, patch: LogoPatch): LogoPatch {
    const result: LogoPatch = {}
    if (patch.logoPosition !== undefined) result.logoPosition = patch.logoPosition
    if (patch.logoAlign !== undefined) result.logoAlign = patch.logoAlign
    if (patch.logoPlacement !== undefined) result.logoPlacement = patch.logoPlacement
    if (patch.logoWidth !== undefined && Number.isFinite(patch.logoWidth)) {
        result.logoWidth = Math.max(40, Math.min(320, Math.round(patch.logoWidth)))
    }

    const zone = patch.logoPosition ?? layout.logoPosition
    const placement = patch.logoPlacement ?? layout.logoPlacement ?? 'above'
    if (zone !== 'header' && zone !== 'footer') {
        if (patch.logoPosition !== undefined || placement !== 'above') result.logoPlacement = 'above'
    } else if (placement === 'beside' && (patch.logoAlign ?? layout.logoAlign) === 'center') {
        // Centrar saca el logo de la fila. Elegir la fila lo lleva a la izquierda.
        if (patch.logoAlign === 'center') result.logoPlacement = 'above'
        else result.logoAlign = 'left'
    }
    return result
}

export function restoreLogo(original: Layout): LogoPatch {
    const { logoPosition, logoAlign, logoWidth, logoPlacement = 'above' } = original
    return { logoPosition, logoAlign, logoWidth, logoPlacement }
}
