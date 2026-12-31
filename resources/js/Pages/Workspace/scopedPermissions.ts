/** Cada facultad añade únicamente sus propias empresas a las de gestión histórica. */
export function allowedCompanies(legacy: number[], rights: Record<string, number[]> | undefined, operation: string) {
    return [...new Set([...legacy, ...(rights?.[operation] ?? [])])]
}
