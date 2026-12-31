type CompanyRef = { id: number }

export function groupSettings(data: {
    enabled: boolean, name: string, revision: number, shared_sgsi: boolean, registration_company_id: number | null
}) {
    if (!data.enabled) return { enabled: false, revision: data.revision }
    return { ...data, registration_company_id: data.shared_sgsi ? data.registration_company_id : null }
}

export function defaultRegistrar(companies: CompanyRef[], configured: number | null) {
    if (configured !== null) return companies.some(c => c.id === configured) ? configured : null
    return companies.length === 1 ? companies[0].id : null
}

export function matchesGroupDeclaration(companies: CompanyRef[], members?: CompanyRef[]) {
    if (!companies.length || members?.length !== companies.length) return false
    const included = new Set(members.map(c => c.id))
    return companies.every(c => included.has(c.id))
}
