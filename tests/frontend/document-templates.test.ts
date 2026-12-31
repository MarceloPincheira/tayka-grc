import { expect, it } from 'vitest'
import { blankTemplate, copyTemplate, draftPayload, fields, insertToken, pageOverrides, sampleFields, sheetText, withLayout } from '../../resources/js/Pages/Compliance/Templates/template'

it('muestra la organización sin inventar un grupo y conserva el marcador de las plantillas existentes', () => {
    const header = blankTemplate().layout.header
    expect(fields['grupo.nombre']).toBe('Organización')
    expect(sheetText(header, sampleFields('Manual', null))).toBe('Organización · DOC-001')
    expect(sheetText(header, sampleFields('Manual', 'Grupo de prueba'))).toBe('Grupo de prueba · DOC-001')
})

it('pagina la plantilla nueva sin atribuirle una clasificación fija', () => {
    expect(blankTemplate().layout.footer).toBe('Página {{pagina.actual}} de {{pagina.total}}')
})

it('duplica sin arrastrar identidad y separa las revisiones de una misma plantilla', () => {
    const template = { ...blankTemplate(), name: 'Informe', id: 8, revision_id: 11, revision: 3, author: null, created_at: null }
    const copy = copyTemplate(template)
    copy.layout.margins.left = 32
    expect(template.layout.margins.left).not.toBe(32)
    expect(draftPayload(copy)).not.toHaveProperty('id')
    expect(draftPayload(template)).toEqual({ id: 8, base_revision_id: 11, name: 'Informe',
        body: template.body, layout: template.layout, kind: template.kind })
})

it('inserta variables en la selección y muestra datos de ejemplo sin interpretar HTML', () => {
    expect(insertToken('Inicio FIN final', 7, 10, 'grupo.nombre')).toBe('Inicio {{grupo.nombre}} final')
    expect(sheetText('{{grupo.nombre}} · {{documento.version}} · {{pagina.actual}}', {
        'grupo.nombre':'<Grupo>', 'documento.version':'3', 'pagina.actual':'2',
    })).toBe('<Grupo> · 3 · 2')
    expect(sheetText('{{desconocido}}', {})).toBe('{{desconocido}}')
})

it('conserva la revisión usada en el documento aunque haya cambiado el catálogo', () => {
    const first = { ...blankTemplate(), id: 1, revision_id: 1, revision: 1, author: null, created_at: null }
    const second = { ...first, revision_id: 2, revision: 2 }
    expect(withLayout([second], first).map(t => t.revision_id)).toEqual([1,2])
    expect(withLayout([first], first)).toEqual([first])
})

it('guarda solo las franjas distintas y permite borrar el texto y restaurar el estilo', () => {
    const base = blankTemplate().layout
    const style = { fontFamily:'Arial', fontSize:10, align:'right', bold:false, italic:true, color:'#123456' } as const
    base.footerStyle = style
    expect(pageOverrides(base, { header:'', footer:base.footer, footerStyle:{...style} })).toEqual({header:''})
    expect(pageOverrides(base, { header:base.header, headerStyle:undefined })).toEqual({})
    expect(pageOverrides(base, { headerStyle:style, footer:'Local' })).toEqual({headerStyle:style, footer:'Local'})
})

it('conserva solo las diferencias de logo y admite modelos históricos sin posición relativa', () => {
    const base = blankTemplate().layout
    expect(pageOverrides(base, { logoPlacement: 'above', logoAlign: base.logoAlign, logoWidth: base.logoWidth })).toEqual({})
    expect(pageOverrides(base, { header: '', logoPosition: 'footer', logoAlign: 'right', logoWidth: 180, logoPlacement: 'beside' }))
        .toEqual({ header: '', logoPosition: 'footer', logoAlign: 'right', logoWidth: 180, logoPlacement: 'beside' })
    base.logoPlacement = 'beside'
    expect(pageOverrides(base, { footer: 'Texto de la copia' })).toEqual({ footer: 'Texto de la copia' })
    expect(pageOverrides(base, { logoPlacement: 'above', logoAlign: 'center' }))
        .toEqual({ logoPlacement: 'above', logoAlign: 'center' })
})
