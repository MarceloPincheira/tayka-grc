import { describe, expect, it } from 'vitest'
import { committeeRule, committeeSection, minuteTask } from '../../resources/js/Pages/Risk/Committee/committee'
import { canRenameRecord, nextDeadline, normalizeSearch, recordState, recordTask, scoped, sourceLink, verificationLinks } from '../../resources/js/Pages/Risk/models'

describe('Seguimiento de riesgos y compromisos', () => {
    it('aplica la misma regla de privilegios al recertificar accesos del OSI', () => {
        expect(committeeRule('access_review')).toBe('privilege')
        expect(committeeRule('privilege')).toBe('privilege')
        expect(committeeRule('action')).toBe('action')
    })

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

    it('ofrece corregir el título solo a gestores con un expediente editable', () => {
        const current = { ...entry, manage: true }
        for (const resource of ['risks', 'actions', 'incidents', 'audits'] as const) {
            expect(canRenameRecord(resource, current, today)).toBe(true)
            expect(canRenameRecord(resource, { ...current, manage: false }, today)).toBe(false)
        }
        expect(canRenameRecord('actions', { ...current, progress: 100 }, today)).toBe(false)
        expect(canRenameRecord('incidents', { ...current, status: 'cerrado' }, today)).toBe(false)
        expect(canRenameRecord('audits', { ...current, certification: true }, today)).toBe(false)
        expect(canRenameRecord('audits', current, '2026-12-11')).toBe(false)
        expect(canRenameRecord('actions', { ...current, can: { update: false, progress: true } }, today)).toBe(false)
        expect(canRenameRecord('audits', { ...current, can: { update: false, close: false } }, today)).toBe(false)
    })

    it('mantiene vigente el último día del plazo y distingue el cierre de la acción', () => {
        expect(recordState('actions', entry, today)).toBe('En plazo')
        expect(recordState('actions', entry, '2026-12-11')).toBe('Vencida')
        expect(recordState('actions', { ...entry, progress: 100 }, '2026-12-11')).toBe('Completada')
        expect(recordState('audits', entry, today)).toBe('En curso')
        expect(recordState('audits', { ...entry, closed_at: '2026-12-08 12:00:00' }, today)).toBe('Finalizada')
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

    it('lleva al alcance sin respaldo o al corte evaluado si el alcance dejó de aplicar', () => {
        const current = { id: 4, code: 'C-4', name: 'Revisión', scope_id: 23, as_of: null }
        const past = { id: 6, code: 'C-6', name: 'Respaldo', scope_id: null, as_of: today }
        const risk = { company_id: 8, pending: true, pending_controls: [current, past] }
        expect(verificationLinks(risk).map(link => link.href)).toEqual([
            '/controles?tab=aplicabilidad&company_id=8&control_id=4&scope_id=23',
            '/controles?tab=aplicabilidad&company_id=8&control_id=6&date=2026-12-10',
        ])
        expect(verificationLinks({ ...risk, pending_controls: [] })).toEqual([])
        expect(verificationLinks({ ...risk, pending: false })).toEqual([])
    })

    it('abre cada enlace en la sección correspondiente al estado actual del asunto', () => {
        const topics = [{ id: 7 }, { id: 9, resolved_at: today }]
        expect(committeeSection('#asunto-7', topics)).toBe('agenda')
        expect(committeeSection('#asunto-9', topics)).toBe('decisiones')
        expect(committeeSection('#informes', topics)).toBe('suplencias')
        expect(committeeSection('#sesiones', topics)).toBe('sesiones')
    })
})

describe('Prioridad en las fichas de riesgo y seguimiento', () => {
    const entry = { manage: true, owner_position_id: 7, status: 'abierto', progress: 20, findings: [] }
    const commitments = [
        { id: 3, recipient: 'Empresa Delta', due_on: '2027-01-09' },
        { id: 5, recipient: 'Empresa Prisma', due_on: '2026-12-05' },
    ]
    const action = { ...entry, due_on: '2026-12-10', commitments }

    it('prioriza el compromiso más próximo sin alterar los plazos ni atribuirlo al cargo interno', () => {
        expect(nextDeadline(action)).toMatchObject({ due_on: '2026-12-05', recipient: 'Empresa Prisma' })
        expect(action.due_on).toBe('2026-12-10')
        expect(commitments.map(c => c.id)).toEqual([3, 5])
        expect(nextDeadline({ ...action, commitments: [] })).toEqual({ due_on: action.due_on })
        expect(nextDeadline({ ...action, due_on: '2026-12-01' })).toEqual({ due_on: '2026-12-01' })
        expect(nextDeadline({ ...action, progress: 100 })).toBeUndefined()
    })

    it('aplica el mismo vencimiento a la ficha y al filtro de acciones', () => {
        const row = { ...action, starts_on: '', ends_on: '', pending: false }
        expect(recordState('actions', row, '2026-12-05')).toBe('En plazo')
        expect(recordState('actions', row, '2026-12-06')).toBe('Vencida')
        expect(recordState('actions', { ...row, commitments: [] }, '2026-12-06')).toBe('En plazo')
        expect(recordState('actions', { ...row, progress: 100 }, '2026-12-06')).toBe('Completada')
    })

    it('orienta la tarea según la evaluación, el avance y el seguimiento', () => {
        const residual = { id: 1, score: 6, likelihood: 2, impact: 3, scale: 5, assessed_on: '2026-12-10', support: {} }
        expect(recordTask('risks', entry)?.label).toBe('Evaluar riesgo o simular cambios')
        expect(recordTask('risks', { ...entry, residual })?.label).toBe('Reevaluar o simular cambios')
        expect(recordTask('actions', action)?.label).toBe('Actualizar avance')
        expect(recordTask('actions', { ...action, progress: 100 })).toBeUndefined()
        expect(recordTask('incidents', entry)?.label).toBe('Registrar seguimiento')
        expect(recordTask('incidents', { ...entry, status: 'cerrado' })).toBeUndefined()
    })

    it('lleva al primer hallazgo pendiente antes de ofrecer el alta de otro', () => {
        const closed = { id: 1, name: 'Informe revisado', kind: 'hallazgo', versions: [], status: 'cerrado' }
        const open = { ...closed, id: 2, kind: 'no_conformidad', status: 'en_proceso' }
        expect(recordTask('audits', { ...entry, findings: [closed, open] })?.anchor).toBe('hallazgo-2')
        expect(recordTask('audits', { ...entry, findings: [closed] })?.anchor).toBe('nuevo-hallazgo')
    })

    it('mantiene la consulta sin ofrecer escritura a quien solo lee', () => {
        for (const module of ['risks', 'actions', 'incidents', 'audits'] as const) {
            expect(recordTask(module, { ...entry, manage: false })).toBeUndefined()
        }
        expect(recordTask('audits', { ...entry, certification: true })).toBeUndefined()
    })

    it('distingue la revisión, firma y oficialización de la misma versión del acta', () => {
        const member = { actor: 8, member: true, officer: false }
        const officer = { actor: 9, member: false, officer: true }
        const signature = { user_id: 8, reviewed_at: '2026-12-10' }
        const minute = { signers: [8], signatures: [signature] }
        expect(minuteTask({ ...minute, signatures: [] }, member)).toBe('Revisar acta')
        expect(minuteTask(minute, member)).toBe('Firmar acta')
        expect(minuteTask(minute, officer)).toBeUndefined()
        expect(minuteTask(minute, { ...member, actor: 10 })).toBeUndefined()
        const signed = { ...minute, signatures: [{ ...signature, signed_at: '2026-12-11' }] }
        expect(minuteTask(signed, member)).toBeUndefined()
        expect(minuteTask(signed, officer)).toBe('Oficializar acta')
        expect(minuteTask({ ...signed, official_at: '2026-12-12' }, officer)).toBeUndefined()
    })
})
