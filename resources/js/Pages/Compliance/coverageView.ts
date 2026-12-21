export function coverageName(declarations: { name: string }[], companies: { name: string }[]): string {
    return declarations[0]?.name || (companies.length === 1 ? companies[0].name : 'Grupo')
}

export function coverageLabel(coverage: number | null, verified: boolean): string {
    if (coverage === null) return 'No aplica'
    if (coverage < 100) return 'En proceso'
    return verified ? 'Verificado' : 'Verificación pendiente'
}
