type ReadingFilters = { company?: string; area?: string; position?: string }

export function confirmationSummary({ company, area, position }: ReadingFilters) {
    const filters = [
        company && `Empresa «${company}»`,
        area && `Área «${area}»`,
        position && `Cargo «${position}»`,
    ].filter(Boolean)
    if (!filters.length) return 'Todas las personas con acceso deben confirmar la lectura.'
    return 'Solo deben confirmar quienes tengan acceso y cumplan todos los filtros seleccionados. ' + filters.join(' · ')
}
