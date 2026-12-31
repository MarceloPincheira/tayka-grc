type CatalogContext = {
    matrix: boolean
    legal: boolean
    frameworks: boolean
    benchmarks: boolean
    iso: boolean
    manage: boolean
}

export function initialCatalogView(access: CatalogContext) {
    if (access.manage) return access.iso ? 'iso' : 'cobertura'
    if (access.matrix) return 'cobertura'
    if (access.legal) return 'legal'
    if (access.frameworks) return 'marcos'
    return access.benchmarks ? 'benchmarks' : 'cobertura'
}
