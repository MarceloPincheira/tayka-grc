import { describe, expect, it } from 'vitest'
import { normalizeSearch, scoped, sourceLink } from '../../resources/js/Pages/Risk/models'

describe('Seguimiento de riesgos y compromisos', () => {
    it('encuentra etiquetas con acentos y espacios en la búsqueda', () => {
        expect(normalizeSearch('  REVISIÓN de Áreas ')).toBe('revision de areas')
    })

    it('vuelve a la respuesta exacta y al hallazgo de origen', () => {
        expect(sourceLink({ origin_type: 'answer', origin_id: 5, questionnaire_id: 42, name: 'Accesos' })).toBe('/terceros?id=42#pregunta-5')
        expect(sourceLink({ origin_type: 'finding', origin_id: 5, audit_id: 27, name: 'Accesos' })).toBe('/auditorias?id=27#hallazgo-5')
    })

    it('conserva los orígenes corporativos y restringe los de empresa', () => {
        const options = [{ id: 1, name: 'General' }, { id: 2, name: 'Chile', company_id: 5 }, { id: 3, name: 'México', company_id: 6 }]
        expect(scoped(options, 6).map(o => o.id)).toEqual([1, 3])
    })
})
