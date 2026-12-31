import { matches, type Cell, type Legal } from '../types'

type Reference = Pick<Cell, 'id' | 'code' | 'name' | 'country' | 'company' | 'service'>
export const validityLabels = { all:'Todas', current:'Vigentes', expired:'Vencidas', future:'Futuras' }
export type LegalValidity = keyof typeof validityLabels

export function filterObligations(obligations: Legal[], cells: Reference[], query: string, filter?: { date:string; validity:LegalValidity }) {
    const references = new Map(cells.map(c => [c.id, [c.code, c.name, c.country, c.company, c.service].join(' ')]))
    return obligations.filter(item => {
        const reference = item.decision_id === null
            ? [item.company,item.country].join(' ')
            : references.get(item.decision_id)
        if (reference === undefined) return false
        if (filter && filter.validity !== 'all') {
            const validity = item.valid_from > filter.date ? 'future' : item.valid_until < filter.date ? 'expired' : 'current'
            if (filter.validity !== validity) return false
        }
        return matches(
            [item.regulation, item.article, item.duty, item.owner, reference].join(' '), query,
        )
    })
}

export function selectedCompanies(defaults:number[], editable:number[], saved?:number[]) {
    return (saved ?? defaults).filter(id => editable.includes(id))
}
