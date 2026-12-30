import { searchText } from '../types'

export type PersonAsset = { person_id: number, name: string, company_id: number, positions: string[] }

export function filterPeople(people: PersonAsset[], company: string, search: string, companies: ReadonlyMap<number, string>) {
    const term = searchText(search)
    return people.filter(person => (!company || person.company_id === Number(company))
        && (!term || searchText([person.name, 'Persona', companies.get(person.company_id), ...person.positions].join(' ')).includes(term)))
}
