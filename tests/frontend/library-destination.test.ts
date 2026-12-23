import { expect, it } from 'vitest'
import { libraryDestination, libraryUrl, mayOpenApprovals } from '../../resources/js/Pages/Compliance/Documents/libraryContent'

const visible = [{ id: 7 }, { id: 21 }]
for (const [view, param] of [['lecturas', 'reading_id'], ['documentos', 'version_id']] as const) {
    const resolve = (query: string) => libraryDestination(new URLSearchParams(query), view, visible)
    it('distingue una visita normal y un enlace no disponible en ' + view, () => {
        expect(resolve('')).toBeUndefined()
        expect(resolve(param + '=21')).toEqual(21)
        for (const id of ['11', '', '7e0', '7.0', '07', '7&' + param + '=21']) {
            expect(resolve(param + '=' + id)).toBeNull()
        }
    })
    it('identifica solo la selección abierta en ' + view + ' y conserva el resto al cerrar', () => {
        const base = new URLSearchParams('view=' + view + '&q=texto&version_id=7&reading_id=7')
        expect(libraryUrl(view, 21, base)).toEqual('/evidencias?view=' + view + '&q=texto&' + param + '=21')
        expect(libraryUrl(view, undefined, base)).toEqual('/evidencias?view=' + view + '&q=texto')
        expect(libraryUrl(view, 7)).toEqual('/evidencias?view=' + view + '&' + param + '=7')
        expect(libraryUrl(view)).toEqual('/evidencias?view=' + view)
        expect(base.get('version_id')).toEqual('7')
    })
}

it('ofrece aprobaciones a gestores y a quienes pueden aprobar la versión en revisión', () => {
    const draft = { id: 21, status: 'draft', can_manage: true, can_approve: false, damaged_at: null }
    const reviewer = { ...draft, can_manage: false, can_approve: true }
    expect(mayOpenApprovals(draft)).toBe(true)
    expect(mayOpenApprovals({ ...reviewer, status: 'review' })).toBe(true)
    expect(mayOpenApprovals(reviewer)).toBe(false)
    expect(mayOpenApprovals({ ...draft, damaged_at: '2030-01-01' })).toBe(false)
})

it('retira la apertura de aprobaciones al cambiar o cerrar la versión', () => {
    const query = new URLSearchParams('view=documentos&version_id=21&panel=aprobaciones')
    expect(libraryUrl('documentos', undefined, query)).toBe('/evidencias?view=documentos')
    expect(libraryUrl('documentos', 7, query)).toBe('/evidencias?view=documentos&version_id=7')
})
