import { describe, expect, it } from 'vitest'
import { questionnaireTarget } from '../../resources/js/Pages/Diligence/types'
import { filterBatches } from '../../resources/js/Pages/Exchange/types'
import { recordAnchor } from '../../resources/js/Pages/Risk/models'

describe('Retomar un registro autorizado', () => {
    const answers = [
        { id: 1, editable: true },
        { id: 2, editable: true, answered_at: '2026-01-16' },
        { id: 3, editable: false },
    ]
    it('prioriza la pregunta enlazada aun contestada sin abrir otra en modo de consulta', () => {
        expect(questionnaireTarget('#pregunta-2', answers, [])).toEqual({ tab: 'respuestas', anchor: 'pregunta-2', editor: 2 })
        expect(questionnaireTarget('#pregunta-3', answers, [])).toEqual({ tab: 'respuestas', anchor: 'pregunta-3', editor: undefined })
        expect(questionnaireTarget('', answers, []).editor).toBe(1)
        expect(questionnaireTarget('#pregunta-99', answers, [])).toMatchObject({ anchor: null, editor: undefined })
    })
    it('abre únicamente el paquete entregado por el servidor para el cuestionario', () => {
        expect(questionnaireTarget('#entrega-7', answers, [{ id: 7 }])).toMatchObject({ tab: 'entregas', anchor: 'entrega-7' })
        expect(questionnaireTarget('#entrega-1', answers, []).anchor).toBeNull()
        expect(questionnaireTarget('#entrega-7x', answers, [{ id: 7 }]).anchor).toBeNull()
    })
    it('distingue un hallazgo visible, uno ausente y un enlace general', () => {
        expect(recordAnchor('#hallazgo-7', 'hallazgo', [{ id: 7 }])).toBe('hallazgo-7')
        expect(recordAnchor('#hallazgo-8', 'hallazgo', [{ id: 7 }])).toBeNull()
        expect(recordAnchor('#hallazgo-7.1', 'hallazgo', [{ id: 7 }])).toBeNull()
        expect(recordAnchor('#nuevo-hallazgo', 'hallazgo', [{ id: 7 }])).toBeUndefined()
    })
    it('localiza una carga por número exacto o plantilla con tildes y permite recuperar la lista', () => {
        const batches = [{ id: 12, template_id: 1 }, { id: 123, template_id: 2 }]
        const templates = [{ id: 1, name: 'Acción anual' }, { id: 2, name: 'Control' }]
        expect(filterBatches(batches, templates, ' #12 ')).toEqual([batches[0]])
        expect(filterBatches(batches, templates, '12')).toEqual([batches[0]])
        expect(filterBatches(batches, templates, 'ACCION')).toEqual([batches[0]])
        expect(filterBatches(batches, templates, 'anulada')).toEqual([])
        expect(filterBatches(batches, templates, '')).toEqual(batches)
    })
})
