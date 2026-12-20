import { describe, expect, it } from 'vitest'
import { isoBlocks, isoEntries, type Edition } from '../../resources/js/Pages/Compliance/types'

const sample:Edition = {
    id:1, control_id:1, edition:'Prueba', iso:true, framework:'annex', code:'A.5.1',
    name:'Política de prueba', section:'5 · Organización de prueba', guidance:null,
}
const entries:Edition[] = [
    { ...sample, id:2, code:'A.5.10' },
    { ...sample, id:3, code:'A.5.2' },
    { ...sample, id:4, iso:false, section:null },
    { ...sample, id:5, code:'4.1', framework:'requirement', section:'4 · Contexto de prueba', name:'Contexto' },
    { ...sample, id:6, code:'A.6.1', section:'6 · Otra familia' },
    sample,
]

describe('Índice de referencias ISO', () => {
    it('ordena por componente numérico y conserva aparte las ediciones manuales', () => {
        expect(isoEntries(entries,'all','','').map(i => i.code)).toEqual(['4.1','A.5.1','A.5.2','A.5.10','A.6.1'])
    })
    it('combina familia, tipo y nombre sin tildes y prioriza códigos completos', () => {
        expect(isoEntries(entries,'annex',sample.section!,' POLITICA ')).toHaveLength(3)
        expect(isoEntries(entries,'all','','a.5.1')).toEqual([sample])
        expect(isoEntries(entries,'annex','','5.1')).toEqual([sample])
        expect(isoEntries(entries,'requirement','','4.1').map(i => i.name)).toEqual(['Contexto'])
        expect(isoEntries(entries,'requirement',sample.section!,'')).toEqual([])
    })
})

describe('Lectura de referencias ISO', () => {
    it('conserva párrafos y marcadores, incluidas las continuaciones de una línea', () => {
        expect(isoBlocks('Prueba.\r\n\r\na) Paso inicial\ny continuación.\nb) Revisión.\n\nNota.')).toEqual([
            { text:'Prueba.' },
            { items:[{ marker:'a)', text:'Paso inicial y continuación.' },{ marker:'b)', text:'Revisión.' }] },
            { text:'Nota.' },
        ])
    })
    it('conserva texto literal, números y viñetas sin confundir un código con un enumerador', () => {
        expect(isoBlocks('5.2 Ejemplo\n1) <b>Texto</b>\n— Alternativa\n• Otra')).toEqual([
            { text:'5.2 Ejemplo' },
            { items:[{ marker:'1)', text:'<b>Texto</b>' },{ marker:'—', text:'Alternativa' },{ marker:'•', text:'Otra' }] },
        ])
    })
})
