import { searchText } from '../types'

export type PersonAsset = { person_id: number, name: string, company_id: number, positions: string[] }

export function filterPeople(people: PersonAsset[], company: string, search: string) {
    const term = searchText(search)
    return people.filter(person => (!company || person.company_id === Number(company))
        && (!term || searchText(person.name).includes(term) || person.positions.some(position => searchText(position).includes(term))))
}
