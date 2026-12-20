import { describe, expect, it } from 'vitest'
import { committeeSection } from '../../resources/js/Pages/Risk/committee'
import { normalizeSearch, recordState, scoped, sourceLink } from '../../resources/js/Pages/Risk/models'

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

describe('Estados de las listas y enlaces del comité', () => {
    const today = '2026-12-10'
    const entry = { starts_on: '2026-12-01', ends_on: today, due_on: today, progress: 50, status: 'en_proceso', pending: false }

    it('mantiene vigente el último día del plazo y distingue el cierre de la acción', () => {
        expect(recordState('actions', entry, today)).toBe('En plazo')
        expect(recordState('actions', entry, '2026-12-11')).toBe('Vencida')
        expect(recordState('actions', { ...entry, progress: 100 }, '2026-12-11')).toBe('Completada')
        expect(recordState('audits', entry, today)).toBe('En curso')
        expect(recordState('audits', entry, '2026-12-11')).toBe('Finalizada')
        expect(recordState('audits', entry, '2026-11-30')).toBe('Programada')
        expect(recordState('incidents', entry, today)).toBe('En proceso')
    })

    it('permite aislar los riesgos pendientes sin cambiar el último residual', () => {
        const residual = { id: 42, score: 15, scale: 5, likelihood: 3, impact: 5, assessed_on: today, support: {} }
        expect(recordState('risks', entry, today)).toBe('Sin evaluar')
        expect(recordState('risks', { ...entry, residual, pending: true }, today)).toBe('Verificación pendiente')
        expect(recordState('risks', { ...entry, residual }, today)).toBe('Evaluado')
    })

    it('abre cada enlace en la sección correspondiente al estado actual del asunto', () => {
        const topics = [{ id: 7 }, { id: 9, resolved_at: today }]
        expect(committeeSection('#asunto-7', topics)).toBe('agenda')
        expect(committeeSection('#asunto-9', topics)).toBe('decisiones')
        expect(committeeSection('#informes', topics)).toBe('suplencias')
        expect(committeeSection('#sesiones', topics)).toBe('sesiones')
    })
})
