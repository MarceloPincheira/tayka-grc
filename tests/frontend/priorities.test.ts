import { expect, it } from 'vitest'
import { questionnaireStep, evidenceStep } from '../../resources/js/priorities'

it('pone la confirmación antes de la revisión y la entrega después de revisar', () => {
    expect(questionnaireStep(false, 1, 3)).toEqual({tab:'respuestas',label:'Ver 2 pendientes'})
    expect(questionnaireStep(false, 3, 3)).toEqual({tab:'revision',label:'Ver revisión'})
    expect(questionnaireStep(true, 3, 3)).toEqual({tab:'entregas',label:'Ver entregas'})
    expect(questionnaireStep(false, 0, 0)).toBeNull()
})

it('da prioridad a la tarea realizable y distingue la revisión pendiente de la lectura', () => {
    expect(evidenceStep('observed', true, false)).toBe('Adjuntar corrección')
    expect(evidenceStep('open', false, false)).toBeNull()
    expect(evidenceStep('review', false, true)).toBe('Revisar evidencia')
    expect(evidenceStep('review', false, false)).toBeNull()
    expect(evidenceStep('approved', true, true)).toBeNull()
})
