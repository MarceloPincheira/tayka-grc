import { describe, expect, it } from 'vitest'
import { filterObligations, selectedCompanies } from '../../resources/js/Pages/Compliance/Legal/legalMatrix'
import type { Legal } from '../../resources/js/Pages/Compliance/types'

const decision = {id:7, code:'A.8', name:'Autenticación', company:'Ejemplo', service:'Portal', country:'CL'}
const duty:Legal = {id:9, decision_id:7, regulation:'Reglamento técnico', article:'Artículo 2', duty:'Revisar la conexión', owner:'Dirección', owner_position_id:3, version_id:null, valid_from:'2026-01-01', valid_until:'2026-12-31',status:'pending'}
describe('matriz legal',()=>{
    it.each(['TECNICO','articulo 2','conexion','direccion','A.8','autenticacion',' portal ',''])('encuentra %s sin ampliar el alcance',query=>{
        expect(filterObligations([duty,{...duty,id:10,decision_id:8}],[decision],query)).toEqual([duty])
    })
    it('omite las obligaciones cuando no hay controles del período o no coincide el texto',()=>{
        expect(filterObligations([duty],[],'')).toEqual([])
        expect(filterObligations([duty],[decision],'diferente')).toEqual([])
    })

    const visible = [
        {...duty, id:1, valid_until:'2026-06-09'},
        {...duty, id:2, valid_until:'2026-06-10'},
        {...duty, id:3, valid_from:'2026-06-10'},
        {...duty, id:4, valid_from:'2026-06-11'},
    ]
    it.each([
        ['all', [1,2,3,4]],
        ['current', [2,3]],
        ['expired', [1]],
        ['future', [4]],
    ] as const)('filtra %s al corte sin perder búsqueda ni alcance', (validity, ids)=>{
        const items = [...visible, {...duty, decision_id:8}, {...duty, duty:'Otro texto'}]
        const result = filterObligations(items, [decision], 'conexion', { date:'2026-06-10', validity })
        expect(result.map(item=>item.id)).toEqual(ids)
    })
    it('recalcula la vigencia con la fecha de consulta sin alterar los registros originales',()=>{
        const result = filterObligations(visible, [decision], '', { date:'2026-06-11', validity:'expired' })
        expect(result.map(item=>item.id)).toEqual([1,2])
        expect(filterObligations(visible, [decision], '')).toEqual(visible)
    })
})

it('encuentra una obligación sin control por empresa, país y norma', () => {
    const item = {...duty, decision_id:null, company_id:3, company:'Taller de ámbar', country:'PE', company_ids:[3,5]}
    for (const term of ['ambar','PE','tecnico']) expect(filterObligations([item],[],term)).toEqual([item])
    expect(filterObligations([item],[],'A.8')).toEqual([])
})
it('inicia con el grupo solo en el alta y conserva la selección editable guardada', () => {
    expect(selectedCompanies([1,2],[1,2,3])).toEqual([1,2])
    expect(selectedCompanies([1,2],[1,2,3],[2,3,4])).toEqual([2,3])
    expect(selectedCompanies([],[1,2])).toEqual([])
    expect(selectedCompanies([1],[1],[])).toEqual([])
})
