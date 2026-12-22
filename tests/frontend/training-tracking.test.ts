import { expect, it } from 'vitest'
import type { Entry } from '../../resources/js/Pages/Extension/Training/program'
import { filterParticipants, progressLabel } from '../../resources/js/Pages/Extension/Training/tracking'

const date = '2026-08-15'
const pending: Entry = {
    id: 1, participant: 'Persona de simulación', positions: ['Analista', 'Técnica'],
    passed_at: null, attended_at: null, attendance_format: null, read_at: null, own: false, overdue: false, attempts: [],
}
const overdue = { ...pending, id: 2, participant: 'Persona de prueba', positions: [], overdue: true }
const passed = { ...pending, id: 3, participant: 'Ejemplo', passed_at: date, attended_at: date }
const course = { version: 2, attendance_required: true, minimum_score: 70 }

it('combina nombre o cargo con el estado, sin distinguir tildes ni mayúsculas', () => {
    const all = [pending, overdue, passed]
    expect(filterParticipants(all, ' simulACION ', 'all')).toEqual([pending])
    expect(filterParticipants(all, 'tecnica', 'passed')).toEqual([passed])
    expect(filterParticipants(all, 'persona', 'late')).toEqual([overdue])
    expect(filterParticipants(all, 'tecnica', 'late')).toEqual([])
    expect(filterParticipants(all, '', 'pending')).toEqual([pending, overdue])
    expect(filterParticipants(all, '', 'all')).toEqual(all)
})

it('indica los requisitos que faltan sin exigir lectura ni asistencia opcional', () => {
    expect(progressLabel(course, pending)).toBe('Faltan asistencia y evaluación')
    expect(progressLabel({ ...course, attendance_required: false }, pending)).toBe('Falta evaluación')
    expect(progressLabel({ ...course, minimum_score: null }, pending)).toBe('Falta asistencia')
    expect(progressLabel(course, { ...pending, attended_at: date, read_at: date })).toBe('Falta evaluación')
})

it('respeta acreditaciones previas y reconoce evaluaciones aprobadas de la versión vigente', () => {
    const attempt = { id: 1, format: 'TXT', score: 85, passed: true, material_version: 1, created_at: date }
    expect(progressLabel(course, { ...passed, attempts: [attempt] })).toBe('Completada el 15/08/2026')
    expect(progressLabel(course, { ...pending, attempts: [attempt] })).toBe('Faltan asistencia y evaluación')
    const current = { ...attempt, material_version: 2 }
    const failed = { ...current, id: 2, score: 20, passed: false }
    expect(progressLabel(course, { ...pending, attempts: [failed] })).toBe('Faltan asistencia y evaluación')
    expect(progressLabel(course, { ...pending, attempts: [current, failed] })).toBe('Falta asistencia')
})
