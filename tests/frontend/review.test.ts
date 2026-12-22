import { scopeSignature, type Snapshot } from '../../resources/js/Review/direction'
import { expect, it } from 'vitest'
import { compareLines, evolution } from '../../resources/js/Review/review'

it('distingue el plazo modificado, el párrafo eliminado y la sección añadida', () => {
    const lines = compareLines('# Plazo\nDiez días\nQuitar\n# Final', '# Plazo\nCinco días\n# Final\nNuevo')
    expect(lines).toContainEqual(expect.objectContaining({ section:'Plazo', before:'Diez días', after:'Cinco días' }))
    expect(lines).toContainEqual(expect.objectContaining({ before:'Quitar', after:null }))
    expect(lines).toContainEqual(expect.objectContaining({ section:'Final', before:null, after:'Nuevo' }))
})
it('compara solo valores de igual alcance y metodología', () => {
    expect(evolution(60,80,'5','5')).toBe(20)
    expect(evolution(8,16,'3','5')).toBeNull()
    expect(evolution(null,80,'5','5')).toBeNull()
})


it('compara períodos por sus servicios y sociedades aplicables, sin depender del ID del período',()=>{
    const first={company:9,scope:11,framework:'annex',partial:false,rule:'v1',controls:[{control_id:7,service:'Portal',company_count:5,membership:'grupo-original'}]} as unknown as Snapshot
    const next={...first,scope:22}
    expect(scopeSignature(first)).toBe(scopeSignature(next))
    expect(scopeSignature(first)).not.toBe(scopeSignature({...first,controls:[{...first.controls[0],membership:'otra-composición'}]}))
})
