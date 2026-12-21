import { fields, insertToken, type Layout } from './template'
import type { LogoPatch } from './logoPlacement'

export type SectionZone = 'header' | 'footer'
export type SectionStyle = {
    align: 'left' | 'center' | 'right'
    fontFamily: Layout['fontFamily']
    fontSize: number
    color: string
    bold: boolean
    italic: boolean
}
export type PageSections = Partial<Pick<Layout, 'header' | 'footer' | 'headerStyle' | 'footerStyle'>> & LogoPatch
export const sectionFields = { ...fields, 'pagina.actual': 'Página actual', 'pagina.total': 'Total de páginas' }
export const maxSectionLength = 180

export function sectionStyle(zone: SectionZone, layout: Layout): SectionStyle {
    const stored = layout[`${zone}Style`]
    return stored ?? {
        align: 'left', fontFamily: layout.fontFamily, fontSize: 9, color: '#102f3c',
        bold: zone === 'header', italic: false,
    }
}

export function formatSection(zone: SectionZone, layout: Layout, patch: Partial<SectionStyle>): PageSections {
    const style = { ...sectionStyle(zone, layout), ...patch }
    return zone === 'header' ? { headerStyle: style } : { footerStyle: style }
}

export function restoreSection(zone: SectionZone, original: Layout): PageSections {
    const style = original[`${zone}Style`]
    const copy = style ? { ...style } : undefined
    return zone === 'header' ? { header: original.header, headerStyle: copy } : { footer: original.footer, footerStyle: copy }
}

export function insertSectionField(source: string, start: number, end: number, key: string) {
    if (!Object.hasOwn(sectionFields, key)) return null
    const text = insertToken(source, start, end, key)
    if (text.length > maxSectionLength) return null
    return { text, cursor: start + key.length + 4 }
}
