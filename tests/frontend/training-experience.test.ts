import { it, expect } from 'vitest'
import { campaignUrl, completion, courseState, learningTask, answered } from '../../resources/js/Pages/Extension/Training/program'

it('conserva búsqueda, empresa, alcance, año y página al ir a un curso y volver', () => {
    const params = { q: 'Inducción & equipo', company: 17, scope: 'mine' as const, year: 2026 }
    const url = new URL(campaignUrl(params, 3, 8), 'https://example.test')
    expect(Object.fromEntries(url.searchParams)).toEqual({
        q: params.q, company: '17', year: '2026', page: '3', scope: 'mine', id: '8',
    })
    url.searchParams.delete('id')
    expect(campaignUrl(params, 3)).toBe(url.pathname + url.search)
    expect(campaignUrl({ q: '', company: null, scope: 'all' })).toBe('/capacitacion')
})

it('no inventa progreso sin convocados ni da el curso por completado al redondear', () => {
    expect(completion(0, 0)).toBe(0)
    expect(completion(3, 4)).toBe(75)
    expect(completion(999, 1000)).toBe(99)
    expect(completion(9, 9)).toBe(100)
})

it('usa el día del servidor y separa los plazos de las aprobaciones', () => {
    const dates = { starts_on: '2026-01-02', due_on: '2026-01-04' }
    const pending = { read_at: null, attended_at: null, passed_at: null }
    expect(courseState(dates, '2026-01-01', pending).label).toBe('Próxima')
    expect(courseState(dates, '2026-01-04', pending).label).toBe('Pendiente')
    expect(courseState(dates, '2026-01-05', pending).label).toBe('Fuera de plazo')
    expect(courseState(dates, '2026-01-05', { ...pending, passed_at: '2026-01-03' }).label).toBe('Aprobada')
    expect(courseState(dates, '2026-01-05').label).toBe('Plazo finalizado')
})

it('indica la acción necesaria sin exigir lectura ni reutilizar notas de una versión anterior', () => {
    const course = { version: 2, started: true, minimum_score: 80, attendance_required: true, quiz: [{}] }
    const own = { passed_at: null, attended_at: null, attempts: [{ material_version: 1, passed: true }] }
    expect(learningTask({ ...course, started: false }, own)).toBe('upcoming')
    expect(learningTask(course, own)).toBe('quiz')
    expect(learningTask(course, { ...own, attempts: [{ material_version: 2, passed: false }] })).toBe('retry')
    expect(learningTask(course, { ...own, attempts: [{ material_version: 2, passed: true }] })).toBe('attendance')
    expect(learningTask({ ...course, quiz: [] }, own)).toBe('external')
    expect(learningTask(course, { ...own, passed_at: '2026-01-01' })).toBe('certificate')
    expect(answered([0, undefined, 1])).toBe(2)
})
