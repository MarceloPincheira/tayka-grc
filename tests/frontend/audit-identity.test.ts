import { describe, expect, it } from 'vitest'
import { catalogFromQuery, filterCatalog, grantStatus, instant, period } from '../../resources/js/Pages/Identity/Organization/organization'

const start = '2026-11-10 12:00:00+00'
const end = '2026-11-10 14:00:00+00'
const grant = {
    id: 1, action: 'view', resource: 'inventory', resource_id: 11, company_id: 3, inventory_type: 'assets',
    starts_at: start, ends_at: end, status: 'granted',
}

describe('Vigencia de asignaciones y accesos', () => {
    it('convierte la zona horaria y usa un intervalo que excluye el instante final', () => {
        expect(instant('2026-11-10 09:00:00-03')).toBe(instant(start))
        expect(grantStatus(grant, instant(start) - 1)).toBe('scheduled')
        expect(grantStatus(grant, instant(start))).toBe('granted')
        expect(grantStatus(grant, instant(end))).toBe('expired')
        expect(period({ ...grant, ends_at: start })).toBe('Cancelada')
    })
    it('distingue la aprobación pendiente de verificación, la ambigüedad y la retirada del rol', () => {
        expect(grantStatus({ ...grant, status: 'verification' }, instant(start))).toBe('verification')
        expect(grantStatus({ ...grant, inventory_type: null }, instant(start))).toBe('ambiguous')
        expect(grantStatus({ ...grant, company_id: null }, instant(start))).toBe('ambiguous')
        expect(grantStatus({ ...grant, resource: 'tecnico', action: 'remove', ends_at: null })).toBe('removed')
    })
})

describe('Catálogos del grupo', () => {
    it('busca por nombre y por descripción ignorando acentos, espacios exteriores y mayúsculas', () => {
        const entries = [
            { id: 1, name: 'Auditoría', description: null, revision: 1 },
            { id: 2, name: 'Dirección', description: 'Revisión mensual', revision: 2 },
        ]
        expect(filterCatalog(entries, ' AUDITORIA ')).toEqual([entries[0]])
        expect(filterCatalog(entries, 'revision')).toEqual([entries[1]])
        expect(filterCatalog(entries, '  ')).toEqual(entries)
        expect(filterCatalog(entries, 'null')).toEqual([])
    })

    it('solo abre catálogos conocidos', () => {
        expect(catalogFromQuery('positions')).toBe('positions')
        expect(catalogFromQuery('functions')).toBe('functions')
        expect(catalogFromQuery('users')).toBe('areas')
        expect(catalogFromQuery(null)).toBe('areas')
    })
})
