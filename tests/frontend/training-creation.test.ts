import { expect, it } from 'vitest'
import { campaignError, certificateCriteria, contentError, emptyContent, stepForField } from '../../resources/js/Pages/Extension/Training/creation'

const campaign = {
    name: 'Aviso de incidentes', company_id: 1, owner_position_id: 6, objective: 'Practicar avisos',
    starts_on: '2027-02-11', due_on: '2027-02-11',
}
const question = { prompt: '¿Dónde?', options: ['Aquí', 'Allá'], correct: 1 }

it('permite cursos de un día y señala qué corregir al revisar fechas, convocatoria y objetivo', () => {
    expect(campaignError(campaign, 3)).toBeNull()
    expect(campaignError({ ...campaign, due_on: '2027-02-10' }, 3)?.field).toBe('due_on')
    expect(campaignError(campaign, 0)?.field).toBe('areas')
    expect(campaignError({ ...campaign, objective: ' ' }, 3)?.field).toBe('objective')
})

it('distingue la asistencia, la evaluación externa y el cuestionario antes de publicar', () => {
    const course = { ...emptyContent(), material: 'Guía breve' }
    expect(contentError(course)).toBeNull()
    expect(certificateCriteria(course)).toEqual(['Registrar la asistencia con evidencia.'])
    course.attendance_required = '0'
    expect(contentError(course)?.field).toBe('minimum_score')
    course.minimum_score = 0
    expect(contentError(course)).toBeNull()
    expect(certificateCriteria(course)).toEqual(['Registrar una evaluación externa de al menos 0/100 con evidencia.'])
    course.quiz.push(question)
    expect(contentError(course)?.field).toBe('minimum_score')
    course.minimum_score = 80
    expect(contentError(course)).toBeNull()
    expect(certificateCriteria(course)).toEqual(['Aprobar el cuestionario en línea con al menos 80/100.'])
    course.attendance_required = '1'
    expect(certificateCriteria(course)).toHaveLength(2)
})

it('sitúa enlaces, archivos y preguntas inválidos en el campo correspondiente', () => {
    const course = { ...emptyContent(), material: 'Guía', minimum_score: 75 }
    for (const video_url of ['http://video.example.test', 'https://usuario@video.example.test', 'https://']) {
        expect(contentError({ ...course, video_url })?.field).toBe('video_url')
    }
    expect(contentError({ ...course, video_url: 'https://video.example.test/curso' })).toBeNull()
    const file = new File(['material'], 'diapositivas.txt')
    expect(contentError({ ...course, presentation: file })?.field).toBe('presentation')
    expect(contentError({ ...course, quiz: [{ ...question, options: [' Aquí ', 'aquí'] }] })?.field).toBe('quiz[0][options][1]')
    expect(contentError({ ...course, quiz: [question, { ...question, correct: -1 }] })?.field).toBe('quiz[1][correct]')
})

it('dirige los errores locales y de servidor al paso editable, incluidos los campos anidados', () => {
    expect(stepForField('positions.2')).toBe(1)
    expect(stepForField('due_on')).toBe(1)
    expect(stepForField('quiz.0.options.2')).toBe(2)
    expect(stepForField('quiz[0][correct]')).toBe(2)
    expect(stepForField('presentation')).toBe(2)
})
