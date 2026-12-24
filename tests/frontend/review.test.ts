import { actionProgressNote, scopeSignature, thresholdStatus, type Snapshot } from '../../resources/js/Review/direction'
import { expect, it } from 'vitest'
import { evolution } from '../../resources/js/Review/review'

it('distingue el avance de la consulta del que se conserva en un corte guardado', () => {
    expect(actionProgressNote({})).toContain('momento de la consulta')
    expect(actionProgressNote({})).toContain('corte guardado ese día')
    expect(actionProgressNote({ id: 9 })).toContain('al guardar el corte')
})

it('no presenta un indicador sin medición como dentro del umbral y distingue el cero', () => {
    expect(thresholdStatus({ value: null, alert: false })).toBe('Sin medición')
    expect(thresholdStatus({ value: 0, alert: false })).toBe('Dentro del umbral')
    expect(thresholdStatus({ value: 0, alert: true })).toBe('Alerta')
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
