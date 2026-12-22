import { expect, it } from 'vitest'
import { reviewDestination, matchesReview } from '../../resources/js/Pages/Review/reviewDestination'

const versions = [{ id: 3 }, { id: 18 }]
const resolve = (suffix = '') => reviewDestination(new URL('https://tayka.test/revision-documental' + suffix), versions)

it('mantiene el listado cuando se llega sin una versión de revisión', () => {
    expect(resolve()).toBeUndefined()
    expect(resolve('?id=18')).toBeUndefined()
})

it('elige únicamente la versión solicitada y al cerrar conserva los demás parámetros', () => {
    expect(resolve('?version_id=18')).toEqual({ id: 18, closeUrl: '/revision-documental' })
    expect(resolve('?vista=reciente&version_id=3#inicio')).toEqual({ id: 3, closeUrl: '/revision-documental?vista=reciente#inicio' })
})

it('distingue un enlace sin acceso, ambiguo o inválido de una visita normal sin abrir otra versión', () => {
    for (const value of ['4', '', '-3', '3.0', '0x12', '3e0', '3&version_id=18']) {
        expect(resolve('?version_id=' + value)).toEqual({ id: null, closeUrl: '/revision-documental' })
    }
})

it('encuentra una revisión por su código documental o por título sin exigir tildes ni espacios exactos', () => {
    const row = { document_id: 21, title: 'Revisión del comité' }
    expect(matchesReview(row, '  COMITE ')).toBe(true)
    expect(matchesReview(row, 'doc-21')).toBe(true)
    expect(matchesReview(row, 'DOC-9')).toBe(false)
    expect(matchesReview(row, '')).toBe(true)
})
