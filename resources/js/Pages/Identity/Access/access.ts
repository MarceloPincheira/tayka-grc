import { nameOf, normalize, type Entry, type Period } from '../Organization/organization'

export type Operations = Record<string, {
    label: string, area: string, resource: string, type: string, scopes: string, requires: string[], condition: string,
}>
export type Version = {
    id: number, number: number, name: string, description: string, permissions: string[], scopes: string,
    status: 'published' | 'draft' | 'closed', revision: number, active: number, scheduled: number, pending: number,
}
export type Profile = {
    id: number | null, code: string | null, name: string, description: string, permissions: string[], scopes: string,
    retired: boolean, versions: Version[],
}
export type Grant = Period & {
    status: string, action: string, resource: string, resource_id: number | null, company_id: number | null,
    user_id: number, requested_by?: number, decided_by?: number | null, committee_id: number | null, inventory_type: string | null,
    reason: string, slack_url: string | null, profile_version_id: number | null, permission_code: string | null,
    scope_kind: string | null, scope_type: string | null, supersedes_id: number | null, label: string, permissions: string[],
}
export type Source = Pick<Grant,'permissions'|'company_id'|'scope_type'|'resource_id'|'ends_at'> & {
    source: string, starts_at: string | null, grant_id: number | null,
}
export type Audit = {
    id: number, name: string, company_id: number, starts_on: string, ends_on: string, min_utc: string, max_utc: string,
}
export type RequestContext = { profile?: Profile, previous?: Grant }
export type Preview = { new: string[], repeated: string[], conditional: string[], blocked: string[] }

export const scopeNames: Record<string,string> = { G: 'Todas las empresas', E: 'Empresa', R: 'Registro' }
export function companyScope(companies: Entry[], companyId: number | null) {
    return companyId === null ? scopeNames.G : nameOf(companies, companyId)
}

export function scopesText(scopes: string) {
    return [...scopes].map(s => scopeNames[s]).filter(Boolean).join(' · ') || 'Sin alcance'
}

export function configurable(catalog: Operations, search: string) {
    const terms = normalize(search.trim()).split(/\s+/)
    return Object.keys(catalog).filter(key => {
        const op = catalog[key]
        if (op.type !== 'Configurable') return false
        const fields = normalize([key, op.area, op.resource, op.label].join(' '))
        return terms.every(term => fields.includes(term))
    })
}

export function dependencies(catalog: Operations, selected: string[]) {
    const all = new Set(selected)
    for (const key of all) {
        for (const needed of catalog[key]?.requires ?? []) all.add(needed)
    }
    return [...all].filter(key => !selected.includes(key))
}

export function recordType(code: string) {
    const family = code.split('.')[0]
    if (family === 'direction') return 'audits'
    if (family === 'privacy_cases') return 'privacy'
    return family
}

export function compatibleScopes(catalog: Operations, selected: string[]) {
    if (!selected.length) return ''
    const sharedRoot = new Set(selected.map(recordType)).size === 1
    return [...(sharedRoot ? 'GER' : 'GE')].filter(s => selected.every(k => catalog[k]?.scopes.includes(s))).join('')
}

export function protectedProfile(profile: Profile) {
    return profile.code === 'P01' || profile.code === 'P06'
}
export function assignmentOptions(profiles: Profile[]) {
    return profiles.filter(p => !protectedProfile(p) && !p.retired).flatMap(p => p.versions.filter(v => v.status === 'published'))
}
export function profileName(profile: Profile) {
    return profile.code ? profile.code + ' · ' + profile.name : profile.name
}

export function permissionDiff(previous: string[], next: string[]) {
    return { added: next.filter(k => !previous.includes(k)), removed: previous.filter(k => !next.includes(k)) }
}
export function previewGroups(preview: Preview) {
    return [
        { label: 'Nuevos', permissions: preview.new },
        { label: 'Repetidos', permissions: preview.repeated },
        { label: 'Condicionados', permissions: preview.conditional },
        { label: 'Bloqueados', permissions: preview.blocked },
    ]
}

export function emptyRequest() {
    return {
        user_id: null as number | null, resource: '', action: 'grant', reason: '', slack_url: '',
        scope_kind: '', company_id: null as number | null, resource_id: '', group_confirmed: false,
        profile_version_id: null as number | null, permission_code: '', supersedes_id: null as number | null,
        starts_at: '', ends_at: '', indefinite: false,
    }
}

// Solo se envían los datos aplicables a la selección actual, incluso al volver atrás en el diálogo.
export function assignmentPayload(form: ReturnType<typeof emptyRequest>, root: string) {
    const role = ['oficial', 'comite', 'tecnico'].includes(form.resource)
    const scope = role ? null : form.scope_kind
    const indefinite = !role && form.resource !== 'auditor' && form.indefinite
    return {
        ...form, action: role ? form.action : 'grant',
        profile_version_id: form.resource === 'profile' ? form.profile_version_id : null,
        permission_code: form.resource === 'permission' ? form.permission_code : null,
        supersedes_id: form.resource === 'profile' ? form.supersedes_id : null,
        scope_kind: scope, scope_type: scope === 'R' ? root : null,
        group_confirmed: (role || scope === 'G') && form.group_confirmed,
        company_id: scope === 'E' || scope === 'R' ? form.company_id : null,
        resource_id: scope === 'R' && form.resource_id ? Number(form.resource_id) : null,
        starts_at: role ? null : form.starts_at, ends_at: role || indefinite ? null : form.ends_at,
        indefinite, slack_url: role ? null : form.slack_url,
    }
}
