import { describe, expect, it } from 'vitest'
import { assessmentDraft } from '../../resources/js/Pages/Compliance/assessment'

describe('Nueva evaluación de un control', () => {
    const last = {
        current_level: 0, target_level: 4, justification: 'Prueba de revisión', measure: 'Revisar permisos',
        version_id: 12, document_version_id: 8,
    }

    it('parte de los datos de la evaluación seleccionada, incluido el nivel cero', () => {
        expect(assessmentDraft(last, [{ id: 11 }, { id: 12 }], [{ id: 8 }])).toEqual(last)
    })

    it('conserva los niveles para elegir otro respaldo sin sustituir versiones por su cuenta', () => {
        expect(assessmentDraft(last, [{ id: 15 }], [{ id: 3 }])).toEqual({
            ...last, version_id: '', document_version_id: '',
        })
    })

    it('separa el resumen histórico de los campos que se pueden enviar sin evidencia disponible', () => {
        const draft = assessmentDraft(last, [], [])
        expect(draft).toMatchObject({ current_level: '', target_level: '', version_id: '' })
        expect(last.current_level).toBe(0)
    })

    it('deja vacía la primera evaluación aunque haya documentos y evidencias disponibles', () => {
        expect(assessmentDraft(undefined, [{ id: 12 }], [{ id: 8 }])).toEqual({
            current_level: '', target_level: '', measure: '', justification: '', version_id: '', document_version_id: '',
        })
    })
})
