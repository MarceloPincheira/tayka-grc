import { filterCatalog, type CatalogEntry, type PositionFunction } from './organization'

export function functionChoices(functions: CatalogEntry[], links: PositionFunction[], position: number | null) {
    const selected = new Set(links.filter(link => link.position_id === position).map(link => link.function_id))
    return { defined: functions.filter(item => selected.has(item.id)), others: functions.filter(item => !selected.has(item.id)) }
}

export function positionProfiles(positions: CatalogEntry[], functions: CatalogEntry[], links: PositionFunction[], assignments: PositionFunction[]) {
    const index = new Map(functions.map(item => [item.id, item]))
    const profiles = positions.map(position => ({ position, defined: [] as CatalogEntry[], assigned: [] as CatalogEntry[] }))
    const byId = new Map(profiles.map(profile => [profile.position.id, profile]))
    const seen = new Set<string>()
    function add(source: PositionFunction[], key: 'defined' | 'assigned') {
        for (const { position_id, function_id } of source) {
            const activity = index.get(function_id)
            const profile = byId.get(position_id)
            const pair = position_id+'-'+function_id
            if (!activity || !profile || seen.has(pair)) continue
            seen.add(pair)
            profile[key].push(activity)
        }
    }
    add(links, 'defined')
    add(assignments, 'assigned')
    return profiles
}

export function searchPositions(profiles: ReturnType<typeof positionProfiles>, query: string) {
    return query.trim() ? profiles.filter(({position, defined, assigned}) =>
        filterCatalog([position, ...defined, ...assigned], query).length > 0) : profiles
}
