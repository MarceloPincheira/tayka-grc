import { expect, it } from 'vitest'
import { findDestinations } from '../../resources/js/navigation'
import { describeAccess } from '../../resources/js/Pages/Identity/Profile/mcp'

it.each(['MCP', 'ChatGPT', 'Claude', 'conexiones'])('encuentra la gestión de conexiones propias al buscar %s', term => {
    const destinations = findDestinations({ nav: [], roles: [], inventoryTypes: [] }, term)
    expect(destinations.map(item => item.href)).toEqual(['/perfil?tab=conexiones'])
})

it('presenta solo las categorías solicitadas con sus campos de salida', () => {
    expect(describeAccess(['risks', 'documents'])).toEqual([
        { label: 'Riesgos', fields: expect.stringMatching(/residual/i) },
        { label: 'Documentos vigentes', fields: expect.stringMatching(/versión/i) },
    ])
    expect(describeAccess(['controls', 'maturity', 'evidence'])).toEqual([
        { label: 'Controles', fields: expect.stringMatching(/implementación/i) },
        { label: 'Madurez', fields: expect.stringMatching(/objetivo/i) },
        { label: 'Evidencias', fields: expect.stringMatching(/estado/i) },
    ])
})

it('impide aprobar una lista vacía o que incluya una categoría desconocida', () => {
    expect(describeAccess([])).toBeNull()
    expect(describeAccess(['risks', 'internal'])).toBeNull()
    expect(describeAccess(['constructor'])).toBeNull()
})

it.each(['ChatGPT','Codex','Claude'])('encuentra la instalación de %s desde el buscador con acceso local', term => {
    const results = findDestinations({ nav: ['/asistencia-local'], roles: [], inventoryTypes: [] }, term)
    expect(results.map(item => item.href)).toContain('/asistencia-local')
})
