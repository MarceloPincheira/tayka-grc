import { describe, expect, it } from 'vitest'
import { blankTemplate } from '../../resources/js/Pages/Compliance/Templates/template'
import {
    formatSection, insertSectionField, restoreSection, sectionStyle,
} from '../../resources/js/Pages/Compliance/Templates/pageSections'

describe('Edición en la hoja de encabezado y pie', () => {
    it('parte del formato histórico sin añadir propiedades a la plantilla anterior', () => {
        const { layout } = blankTemplate()
        layout.fontFamily = 'Courier New'
        expect(sectionStyle('header', layout)).toEqual({
            fontFamily: 'Courier New', align: 'left', fontSize: 9, color: '#102f3c', bold: true, italic: false,
        })
        expect(sectionStyle('footer', layout).bold).toBe(false)
        expect(layout).not.toHaveProperty('headerStyle')
        expect(layout).not.toHaveProperty('footerStyle')
    })

    it('aplica un formato completo solo a la zona elegida y mantiene el estilo previo', () => {
        const { layout } = blankTemplate()
        const previous = formatSection('header', layout, { color: '#255370', italic: true })
        const patch = formatSection('header', { ...layout, ...previous }, { align: 'right', fontSize: 12 })
        expect(patch).toEqual({ headerStyle: {
            fontFamily: 'Arial', align: 'right', fontSize: 12, color: '#255370', bold: true, italic: true,
        } })
        expect(previous.headerStyle?.align).toBe('left')
        expect(formatSection('footer', layout, { bold: true })).toEqual({
            footerStyle: { ...sectionStyle('footer', layout), bold: true },
        })
    })

    it('restaura texto y estilo propios aun cuando falte el estilo original o el texto esté vacío', () => {
        const { layout } = blankTemplate()
        layout.footer = ''
        expect(restoreSection('footer', layout)).toStrictEqual({ footer: '', footerStyle: undefined })
        const original = { ...layout, ...formatSection('header', layout, { align: 'center' }) }
        const patch = restoreSection('header', original)
        expect(patch).toEqual({ header: layout.header, headerStyle: original.headerStyle })
        expect(patch.headerStyle).not.toBe(original.headerStyle)
    })

    it('inserta en la selección, mantiene el cursor y rechaza campos desconocidos o que sobrepasen el límite', () => {
        expect(insertSectionField('Hoja X de 3', 5, 6, 'pagina.actual')).toEqual({
            text: 'Hoja {{pagina.actual}} de 3', cursor: 'Hoja {{pagina.actual}}'.length,
        })
        expect(insertSectionField('', 0, 0, 'grupo.nombre')?.text).toBe('{{grupo.nombre}}')
        expect(insertSectionField('', 0, 0, 'pagina.total')?.text).toBe('{{pagina.total}}')
        expect(insertSectionField('X'.repeat(180), 1, 1, 'documento.codigo')).toBeNull()
        expect(insertSectionField('X'.repeat(180), 0, 20, 'documento.codigo')).not.toBeNull()
        expect(insertSectionField('', 0, 0, 'privado.valor')).toBeNull()
    })
})
