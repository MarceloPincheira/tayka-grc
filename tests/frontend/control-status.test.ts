import { describe, expect, it } from 'vitest'
import { controlDestination, controlStatus, visibleSummary, linkedDocuments } from '../../resources/js/Pages/Compliance/Controls/coverageView'

const first = { id: 17, applicable: true, owner_position_id: 4, owner: 'Responsable', review_on: '2026-06-30', evidence_summary: { required: 3, approved: 2 } }
const second = { ...first, id: 23, owner_position_id: 7, owner: 'Analista', review_on: '2026-05-17', evidence_summary: { required: 2, approved: 1 } }
const excluded = { ...first, applicable: false, id: 31, review_on: '2026-01-01' }

describe('estado de controles', () => {
    it('distingue empresas implementadas de evidencia verificada, incluso con todas las solicitudes aprobadas', () => {
        expect(controlStatus({ coverage: 100, verified: false })).toBe('pending')
        expect(controlStatus({ coverage: 100, verified: true })).toBe('verified')
        expect(controlStatus({ coverage: 50, verified: false })).toBe('progress')
        expect(controlStatus({ coverage: null, verified: false })).toBe('excluded')
    })
    it('suma solo solicitudes de alcances incluidos y destaca la primera revisión', () => {
        expect(visibleSummary([first, second, excluded])).toEqual({
            approved: 3, required: 5, owner: 'Varios responsables', review: '2026-05-17',
        })
        expect(visibleSummary([first, excluded])).toMatchObject({ owner: 'Responsable', required: 3 })
        expect(visibleSummary([excluded])).toMatchObject({ required: 0, approved: 0, review: null })
    })
    it('explicita responsables sin asignar y evita porcentajes vacíos', () => {
        const item = { ...first, owner: null, evidence_summary: { required: 0, approved: 0 } }
        expect(visibleSummary([item])).toMatchObject({ owner: 'Sin asignar', required: 0, approved: 0 })
        expect(visibleSummary([{ ...item, owner: 'Cargo pendiente', owner_position_id: null }]).owner).toBe('Sin asignar')
        expect(visibleSummary([first, item]).owner).toBe('Varios responsables')
    })
    it('solo abre una decisión visible y sin identificadores ambiguos', () => {
        const resolve = (query: string) => controlDestination(new URLSearchParams(query), [{ cells: [first, second] }])
        expect(resolve('tab=cobertura&decision_id=23')).toBe(23)
        for (const query of ['decision_id=8', 'decision_id=17&decision_id=23', 'decision_id=17.0', 'decision_id=17x', 'decision_id=', '']) {
            expect(resolve(query)).toBeUndefined()
        }
    })
    it('agrupa versiones de biblioteca por identificador y conserva la evaluación más reciente', () => {
        const assessment = { document_version_id: 13, document_previewable: true, created_at: '2026-05-01' }
        expect(linkedDocuments([assessment, { ...assessment, document_version_id: null }, { ...assessment, created_at: '2025-05-01' }]))
            .toEqual([assessment])
    })
})
