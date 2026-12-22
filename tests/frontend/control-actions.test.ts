import { describe, expect, it } from 'vitest'
import { controlActions } from '../../resources/js/Pages/Compliance/Controls/assessment'

describe('Acciones de la ficha de control', () => {
    const today = '2026-10-01'
    const context = { manage: true, today, filters: {} }
    const cell = {
        applicable: true, owner_position_id: 12, period_until: today,
        editable: true, requestable: true, implemented: false, verified: false, documents: [], open_requests: [],
    }

    it('prioriza completar el cargo de la decisión actual únicamente con permiso de gestión', () => {
        const pending = { ...cell, owner_position_id: null }
        expect(controlActions(pending, context).primary).toBe('assign')
        expect(controlActions(pending, { ...context, manage: false }).primary).toBe('request')
        expect(controlActions(pending, { ...context, filters: { date: '2026-09-01' } }).primary).toBe('request')
    })

    it('pide respaldo si falta o si el implementado sigue pendiente de verificación', () => {
        expect(controlActions(cell, context).primary).toBe('request')
        const supported = { ...cell, documents: [{ available_today: true }] }
        expect(controlActions(supported, context).primary).toBe('assess')
        expect(controlActions({ ...supported, implemented: true }, context).primary).toBe('request')
        expect(controlActions({ ...supported, implemented: true, verified: true }, context).primary).toBe('assess')
        expect(controlActions({ ...supported, documents: [{ available_today: false }] }, context).primary).toBe('request')
    })

    it('ofrece una solicitud adicional solo como alternativa tras mostrar las ya abiertas', () => {
        const withRequests = { ...cell, open_requests: [{ id: 4 }, { id: 8 }] }
        expect(controlActions(withRequests, context)).toMatchObject({ primary: 'assess', request: true })
        expect(controlActions({ ...withRequests, editable: false }, context)).toMatchObject({ primary: null, request: true })
        expect(controlActions({ ...withRequests, requestable: false }, context).request).toBe(false)
    })

    it('conserva las alternativas permitidas y respeta los permisos por operación', () => {
        expect(controlActions(cell, context)).toMatchObject({ assess: true, request: true, reuse: true })
        expect(controlActions({ ...cell, requestable: false }, context).primary).toBe('assess')
        expect(controlActions({ ...cell, editable: false }, context).primary).toBe('request')
        const reader = { ...cell, editable: false, requestable: false, owner_position_id: null }
        expect(controlActions(reader, { ...context, manage: false })).toMatchObject({
            primary: null, assess: false, request: false, reuse: false,
        })
    })

    it('no ofrece evaluación ni respaldo de decisiones excluidas o vencidas', () => {
        const closed = { ...cell, owner_position_id: null, period_until: '2026-09-30' }
        for (const decision of [closed, { ...cell, applicable: false }]) {
            expect(controlActions(decision, context)).toMatchObject({
                primary: null, assess: false, request: false, reuse: false,
            })
        }
    })
})
