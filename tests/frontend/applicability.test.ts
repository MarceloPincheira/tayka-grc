import { describe, expect, it } from 'vitest'
import { pendingCompanies, scopeKey } from '../../resources/js/Pages/Compliance/Controls/applicability'

describe('Aplicabilidad de un control en el servicio declarado', () => {
    const service = { declaration_id: 6, service: 'Portal', period_from: '2026-01-01', period_until: '2026-12-31' }
    const companies = [{id: 4}, {id: 5}]
    const scopes = [
        { ...service, id: 10, company_id: 4 },
        { ...service, id: 11, company_id: 5 },
        { ...service, id: 12, company_id: 4, period_until: '2027-01-01' },
        { ...service, id: 13, company_id: 4, service: 'Consultas' },
        { ...service, id: 14, company_id: 4, declaration_id: 7 },
    ]

    it('agrupa por declaración, servicio y período y conserva los alcances individuales separados', () => {
        expect(new Set(scopes.map(scopeKey)).size).toBe(4)
        expect(scopeKey({ ...scopes[0], declaration_id: null })).not.toEqual(scopeKey({ ...scopes[1], declaration_id: null }))
    })

    it('propone a todo el grupo aunque haya decisiones del control en otros servicios, períodos y versiones', () => {
        expect(pendingCompanies(companies, scopes[0], scopes, [12, 13, 14])).toEqual(companies)
    })

    it('permite completar el resto aunque la matriz oculte decisiones por filtros o fecha', () => {
        expect(pendingCompanies(companies, scopes[0], scopes, [10])).toEqual([{id: 5}])
        expect(pendingCompanies(companies, scopes[0], scopes, [10, 11])).toEqual([])
    })
})
