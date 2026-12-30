type CompanyRef = { id: number }

export function defaultRegistrar(companies: CompanyRef[], configured: number | null) {
    if (configured !== null) return companies.some(c => c.id === configured) ? configured : null
    return companies.length === 1 ? companies[0].id : null
}

export function matchesGroupDeclaration(companies: CompanyRef[], members?: CompanyRef[]) {
    if (!companies.length || members?.length !== companies.length) return false
    const included = new Set(members.map(c => c.id))
    return companies.every(c => included.has(c.id))
}
